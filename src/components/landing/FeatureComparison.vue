<script setup lang="ts">
import { ref } from 'vue';

const tiers = ref([
  {
    name: 'Free',
    price: '$0',
    period: 'forever',
    description: 'Perfect for getting started',
    popular: false,
    features: [
      { name: '3 searches/day', included: true },
      { name: '1 domain monitor', included: true },
      { name: 'Weekly digest', included: true },
      { name: '5 dark web results', included: true },
      { name: 'Risk score calculator', included: true },
      { name: 'Community support', included: true },
      { name: 'Ads displayed', included: true },
    ],
    notIncluded: [
      'Real-time alerts',
      'Evidence packages',
      'API access',
      'Unlimited searches',
      'Screenshot access',
    ]
  },
  {
    name: 'Basic',
    price: '$9',
    period: '/month',
    description: 'For individuals who need more',
    popular: false,
    features: [
      { name: '50 searches/day', included: true },
      { name: '5 domain monitors', included: true },
      { name: 'Daily alerts', included: true },
      { name: '50 dark web results', included: true },
      { name: 'Screenshot access', included: true },
      { name: 'Email support', included: true },
      { name: 'No ads', included: true },
    ],
    notIncluded: [
      'Evidence packages',
      'API access',
      'Real-time alerts',
    ]
  },
  {
    name: 'Pro',
    price: '$99',
    period: '/month',
    description: 'For security professionals',
    popular: true,
    features: [
      { name: 'Unlimited searches', included: true },
      { name: '50 domain monitors', included: true },
      { name: 'Real-time alerts', included: true },
      { name: 'Unlimited results', included: true },
      { name: 'Evidence packages', included: true },
      { name: 'API access (10k/mo)', included: true },
      { name: 'Priority support', included: true },
      { name: 'Telegram/Slack integration', included: true },
    ],
    notIncluded: []
  },
  {
    name: 'Enterprise',
    price: '$999',
    period: '/month',
    description: 'For large organizations',
    popular: false,
    features: [
      { name: 'Everything in Pro', included: true },
      { name: 'Unlimited domains', included: true },
      { name: 'White-label portal', included: true },
      { name: 'Custom scrapers', included: true },
      { name: 'Takedown service', included: true },
      { name: 'Dedicated .onion node', included: true },
      { name: 'Phone support', included: true },
    ],
    notIncluded: []
  }
]);

const getPriceColor = (popular: boolean) => {
  if (popular) return 'from-purple-500 to-pink-500';
  return 'from-gray-600 to-gray-700';
};
</script>

<template>
  <div class="py-12">
    <div class="grid md:grid-cols-4 gap-6">
      <div 
        v-for="tier in tiers" 
        :key="tier.name"
        class="relative bg-gray-800/50 backdrop-blur-sm rounded-2xl border transition-all hover:transform hover:-translate-y-2"
        :class="tier.popular ? 'border-purple-500/50 shadow-lg shadow-purple-500/20' : 'border-gray-700/50'"
      >
        <!-- Popular Badge -->
        <div v-if="tier.popular" class="absolute -top-3 left-1/2 transform -translate-x-1/2">
          <span class="bg-gradient-to-r from-purple-500 to-pink-500 text-white text-xs font-bold px-4 py-1 rounded-full">
            MOST POPULAR
          </span>
        </div>

        <div class="p-6">
          <!-- Tier Name -->
          <h3 class="text-xl font-bold text-white mb-2">{{ tier.name }}</h3>
          
          <!-- Price -->
          <div class="mb-4">
            <span class="text-4xl font-bold bg-gradient-to-r bg-clip-text text-transparent" :class="getPriceColor(tier.popular)">
              {{ tier.price }}
            </span>
            <span class="text-gray-400 text-sm">{{ tier.period }}</span>
          </div>
          
          <p class="text-gray-400 text-sm mb-6">{{ tier.description }}</p>

          <!-- CTA Button -->
          <button 
            class="w-full py-3 rounded-xl font-medium transition-all mb-6"
            :class="tier.popular 
              ? 'bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white shadow-lg shadow-purple-500/30' 
              : 'bg-gray-700 hover:bg-gray-600 text-white'"
          >
            {{ tier.name === 'Free' ? 'Get Started' : 'Start Free Trial' }}
          </button>

          <!-- Features -->
          <ul class="space-y-3">
            <li 
              v-for="feature in tier.features" 
              :key="feature.name"
              class="flex items-center space-x-2 text-sm"
            >
              <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              <span class="text-gray-300">{{ feature.name }}</span>
            </li>
            <li 
              v-for="feature in tier.notIncluded" 
              :key="feature"
              class="flex items-center space-x-2 text-sm"
            >
              <svg class="w-4 h-4 text-gray-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
              <span class="text-gray-500">{{ feature }}</span>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</template>
