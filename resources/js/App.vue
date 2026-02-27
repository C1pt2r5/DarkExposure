<script setup lang="ts">
import { ref, computed } from 'vue';

// State
const activeTab = ref('dashboard');
const searchQuery = ref('');
const isSearching = ref(false);
const searchResults = ref<any[]>([]);

// Mock data for demonstration
const stats = ref({
  totalLeaks: 12847,
  newToday: 42,
  activeTargets: 156,
  alertsSent: 2834
});

const recentLeaks = ref([
  { id: 1, title: 'Company Database Exposed', source: 'BreachForums', severity: 'critical', date: '2026-02-17' },
  { id: 2, title: 'Customer Records Leaked', source: 'XSS.is', severity: 'high', date: '2026-02-16' },
  { id: 3, title: 'Internal Documents Found', source: 'Telegram', severity: 'medium', date: '2026-02-15' },
  { id: 4, title: 'API Keys Discovered', source: 'Dread', severity: 'high', date: '2026-02-14' },
]);

const severityColors: Record<string, string> = {
  critical: 'bg-red-500',
  high: 'bg-orange-500',
  medium: 'bg-yellow-500',
  low: 'bg-green-500'
};

// Methods
const handleSearch = async () => {
  if (!searchQuery.value.trim()) return;
  
  isSearching.value = true;
  
  // Simulate search
  await new Promise(resolve => setTimeout(resolve, 1500));
  
  searchResults.value = [
    { id: 1, title: 'Database Leak - Q1 2026', relevance: 95, source: 'BreachForums', date: '2026-02-15' },
    { id: 2, title: 'Credentials Collection', relevance: 87, source: 'XSS.is', date: '2026-02-10' },
    { id: 3, title: 'Corporate Documents Archive', relevance: 72, source: 'Telegram', date: '2026-02-08' },
  ];
  
  isSearching.value = false;
};

const getSeverityColor = (severity: string) => severityColors[severity] || 'bg-gray-500';
</script>

