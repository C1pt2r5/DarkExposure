<script setup lang="ts">
import { ref, computed } from 'vue';

const email = ref('');
const isCalculating = ref(false);
const hasResult = ref(false);
const riskScore = ref(0);
const exposureDetails = ref<any>(null);

const isValidEmail = computed(() => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailRegex.test(email.value);
});

const getRiskLevel = computed(() => {
  if (riskScore.value >= 80) return { text: 'CRITICAL', color: 'text-red-500', bg: 'bg-red-500' };
  if (riskScore.value >= 60) return { text: 'HIGH RISK', color: 'text-orange-500', bg: 'bg-orange-500' };
  if (riskScore.value >= 40) return { text: 'MEDIUM RISK', color: 'text-yellow-500', bg: 'bg-yellow-500' };
  return { text: 'LOW RISK', color: 'text-green-500', bg: 'bg-green-500' };
});

const calculateScore = async () => {
  if (!isValidEmail.value) return;
  
  isCalculating.value = true;
  
  // Simulate API call
  await new Promise(resolve => setTimeout(resolve, 2000));
  
  // Generate random but mostly high scores
  riskScore.value = Math.floor(Math.random() * 30) + 70; // 70-100
  hasResult.value = true;
  
  exposureDetails.value = {
    socialMedia: [
      { platform: 'LinkedIn', found: true, data: 'Full profile, employment history' },
      { platform: 'Twitter', found: true, data: 'Username, bio, followers' },
      { platform: 'GitHub', found: true, data: 'Email, repositories' },
    ],
    dataBrokers: [
      { name: 'PeopleFinder', found: true, data: 'Address, phone, relatives' },
      { name: 'Spokeo', found: true, data: 'Demographics, interests' },
      { name: 'WhitePages', found: false, data: null },
    ],
    publicRecords: [
      { type: 'Property Records', found: true, location: 'Los Angeles, CA' },
      { type: 'Voter Registration', found: true, location: 'California' },
    ]
  };
  
  isCalculating.value = false;
};
</script>

