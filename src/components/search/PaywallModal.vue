<script setup lang="ts">
import { ref } from 'vue';

const props = defineProps<{
  type: string;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const selectedPlan = ref('pro');

const getTitle = () => {
  switch (props.type) {
    case 'daily-limit':
      return 'Daily Search Limit Reached';
    case 'views-limit':
      return 'View Limit Exceeded';
    case 'critical-alert':
      return '🚨 Critical Breach Detected!';
    default:
      return 'Upgrade to Pro';
  }
};

const getMessage = () => {
  switch (props.type) {
    case 'daily-limit':
      return "You've used your 3 free searches today. Upgrade to Pro for unlimited searches.";
    case 'views-limit':
      return "You've viewed all your free breach details. Upgrade to see the full report.";
    case 'critical-alert':
      return "We found a critical breach containing your password! Upgrade immediately to see details and request takedown.";
    default:
      return "Unlock all features with Pro.";
  }
};
</script>

<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <!-- Backdrop -->
    <div 
      class="absolute inset-0 bg-black/80 backdrop-blur-sm"
      @click="emit('close')"
    ></div>

    <!-- Modal -->
    <div class="relative bg-gray-900 rounded-2xl border border-gray-700 max-w-lg w-full overflow-hidden shadow-2xl">
      <!-- Header gradient -->
      <div class="bg-gradient-to-r from-purple-600 to-pink-600 px-6 py-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-2">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
            <h2 class="text-xl font-bold text-white">🔒 {{ getTitle() }}</h2>
          </div>
          <button 
            @click="emit('close')"
            class="text-white/80 hover:text-white transition-colors"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      </div>

      <!-- Content -->
      <div class="p-6">
        <!-- Blurred preview -->
        <div class="relative mb-6 p-4 bg-gray-800/50 rounded-xl overflow-hidden">
          <div class="blur-sm select-none">
            <div class="flex items-center space-x-2 mb-2">
              <span class="w-3 h-3 bg-red-500 rounded-full"></span>
              <span class="text-white font-medium">LinkedIn (2021)</span>
            </div>
            <p class="text-gray-400 text-sm">Email, Name, Phone, Job Title...</p>
            <p class="text-gray-500 text-sm mt-1">Password: **********</p>
          </div>
          <div class="absolute inset-0 flex items-center justify-center bg-black/40">
            <span class="px-4 py-2 bg-gray-900/80 rounded-lg text-white text-sm">🔒 Upgrade to view</span>
          </div>
        </div>

        <p class="text-gray-300 mb-6 text-center">
          {{ getMessage() }}
        </p>

        <!-- Pro Features List -->
        <div class="bg-gray-800/50 rounded-xl p-4 mb-6">
          <h3 class="text-white font-medium mb-3">Pro users can:</h3>
          <ul class="space-y-2">
            <li class="flex items-center space-x-2 text-gray-300 text-sm">
              <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              <span>Unlimited searches</span>
            </li>
            <li class="flex items-center space-x-2 text-gray-300 text-sm">
              <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              <span>View all screenshots + OCR text</span>
            </li>
            <li class="flex items-center space-x-2 text-gray-300 text-sm">
              <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              <span>Real-time Telegram alerts</span>
            </li>
            <li class="flex items-center space-x-2 text-gray-300 text-sm">
              <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              <span>Monitor unlimited domains</span>
            </li>
            <li class="flex items-center space-x-2 text-gray-300 text-sm">
              <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              <span>API access (10k calls/mo)</span>
            </li>
          </ul>
        </div>

        <!-- CTA Buttons -->
        <div class="space-y-3">
          <button class="w-full py-4 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white font-bold rounded-xl transition-all shadow-lg shadow-purple-500/30 animate-pulse">
            Start 7-Day Free Trial
          </button>
          <p class="text-center text-gray-500 text-xs">No credit card required</p>
          
          <div class="flex items-center justify-center space-x-4 py-2">
            <span class="text-gray-500 text-sm">or</span>
          </div>

          <button class="w-full py-3 bg-gray-800 hover:bg-gray-700 text-white font-medium rounded-xl transition-all border border-gray-700">
            <span class="flex items-center justify-center space-x-2">
              <span>Unlock this leak only - $4.99</span>
              <span class="text-xs text-gray-400">Bitcoin/Monero</span>
            </span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
