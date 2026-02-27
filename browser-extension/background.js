// DarkExposure Browser Extension - Background Service Worker

const API_BASE = 'https://api.darkexposure.io/api/v1';

// Initialize extension
chrome.runtime.onInstalled.addListener(async () => {
  console.log('DarkExposure extension installed');
  
  // Create context menu for quick check
  chrome.contextMenus.create({
    id: 'check-exposure',
    title: 'Check Dark Exposure',
    contexts: ['selection']
  });
  
  // Set up alarms for periodic checks
  chrome.alarms.create('check-alerts', { periodInMinutes: 15 });
});

// Context menu handler
chrome.contextMenus.onClicked.addListener(async (info, tab) => {
  if (info.menuItemId === 'check-exposure' && info.selectionText) {
    const selectedText = info.selectionText.trim();
    await checkExposure(selectedText);
  }
});

// Alarm handler for periodic checks
chrome.alarms.onAlarm.addListener(async (alarm) => {
  if (alarm.name === 'check-alerts') {
    await checkForNewAlerts();
  }
});

// Check exposure for a given value
async function checkExposure(value) {
  const apiKey = await getApiKey();
  if (!apiKey) {
    showNotification('Configuration Required', 'Please set your API key in extension options');
    return;
  }
  
  try {
    const response = await fetch(`${API_BASE}/leaks/search`, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${apiKey}`,
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ query: value })
    });
    
    if (!response.ok) {
      throw new Error('API request failed');
    }
    
    const data = await response.json();
    const leaks = data.data || [];
    
    if (leaks.length > 0) {
      showNotification(
        '⚠️ Exposure Detected',
        `Found ${leaks.length} leak(s) related to "${value.substring(0, 30)}..."`
      );
    } else {
      showNotification(
        '✓ No Exposure Found',
        `"${value.substring(0, 30)}..." was not found in our database`
      );
    }
  } catch (error) {
    console.error('Check failed:', error);
    showNotification('Error', 'Failed to check exposure. Please try again.');
  }
}

// Check for new alerts
async function checkForNewAlerts() {
  const apiKey = await getApiKey();
  if (!apiKey) return;
  
  try {
    const response = await fetch(`${API_BASE}/stats/overview`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${apiKey}`,
        'Content-Type': 'application/json'
      }
    });
    
    if (!response.ok) return;
    
    const data = await response.json();
    const criticalLeaks = data.data?.critical_leaks || 0;
    
    // Store last known count
    const lastCount = await storageGet('lastCriticalCount') || 0;
    
    if (criticalLeaks > lastCount) {
      showNotification(
        '🚨 Critical Alert',
        `You have ${criticalLeaks} critical leak(s) that need attention`
      );
      await storageSet('lastCriticalCount', criticalLeaks);
    }
  } catch (error) {
    console.error('Alert check failed:', error);
  }
}

// Show notification
function showNotification(title, message) {
  chrome.notifications.create({
    type: 'basic',
    iconUrl: 'icons/icon128.png',
    title: title,
    message: message
  });
}

// Get API key from storage
async function getApiKey() {
  const result = await storageGet('apiKey');
  return result;
}

// Storage helpers
function storageGet(key) {
  return new Promise((resolve) => {
    chrome.storage.local.get([key], (result) => {
      resolve(result[key]);
    });
  });
}

function storageSet(key, value) {
  return new Promise((resolve) => {
    chrome.storage.local.set({ [key]: value }, resolve);
  });
}

// Listen for messages from popup
chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
  if (request.action === 'check') {
    checkExposure(request.value).then(sendResponse);
    return true; // Keep channel open for async response
  }
  
  if (request.action === 'getStats') {
    getStats().then(sendResponse);
    return true;
  }
});

// Get stats for popup
async function getStats() {
  const apiKey = await getApiKey();
  if (!apiKey) {
    return { error: 'No API key configured' };
  }
  
  try {
    const response = await fetch(`${API_BASE}/stats/overview`, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${apiKey}`,
        'Content-Type': 'application/json'
      }
    });
    
    if (!response.ok) {
      throw new Error('API request failed');
    }
    
    return await response.json();
  } catch (error) {
    return { error: error.message };
  }
}