<template>
  <div class="min-h-screen bg-gray-900">
    <!-- Header -->
    <header class="bg-gray-800 border-b border-gray-700">
      <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
        <router-link to="/" class="flex items-center space-x-3">
          <div class="w-10 h-10 bg-gradient-to-br from-purple-600 to-pink-600 rounded-lg flex items-center justify-center">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
          </div>
          <h1 class="text-2xl font-bold text-white">DarkExposure</h1>
        </router-link>
        
        <router-link to="/" class="text-gray-400 hover:text-white transition-colors">
          ← Back to Home
        </router-link>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-12">
      <!-- Calculator Form -->
      <div v-if="!hasResult" class="text-center">
        <h1 class="text-4xl font-bold text-white mb-4">
          Exposure Risk Score
        </h1>
        <p class="text-gray-400 mb-8 max-w-2xl mx-auto">
          Enter your email to see what hackers can find about you across the internet.
          We'll scan social media, data brokers, and public records.
        </p>

        <!-- Input -->
        <div class="max-w-md mx-auto mb-8">
          <div class="flex flex-col sm:flex-row gap-4">
            <input 
              v-model="email"
              type="email"
              placeholder="Enter your email..."
              class="flex-1 bg-gray-800 border border-gray-700 rounded-xl px-6 py-4 text-white placeholder-gray-500 focus:outline-none focus:border-purple-500"
              @keyup.enter="calculateScore"
            />
            <button 
              @click="calculateScore"
              :disabled="!isValidEmail || isCalculating"
              class="px-8 py-4 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 disabled:from-gray-600 disabled:to-gray-700 text-white font-bold rounded-xl transition-all"
            >
              <span v-if="isCalculating">Calculating...</span>
              <span v-else>Calculate</span>
            </button>
          </div>
        </div>

        <!-- Loading Animation -->
        <div v-if="isCalculating" class="py-12">
          <div class="relative w-32 h-32 mx-auto mb-8">
            <div class="absolute inset-0 border-4 border-purple-500/30 rounded-full animate-spin" style="animation-duration: 3s;"></div>
            <div class="absolute inset-2 border-4 border-pink-500/30 rounded-full animate-spin" style="animation-duration: 2s; animation-direction: reverse;"></div>
            <div class="absolute inset-0 flex items-center justify-center">
              <svg class="w-12 h-12 text-purple-400 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
              </svg>
            </div>
          </div>
          <p class="text-gray-400">Scanning {{ Math.floor(Math.random() * 500) + 500 }} data sources...</p>
        </div>
      </div>

      <!-- Results -->
      <div v-if="hasResult && exposureDetails" class="space-y-8">
        <!-- Score Display -->
        <div class="bg-gray-800/50 rounded-2xl p-8 border border-gray-700 text-center">
          <h2 class="text-2xl font-bold text-white mb-6">Your Exposure Score</h2>
          
          <div class="relative w-48 h-48 mx-auto mb-6">
            <svg class="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
              <circle cx="50" cy="50" r="45" fill="none" stroke="#374151" stroke-width="8" />
              <circle 
                cx="50" cy="50" r="45" fill="none" 
                :stroke="getRiskLevel.bg" stroke-width="8" 
                stroke-linecap="round"
                :stroke-dasharray="`${riskScore * 2.83} 283`"
                class="transition-all duration-1500"
              />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
              <span class="text-5xl font-bold" :class="getRiskLevel.color">
                {{ riskScore }}
              </span>
              <span class="text-gray-500 text-sm">/ 100</span>
            </div>
          </div>

          <span class="inline-block px-6 py-3 rounded-lg font-bold text-lg" :class="`${getRiskLevel.bg}/20 ${getRiskLevel.color}`">
            {{ getRiskLevel.text }}
          </span>

          <p class="text-gray-400 mt-4">
            This score is based on publicly available information about you online.
          </p>
        </div>

        <!-- Social Media Exposure -->
        <div class="bg-gray-800/50 rounded-2xl p-6 border border-gray-700">
          <h3 class="text-xl font-bold text-white mb-4 flex items-center">
            <svg class="w-6 h-6 mr-2 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            Social Media Exposure
          </h3>
          <div class="space-y-3">
            <div 
              v-for="item in exposureDetails.socialMedia" 
              :key="item.platform"
              class="flex items-center justify-between p-3 bg-gray-700/50 rounded-lg"
            >
              <div class="flex items-center space-x-3">
                <span v-if="item.found" class="w-2 h-2 bg-red-500 rounded-full"></span>
                <span v-else class="w-2 h-2 bg-green-500 rounded-full"></span>
                <span class="text-white">{{ item.platform }}</span>
              </div>
              <span v-if="item.found" class="text-gray-400 text-sm">{{ item.data }}</span>
              <span v-else class="text-gray-500 text-sm">Not found</span>
            </div>
          </div>
        </div>

        <!-- Data Brokers -->
        <div class="bg-gray-800/50 rounded-2xl p-6 border border-gray-700">
          <h3 class="text-xl font-bold text-white mb-4 flex items-center">
            <svg class="w-6 h-6 mr-2 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
            Data Broker Listings
          </h3>
          <div class="space-y-3">
            <div 
              v-for="item in exposureDetails.dataBrokers" 
              :key="item.name"
              class="flex items-center justify-between p-3 bg-gray-700/50 rounded-lg"
            >
              <div class="flex items-center space-x-3">
                <span v-if="item.found" class="w-2 h-2 bg-red-500 rounded-full"></span>
                <span v-else class="w-2 h-2 bg-green-500 rounded-full"></span>
                <span class="text-white">{{ item.name }}</span>
              </div>
              <span v-if="item.found" class="text-gray-400 text-sm">{{ item.data }}</span>
              <span v-else class="text-gray-500 text-sm">Not found</span>
            </div>
          </div>
        </div>

        <!-- CTA -->
        <div class="bg-gradient-to-r from-purple-600/20 to-pink-600/20 border border-purple-500/30 rounded-2xl p-8 text-center">
          <h3 class="text-2xl font-bold text-white mb-4">See the Full Report</h3>
          <p class="text-gray-400 mb-6">
            Upgrade to Pro to see exactly what information is available and get help removing it.
          </p>
          <button class="px-8 py-4 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white font-bold rounded-xl transition-all">
            Upgrade to Pro - $99/mo
          </button>
        </div>
      </div>
    </main>
  </div>
</template>
