<script setup lang="ts">
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';

const props = defineProps<{
  searchesRemaining: number;
}>();

const emit = defineEmits<{
  (e: 'complete', results: any): void;
  (e: 'limit-reached', type: string): void;
}>();

const router = useRouter();
const email = ref('');
const isScanning = ref(false);
const scanPhase = ref(0);
const progress = ref(0);
const hasSearched = ref(false);

const scanPhases = [
  { text: 'Connecting to Tor network...', duration: 1500 },
  { text: 'Scanning 847 breach databases...', duration: 2000 },
  { text: 'Cross-referencing 2.4 billion records...', duration: 1500 },
  { text: 'Analyzing results...', duration: 1000 },
];

const isValidEmail = computed(() => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailRegex.test(email.value);
});

const startScan = async () => {
  if (!isValidEmail.value || isScanning.value) return;
  if (props.searchesRemaining <= 0) {
    emit('limit-reached', 'daily-limit');
    return;
  }

  isScanning.value = true;
  hasSearched.value = true;
  progress.value = 0;

  // Run through scanning phases
  for (let i = 0; i < scanPhases.length; i++) {
    scanPhase.value = i;
    await new Promise(resolve => setTimeout(resolve, scanPhases[i].duration));
    progress.value = ((i + 1) / scanPhases.length) * 100;
  }

  // Simulate finding breaches
  const mockResults = {
    email: email.value,
    breached: Math.random() > 0.3, // 70% chance of being breached
    breachCount: Math.floor(Math.random() * 15) + 1,
    breaches: [
      { name: 'LinkedIn', year: 2021, dataTypes: ['Email', 'Name', 'Job Title'] },
      { name: 'COMB', year: 2024, dataTypes: ['Email', 'Password'] },
      { name: 'Adobe', year: 2013, dataTypes: ['Email', 'Encrypted Password'] },
    ],
    riskScore: Math.floor(Math.random() * 40) + 60 // 60-100
  };

  isScanning.value = false;
  emit('complete', mockResults);
};
</script>

<template>
  <div class="max-w-2xl mx-auto">
    <!-- Input Section -->
    <div v-if="!isScanning && !hasSearched" class="flex flex-col sm:flex-row gap-4">
      <div class="flex-1 relative">
        <input 
          v-model="email"
          type="email"
          placeholder="Enter your email address..."
          class="w-full bg-gray-900/50 border border-gray-600 rounded-xl px-6 py-4 text-white placeholder-gray-500 focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 transition-all text-lg"
          @keyup.enter="startScan"
        />
        <div class="absolute right-4 top-1/2 transform -translate-y-1/2">
          <span class="text-gray-500 text-sm">{{ searchesRemaining }} left</span>
        </div>
      </div>
      <button 
        @click="startScan"
        :disabled="!isValidEmail"
        class="px-8 py-4 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 disabled:from-gray-600 disabled:to-gray-700 text-white font-bold rounded-xl transition-all shadow-lg shadow-purple-500/30 disabled:shadow-none transform hover:scale-105 disabled:hover:scale-100"
      >
        Scan Dark Web
      </button>
    </div>

    <!-- Scanning Animation -->
    <div v-if="isScanning" class="text-center py-8">
      <!-- Animated Globe -->
      <div class="relative w-32 h-32 mx-auto mb-8">
        <div class="absolute inset-0 border-2 border-purple-500/30 rounded-full animate-spin" style="animation-duration: 8s;"></div>
        <div class="absolute inset-2 border-2 border-pink-500/30 rounded-full animate-spin" style="animation-duration: 12s; animation-direction: reverse;"></div>
        <div class="absolute inset-4 border-2 border-purple-400/40 rounded-full animate-spin" style="animation-duration: 16s;"></div>
        
        <!-- Center icon -->
        <div class="absolute inset-0 flex items-center justify-center">
          <svg class="w-8 h-8 text-purple-400 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
      </div>

      <!-- Phase Text -->
      <h3 class="text-xl font-medium text-white mb-4">
        {{ scanPhases[scanPhase].text }}
      </h3>

      <!-- Progress Bar -->
      <div class="max-w-md mx-auto bg-gray-800 rounded-full h-2 overflow-hidden">
        <div 
          class="bg-gradient-to-r from-purple-500 to-pink-500 h-full transition-all duration-500"
          :style="{ width: `${progress}%` }"
        ></div>
      </div>

      <p class="text-gray-500 text-sm mt-4">
        This usually takes 5-10 seconds
      </p>
    </div>

    <!-- Results Preview (before navigating) -->
    <div v-if="hasSearched && !isScanning" class="text-center">
      <div class="bg-green-500/10 border border-green-500/30 rounded-xl p-6 inline-block">
        <svg class="w-12 h-12 text-green-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        <p class="text-white font-medium">Scan complete!</p>
        <p class="text-gray-400 text-sm">Redirecting to results...</p>
      </div>
    </div>

    <!-- Limit Reached -->
    <div v-if="searchesRemaining <= 0 && !hasSearched" class="text-center py-4">
      <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-xl p-4 inline-block">
        <p class="text-yellow-400 font-medium">Daily limit reached</p>
        <p class="text-gray-400 text-sm">Upgrade to Pro for unlimited searches</p>
      </div>
    </div>
  </div>
</template>
