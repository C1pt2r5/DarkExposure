<script setup lang="ts">
import { ref } from 'vue';

const billingCycle = ref<'monthly' | 'yearly'>('monthly');

const plans = ref([
  {
    name: 'Free',
    price: 0,
    yearlyPrice: 0,
    description: 'Perfect for getting started',
    features: [
      '3 searches per day',
      '1 domain monitor',
      'Weekly digest alerts',
      '5 dark web results',
      'Risk score calculator',
      'Community support'
    ],
    notIncluded: [
      'Real-time alerts',
      'Evidence packages',
      'API access',
      'Screenshot access'
    ],
    cta: 'Get Started',
    popular: false
  },
  {
    name: 'Basic',
    price: 9,
    yearlyPrice: 89,
    description: 'For individuals who need more',
    features: [
      '50 searches per day',
      '5 domain monitors',
      'Daily alerts',
      '50 dark web results',
      'Screenshot access (no download)',
      'No ads',
      'Email support'
    ],
    notIncluded: [
      'Evidence packages',
      'API access',
      'Real-time alerts'
    ],
    cta: 'Start Free Trial',
    popular: false
  },
  {
    name: 'Pro',
    price: 99,
    yearlyPrice: 990,
    description: 'For security professionals',
    features: [
      'Unlimited searches',
      '50 domain monitors',
      'Real-time alerts',
      'Unlimited results',
      'Evidence packages',
      'API access (10k calls/mo)',
      'Priority support',
      'Telegram/Slack integration'
    ],
    notIncluded: [],
    cta: 'Start Free Trial',
    popular: true
  },
  {
    name: 'Enterprise',
    price: 999,
    yearlyPrice: 9990,
    description: 'For large organizations',
    features: [
      'Everything in Pro',
      'Unlimited domains',
      'White-label portal',
      'Custom scrapers',
      'Takedown service',
      'Dedicated .onion node',
      'Phone support'
    ],
    notIncluded: [],
    cta: 'Contact Sales',
    popular: false
  }
]);

const getPrice = (plan: any) => {
  if (billingCycle.value === 'yearly') {
    return plan.yearlyPrice;
  }
  return plan.price;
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

    <main class="max-w-7xl mx-auto px-4 py-12">
      <!-- Header -->
      <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-white mb-4">
          Simple, Transparent Pricing
        </h1>
        <p class="text-gray-400 max-w-2xl mx-auto mb-8">
          Choose the plan that's right for you. All plans include a 7-day free trial.
        </p>

        <!-- Billing Toggle -->
        <div class="inline-flex items-center bg-gray-800 rounded-full p-1">
          <button 
            @click="billingCycle = 'monthly'"
            class="px-6 py-2 rounded-full font-medium transition-all"
            :class="billingCycle === 'monthly' ? 'bg-purple-600 text-white' : 'text-gray-400 hover:text-white'"
          >
            Monthly
          </button>
          <button 
            @click="billingCycle = 'yearly'"
            class="px-6 py-2 rounded-full font-medium transition-all"
            :class="billingCycle === 'yearly' ? 'bg-purple-600 text-white' : 'text-gray-400 hover:text-white'"
          >
            Yearly
            <span class="ml-1 text-xs text-green-400">-20%</span>
          </button>
        </div>
      </div>

      <!-- Pricing Cards -->
      <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div 
          v-for="plan in plans" 
          :key="plan.name"
          class="relative bg-gray-800/50 rounded-2xl border transition-all hover:transform hover:-translate-y-2"
          :class="plan.popular ? 'border-purple-500/50 shadow-lg shadow-purple-500/20' : 'border-gray-700/50'"
        >
          <!-- Popular Badge -->
          <div v-if="plan.popular" class="absolute -top-3 left-1/2 transform -translate-x-1/2">
            <span class="bg-gradient-to-r from-purple-500 to-pink-500 text-white text-xs font-bold px-4 py-1 rounded-full">
              MOST POPULAR
            </span>
          </div>

          <div class="p-6">
            <!-- Plan Name -->
            <h3 class="text-xl font-bold text-white mb-2">{{ plan.name }}</h3>
            <p class="text-gray-400 text-sm mb-4">{{ plan.description }}</p>

            <!-- Price -->
            <div class="mb-6">
              <span class="text-4xl font-bold text-white">${{ getPrice(plan) }}</span>
              <span class="text-gray-400 text-sm">/{{ billingCycle === 'yearly' ? 'year' : 'month' }}</span>
            </div>

            <!-- CTA -->
            <button 
              class="w-full py-3 rounded-xl font-medium transition-all mb-6"
              :class="plan.popular 
                ? 'bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white shadow-lg shadow-purple-500/30' 
                : 'bg-gray-700 hover:bg-gray-600 text-white'"
            >
              {{ plan.cta }}
            </button>

            <!-- Features -->
            <ul class="space-y-3">
              <li 
                v-for="feature in plan.features" 
                :key="feature"
                class="flex items-start space-x-2 text-sm"
              >
                <svg class="w-4 h-4 text-green-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span class="text-gray-300">{{ feature }}</span>
              </li>
              <li 
                v-for="feature in plan.notIncluded" 
                :key="feature"
                class="flex items-start space-x-2 text-sm"
              >
                <svg class="w-4 h-4 text-gray-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span class="text-gray-500">{{ feature }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <!-- FAQ Link -->
      <div class="text-center mt-12">
        <p class="text-gray-400">
          Have questions? 
          <a href="#" class="text-purple-400 hover:text-purple-300">Contact our sales team</a>
        </p>
      </div>
    </main>
  </div>
</template>