<template>
  <div class="min-h-screen bg-gray-900 text-gray-100">
    <!-- Header -->
    <header class="bg-gray-800 border-b border-gray-700">
      <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
        <div class="flex items-center space-x-3">
          <div class="w-10 h-10 bg-purple-600 rounded-lg flex items-center justify-center">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
          </div>
          <h1 class="text-2xl font-bold text-white">DarkExposure</h1>
        </div>
        
        <!-- Navigation -->
        <nav class="flex space-x-1">
          <button 
            @click="activeTab = 'dashboard'"
            :class="activeTab === 'dashboard' ? 'bg-purple-600 text-white' : 'text-gray-400 hover:text-white'"
            class="px-4 py-2 rounded-lg transition-colors"
          >
            Dashboard
          </button>
          <button 
            @click="activeTab = 'search'"
            :class="activeTab === 'search' ? 'bg-purple-600 text-white' : 'text-gray-400 hover:text-white'"
            class="px-4 py-2 rounded-lg transition-colors"
          >
            Search
          </button>
          <button 
            @click="activeTab = 'leaks'"
            :class="activeTab === 'leaks' ? 'bg-purple-600 text-white' : 'text-gray-400 hover:text-white'"
            class="px-4 py-2 rounded-lg transition-colors"
          >
            Leaks
          </button>
          <button 
            @click="activeTab = 'alerts'"
            :class="activeTab === 'alerts' ? 'bg-purple-600 text-white' : 'text-gray-400 hover:text-white'"
            class="px-4 py-2 rounded-lg transition-colors"
          >
            Alerts
          </button>
        </nav>
        
        <div class="flex items-center space-x-4">
          <span class="text-sm text-gray-400">Last sync: 2 min ago</span>
          <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
            <span class="text-sm font-bold">JD</span>
          </div>
        </div>
      </div>
    </header>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 py-8">
      <!-- Dashboard Tab -->
      <div v-if="activeTab === 'dashboard'">
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
          <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-gray-400 text-sm">Total Leaks</p>
                <p class="text-3xl font-bold text-white">{{ stats.totalLeaks.toLocaleString() }}</p>
              </div>
              <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
              </div>
            </div>
          </div>
          
          <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-gray-400 text-sm">New Today</p>
                <p class="text-3xl font-bold text-green-400">+{{ stats.newToday }}</p>
              </div>
              <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                </svg>
              </div>
            </div>
          </div>
          
          <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-gray-400 text-sm">Active Targets</p>
                <p class="text-3xl font-bold text-blue-400">{{ stats.activeTargets }}</p>
              </div>
              <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
              </div>
            </div>
          </div>
          
          <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-gray-400 text-sm">Alerts Sent</p>
                <p class="text-3xl font-bold text-orange-400">{{ stats.alertsSent.toLocaleString() }}</p>
              </div>
              <div class="w-12 h-12 bg-orange-500/20 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Recent Leaks -->
        <div class="bg-gray-800 rounded-xl border border-gray-700">
          <div class="px-6 py-4 border-b border-gray-700 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Recent Leak Detections</h2>
            <button class="text-purple-400 hover:text-purple-300 text-sm">View All</button>
          </div>
          <div class="divide-y divide-gray-700">
            <div v-for="leak in recentLeaks" :key="leak.id" class="px-6 py-4 hover:bg-gray-750 transition-colors">
              <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                  <span :class="getSeverityColor(leak.severity)" class="w-2 h-2 rounded-full"></span>
                  <div>
                    <h3 class="font-medium text-white">{{ leak.title }}</h3>
                    <p class="text-sm text-gray-400">Source: {{ leak.source }}</p>
                  </div>
                </div>
                <div class="text-right">
                  <span :class="[
                    leak.severity === 'critical' ? 'bg-red-500/20 text-red-400' :
                    leak.severity === 'high' ? 'bg-orange-500/20 text-orange-400' :
                    'bg-yellow-500/20 text-yellow-400'
                  ]" class="px-2 py-1 rounded text-xs font-medium uppercase">
                    {{ leak.severity }}
                  </span>
                  <p class="text-sm text-gray-500 mt-1">{{ leak.date }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Search Tab -->
      <div v-if="activeTab === 'search'">
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
          <h2 class="text-lg font-semibold mb-4">Search Dark Web Intelligence</h2>
          
          <div class="flex space-x-4">
            <input 
              v-model="searchQuery"
              @keyup.enter="handleSearch"
              type="text" 
              placeholder="Search for domains, emails, keywords..."
              class="flex-1 bg-gray-700 border border-gray-600 rounded-lg px-4 py-3 text-white placeholder-gray-400 focus:outline-none focus:border-purple-500"
            />
            <button 
              @click="handleSearch"
              :disabled="isSearching"
              class="px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white font-medium rounded-lg transition-colors disabled:opacity-50"
            >
              <span v-if="isSearching">Searching...</span>
              <span v-else>Search</span>
            </button>
          </div>
          
          <!-- Search Results -->
          <div v-if="searchResults.length > 0" class="mt-8">
            <h3 class="text-lg font-semibold mb-4">Results</h3>
            <div class="space-y-4">
              <div v-for="result in searchResults" :key="result.id" class="bg-gray-700 rounded-lg p-4">
                <div class="flex items-center justify-between">
                  <div>
                    <h4 class="font-medium text-white">{{ result.title }}</h4>
                    <p class="text-sm text-gray-400">Source: {{ result.source }} • {{ result.date }}</p>
                  </div>
                  <div class="flex items-center space-x-4">
                    <span class="text-sm text-purple-400">{{ result.relevance }}% match</span>
                    <button class="px-3 py-1 bg-gray-600 hover:bg-gray-500 rounded text-sm">Details</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Leaks Tab -->
      <div v-if="activeTab === 'leaks'">
        <div class="bg-gray-800 rounded-xl border border-gray-700">
          <div class="px-6 py-4 border-b border-gray-700 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Leak Database</h2>
            <div class="flex space-x-2">
              <select class="bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-sm">
                <option>All Severity</option>
                <option>Critical</option>
                <option>High</option>
                <option>Medium</option>
                <option>Low</option>
              </select>
              <select class="bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-sm">
                <option>All Sources</option>
                <option>BreachForums</option>
                <option>XSS.is</option>
                <option>Dread</option>
                <option>Telegram</option>
              </select>
            </div>
          </div>
          <div class="p-6">
            <p class="text-gray-400 text-center py-12">
              Full leak database with filtering and sorting capabilities.
              <br/>
              <span class="text-sm">Connect to backend API to load data.</span>
            </p>
          </div>
        </div>
      </div>
      
      <!-- Alerts Tab -->
      <div v-if="activeTab === 'alerts'">
        <div class="bg-gray-800 rounded-xl border border-gray-700">
          <div class="px-6 py-4 border-b border-gray-700 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Alert Configuration</h2>
            <button class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm rounded-lg">
              + New Alert
            </button>
          </div>
          <div class="p-6">
            <div class="space-y-4">
              <div class="bg-gray-700 rounded-lg p-4 flex items-center justify-between">
                <div class="flex items-center space-x-4">
                  <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                  </div>
                  <div>
                    <h4 class="font-medium">Domain Monitor</h4>
                    <p class="text-sm text-gray-400">Monitor: example.com, test.com</p>
                  </div>
                </div>
                <span class="px-2 py-1 bg-green-500/20 text-green-400 text-xs rounded">Active</span>
              </div>
              
              <div class="bg-gray-700 rounded-lg p-4 flex items-center justify-between">
                <div class="flex items-center space-x-4">
                  <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                  </div>
                  <div>
                    <h4 class="font-medium">Email Pattern Alert</h4>
                    <p class="text-sm text-gray-400">Pattern: *@company.com</p>
                  </div>
                </div>
                <span class="px-2 py-1 bg-green-500/20 text-green-400 text-xs rounded">Active</span>
              </div>
              
              <div class="bg-gray-700 rounded-lg p-4 flex items-center justify-between">
                <div class="flex items-center space-x-4">
                  <div class="w-10 h-10 bg-gray-500/20 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                  </div>
                  <div>
                    <h4 class="font-medium">Keyword Watch</h4>
                    <p class="text-sm text-gray-400">Keywords: password, credentials, database</p>
                  </div>
                </div>
                <span class="px-2 py-1 bg-gray-500/20 text-gray-400 text-xs rounded">Paused</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
    
    <!-- Footer -->
    <footer class="bg-gray-800 border-t border-gray-700 py-4 mt-auto">
      <div class="max-w-7xl mx-auto px-4 flex items-center justify-between text-sm text-gray-400">
        <p>© 2026 DarkExposure. Truth in the Shadows.</p>
        <div class="flex items-center space-x-4">
          <span class="flex items-center space-x-2">
            <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
            <span>All Systems Operational</span>
          </span>
        </div>
      </div>
    </footer>
  </div>
</template>

<style>
html, body {
  margin: 0;
  padding: 0;
}

.bg-gray-750 {
  background-color: rgb(43, 48, 59);
}
</style>