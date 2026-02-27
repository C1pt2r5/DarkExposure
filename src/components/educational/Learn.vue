<script setup lang="ts">
import { ref } from 'vue';

const activeSection = ref('anatomy');

const sections = ref([
  {
    id: 'anatomy',
    title: 'Anatomy of a Data Breach',
    description: 'Learn how data breaches happen and what happens to your stolen data.',
    icon: 'document-search'
  },
  {
    id: 'marketplace',
    title: 'Dark Web Marketplace Tour',
    description: 'See how hackers buy and sell stolen data on dark web forums.',
    icon: 'shopping-cart'
  },
  {
    id: 'protect',
    title: 'Protect Yourself',
    description: 'Practical steps to secure your digital identity.',
    icon: 'shield-check'
  }
]);

const content = ref({
  anatomy: {
    title: 'How Data Breaches Work',
    sections: [
      {
        heading: '1. Initial Access',
        content: 'Hackers gain access through phishing attacks, exploited vulnerabilities, or stolen credentials. They may use malware, social engineering, or brute force attacks.'
      },
      {
        heading: '2. Data Exfiltration',
        content: 'Once inside, attackers move laterally through the network, identifying and copying valuable data databases containing personal information.'
      },
      {
        heading: '3. Data Monetization',
        content: 'Stolen data is packaged and sold on dark web marketplaces. Prices vary based on data type, freshness, and completeness.'
      }
    ]
  },
  marketplace: {
    title: 'Dark Web Marketplace Tour',
    sections: [
      {
        heading: 'What You\'ll Find',
        content: 'Credit card numbers, bank accounts, Social Security numbers, medical records, login credentials, and more are all bought and sold daily.'
      },
      {
        heading: 'Price Ranges',
        content: 'Fullz (complete identity) $10-100, Credit cards $5-50, Medical records $1-50, Email credentials $1-10'
      }
    ]
  },
  protect: {
    title: 'How to Protect Yourself',
    checklist: [
      'Use unique, complex passwords for every account',
      'Enable two-factor authentication everywhere',
      'Use a password manager',
      'Monitor your credit regularly',
      'Freeze your credit with major bureaus',
      'Use a VPN on public networks',
      'Check if your email has been breached',
      'Be skeptical of unsolicited communications'
    ]
  }
});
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

    <main class="max-w-6xl mx-auto px-4 py-12">
      <!-- Header -->
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-white mb-4">
          Learn About Data Breaches
        </h1>
        <p class="text-gray-400 max-w-2xl mx-auto">
          Knowledge is power. Understand how your data is compromised and how to protect yourself.
        </p>
      </div>

      <div class="grid lg:grid-cols-4 gap-8">
        <!-- Sidebar Navigation -->
        <div class="lg:col-span-1">
          <div class="bg-gray-800/50 rounded-xl border border-gray-700 p-4 sticky top-24">
            <h3 class="text-white font-medium mb-4 px-2">Topics</h3>
            <nav class="space-y-2">
              <button 
                v-for="section in sections" 
                :key="section.id"
                @click="activeSection = section.id"
                class="w-full text-left px-4 py-3 rounded-lg transition-all"
                :class="activeSection === section.id 
                  ? 'bg-purple-600/20 text-purple-300 border border-purple-500/30' 
                  : 'text-gray-400 hover:text-white hover:bg-gray-700/50'"
              >
                <span class="font-medium">{{ section.title }}</span>
              </button>
            </nav>
          </div>
        </div>

        <!-- Content Area -->
        <div class="lg:col-span-3">
          <!-- Anatomy Section -->
          <div v-if="activeSection === 'anatomy'" class="space-y-6">
            <h2 class="text-3xl font-bold text-white">
              {{ content.anatomy.title }}
            </h2>

            <!-- 3D Visualization Placeholder -->
            <div class="bg-gray-800/50 rounded-2xl border border-gray-700 p-8 mb-8">
              <div class="aspect-video bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl flex items-center justify-center relative overflow-hidden">
                <!-- Animated visualization -->
                <div class="absolute inset-0">
                  <div class="absolute top-1/4 left-1/4 w-24 h-24 bg-purple-500/20 rounded-full animate-pulse"></div>
                  <div class="absolute top-1/2 right-1/4 w-32 h-32 bg-pink-500/20 rounded-full animate-pulse" style="animation-delay: 0.5s;"></div>
                  <div class="absolute bottom-1/4 left-1/3 w-20 h-20 bg-blue-500/20 rounded-full animate-pulse" style="animation-delay: 1s;"></div>
                </div>
                <div class="relative text-center">
                  <svg class="w-16 h-16 text-purple-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                  </svg>
                  <p class="text-gray-400">Interactive 3D visualization</p>
                  <p class="text-gray-500 text-sm">coming soon</p>
                </div>
              </div>
            </div>

            <!-- Content Sections -->
            <div class="space-y-6">
              <div 
                v-for="(section, index) in content.anatomy.sections" 
                :key="index"
                class="bg-gray-800/50 rounded-xl border border-gray-700 p-6"
              >
                <h3 class="text-xl font-bold text-white mb-3">{{ section.heading }}</h3>
                <p class="text-gray-400 leading-relaxed">{{ section.content }}</p>
              </div>
            </div>
          </div>

          <!-- Marketplace Section -->
          <div v-if="activeSection === 'marketplace'" class="space-y-6">
            <h2 class="text-3xl font-bold text-white">
              {{ content.marketplace.title }}
            </h2>

            <!-- Blurred Screenshots -->
            <div class="grid md:grid-cols-2 gap-4 mb-8">
              <div class="relative bg-gray-800/50 rounded-xl border border-gray-700 p-4 overflow-hidden">
                <div class="blur-sm select-none">
                  <div class="bg-gray-700 h-32 rounded-lg mb-3"></div>
                  <div class="space-y-2">
                    <div class="bg-gray-700 h-4 rounded w-3/4"></div>
                    <div class="bg-gray-700 h-4 rounded w-1/2"></div>
                  </div>
                </div>
                <div class="absolute inset-0 flex items-center justify-center bg-black/60">
                  <span class="px-4 py-2 bg-gray-900/80 rounded-lg text-white text-sm">🔒 Pro only</span>
                </div>
              </div>
              
              <div class="bg-gray-800/50 rounded-xl border border-gray-700 p-6">
                <h3 class="text-xl font-bold text-white mb-4">Typical Prices</h3>
                <div class="space-y-3">
                  <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Full identity records</span>
                    <span class="text-white font-medium">$10-100</span>
                  </div>
                  <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Credit card numbers</span>
                    <span class="text-white font-medium">$5-50</span>
                  </div>
                  <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Medical records</span>
                    <span class="text-white font-medium">$1-50</span>
                  </div>
                  <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Email credentials</span>
                    <span class="text-white font-medium">$1-10</span>
                  </div>
                </div>
              </div>
            </div>

            <div 
              v-for="(section, index) in content.marketplace.sections" 
              :key="index"
              class="bg-gray-800/50 rounded-xl border border-gray-700 p-6"
            >
              <h3 class="text-xl font-bold text-white mb-3">{{ section.heading }}</h3>
              <p class="text-gray-400 leading-relaxed">{{ section.content }}</p>
            </div>
          </div>

          <!-- Protect Section -->
          <div v-if="activeSection === 'protect'" class="space-y-6">
            <h2 class="text-3xl font-bold text-white">
              {{ content.protect.title }}
            </h2>

            <!-- Checklist -->
            <div class="bg-gray-800/50 rounded-xl border border-gray-700 p-6">
              <div class="grid md:grid-cols-2 gap-4">
                <div 
                  v-for="(item, index) in content.protect.checklist" 
                  :key="index"
                  class="flex items-start space-x-3 p-3 bg-gray-700/30 rounded-lg"
                >
                  <div class="w-6 h-6 bg-green-500/20 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                  </div>
                  <span class="text-gray-300">{{ item }}</span>
                </div>
              </div>
            </div>

            <!-- CTA -->
            <div class="bg-gradient-to-r from-purple-600/20 to-pink-600/20 border border-purple-500/30 rounded-xl p-6 text-center">
              <h3 class="text-xl font-bold text-white mb-2">Check Your Exposure</h3>
              <p class="text-gray-400 mb-4">See if your data has been compromised in any known breaches.</p>
              <router-link 
                to="/"
                class="inline-block px-6 py-3 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white font-medium rounded-xl transition-all"
              >
                Start Free Scan
              </router-link>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>
