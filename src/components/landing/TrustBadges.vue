<script setup lang="ts">
const badges = [
  {
    icon: 'shield',
    title: 'No Logs Policy',
    description: 'We never log your searches or store your data'
  },
  {
    icon: 'onion',
    title: 'Tor-Only Access',
    description: 'Direct .onion access for maximum anonymity'
  },
  {
    icon: 'lock',
    title: 'End-to-End Encrypted',
    description: 'All data encrypted in transit and at rest'
  },
  {
    icon: 'github',
    title: 'Open Source',
    description: 'Our scrapers are open for security audits'
  }
];
</script>

<template>
  <div class="py-12">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
      <div 
        v-for="(badge, index) in badges" 
        :key="index"
        class="bg-gray-800/30 backdrop-blur-sm rounded-xl p-6 border border-gray-700/30 text-center hover:border-purple-500/30 transition-all group"
      >
        <!-- Icon -->
        <div class="w-12 h-12 mx-auto mb-4 rounded-xl flex items-center justify-center bg-gray-700/50 group-hover:bg-purple-500/20 transition-colors">
          <!-- Shield Icon -->
          <svg v-if="badge.icon === 'shield'" class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
          </svg>
          <!-- Onion Icon -->
          <svg v-else-if="badge.icon === 'onion'" class="w-6 h-6 text-purple-400" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/>
            <circle cx="12" cy="12" r="5"/>
          </svg>
          <!-- Lock Icon -->
          <svg v-else-if="badge.icon === 'lock'" class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
          </svg>
          <!-- GitHub Icon -->
          <svg v-else class="w-6 h-6 text-gray-300" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
          </svg>
        </div>
        
        <h3 class="text-white font-semibold mb-1">{{ badge.title }}</h3>
        <p class="text-gray-400 text-sm">{{ badge.description }}</p>
      </div>
    </div>
  </div>
</template>

<style scoped>
@keyframes breathe {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.7; }
}

.group:hover svg {
  animation: breathe 2s ease-in-out infinite;
}
</style>
