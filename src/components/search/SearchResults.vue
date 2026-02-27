<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PaywallModal from './PaywallModal.vue';

const route = useRoute();
const router = useRouter();

const email = ref(route.query.email as string || '');
const isBreached = ref(route.query.breached === 'true');
const showPaywall = ref(false);
const viewedCount = ref(0);

// Mock breach data
const breaches = ref([
  { id: 1, name: 'LinkedIn', year: 2021, dataTypes: ['Email', 'Name', 'Job Title'], severity: 'high' },
  { id: 2, name: 'COMB', year: 2024, dataTypes: ['Email', 'Password'], severity: 'critical' },
  { id: 3, name: 'Adobe', year: 2013, dataTypes: ['Email', 'Encrypted Password'], severity: 'medium' },
  { id: 4, name: 'Dropbox', year: 2012, dataTypes: ['Email', 'Password Hash'], severity: 'high' },
  { id: 5, name: 'Canva', year: 2019, dataTypes: ['Email', 'Name', 'Social Account'], severity: 'medium' },
]);

const riskScore = ref(82);

const getSeverityColor = (severity: string) => {
  switch (severity) {
    case 'critical': return 'bg-red-500';
    case 'high': return 'bg-orange-500';
    case 'medium': return 'bg-yellow-500';
    default: return 'bg-green-500';
  }
};

const viewBreachDetails = (breachId: number) => {
  viewedCount.value++;
  if (viewedCount.value >= 5) {
    showPaywall.value = true;
  }
};

const getRiskColor = (score: number) => {
  if (score >= 80) return 'text-red-500';
  if (score >= 60) return 'text-orange-500';
  return 'text-yellow-500';
};

const shareOnTwitter = () => {
  const text = `Just found out I'm in ${breaches.value.length} data breaches 😱 Check yourself:`;
  const url = 'https://darkexposure.com';
  window.open(`https://twitter.com/intent/tweet?text=${encodeURIComponent(text)}&url=${encodeURIComponent(url)}`, '_blank');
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
        
        <div class="flex items-center space-x-4">
          <router-link to="/" class="text-gray-400 hover:text-white transition-colors">
            ← Back to Home
          </router-link>
        </div>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-12">
      <!-- Results Header -->
      <div class="text-center mb-12">
        <div class="inline-flex items-center space-x-2 bg-red-500/10 border border-red-500/30 rounded-full px-6 py-3 mb-4">
          <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
          <span class="text-red-400 font-bold">⚠️ BREACH DETECTED</span>
        </div>
        
        <h1 class="text-3xl font-bold text-white mb-2">
          {{ email }} found in {{ breaches.length }} breaches
        </h1>
        <p class="text-gray-400">
          Your data has been exposed. Here's what we found:
        </p>
      </div>

      <!-- Risk Score -->
      <div class="bg-gray-800/50 rounded-2xl p-8 border border-gray-700 mb-8">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-xl font-bold text-white">Your Exposure Score</h2>
          <button class="text-purple-400 hover:text-purple-300 text-sm">
            What is this?
          </button>
        </div>
        
        <div class="flex items-center justify-center">
          <div class="relative w-40 h-40">
            <!-- Circle progress -->
            <svg class="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
              <circle cx="50" cy="50" r="45" fill="none" stroke="#374151" stroke-width="8" />
              <circle 
                cx="50" cy="50" r="45" fill="none" 
                stroke="currentColor" stroke-width="8" 
                stroke-linecap="round"
                :stroke-dasharray="`${riskScore * 2.83} 283`"
                class="transition-all duration-1000"
                :class="getRiskColor(riskScore)"
              />
            </svg>
            <div class="absolute inset-0 flex items-center justify-center">
              <span class="text-4xl font-bold" :class="getRiskColor(riskScore)">
                {{ riskScore }}/100
              </span>
            </div>
          </div>
        </div>

        <div class="mt-4 text-center">
          <span class="inline-block px-4 py-2 bg-red-500/20 text-red-400 rounded-lg font-medium">
            HIGH RISK
          </span>
        </div>

        <button class="w-full mt-6 py-3 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white font-medium rounded-xl transition-all">
          See What Hackers See → Paywall
        </button>
      </div>

      <!-- Breach List -->
      <div class="space-y-4 mb-8">
        <h2 class="text-xl font-bold text-white mb-4">Breaches Found</h2>
        
        <div 
          v-for="breach in breaches" 
          :key="breach.id"
          class="bg-gray-800/50 rounded-xl border border-gray-700 overflow-hidden hover:border-purple-500/30 transition-all"
        >
          <div class="p-4 flex items-center justify-between">
            <div class="flex items-center space-x-4">
              <span :class="getSeverityColor(breach.severity)" class="w-3 h-3 rounded-full"></span>
              <div>
                <h3 class="text-white font-medium">{{ breach.name }} ({{ breach.year }})</h3>
                <p class="text-gray-400 text-sm">{{ breach.dataTypes.join(', ') }}</p>
              </div>
            </div>
            <button 
              @click="viewBreachDetails(breach.id)"
              class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded-lg transition-colors"
            >
              See Details →
            </button>
          </div>
        </div>

        <div v-if="breaches.length > 5" class="text-center py-4">
          <button class="text-purple-400 hover:text-purple-300">
            + {{ breaches.length - 5 }} more breaches (Upgrade to view)
          </button>
        </div>
      </div>

      <!-- Share Section -->
      <div class="bg-purple-500/10 border border-purple-500/30 rounded-xl p-6 text-center">
        <h3 class="text-white font-medium mb-4">Help others discover their exposure</h3>
        <button 
          @click="shareOnTwitter"
          class="px-6 py-3 bg-gray-800 hover:bg-gray-700 text-white rounded-xl transition-colors inline-flex items-center space-x-2"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
          </svg>
          <span>Share on Twitter</span>
        </button>
        <p class="text-gray-500 text-sm mt-4">
          Get 5 extra searches by sharing!
        </p>
      </div>
    </main>

    <!-- Paywall Modal -->
    <PaywallModal 
      v-if="showPaywall" 
      type="views-limit"
      @close="showPaywall = false"
    />
  </div>
</template>
