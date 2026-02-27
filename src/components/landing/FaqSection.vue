<script setup lang="ts">
import { ref } from 'vue';

const faqs = ref([
  {
    question: 'Is this legal?',
    answer: 'Yes. DarkExposure aggregates publicly available data from data breaches that have already been published. We do not hack, intrude, or steal data. Our service helps individuals and organizations understand their exposure to protect themselves.',
    isOpen: false
  },
  {
    question: 'Will you sell my data?',
    answer: 'Never. We are fundamentally a privacy company. We do not sell, share, or monetize user data in any way. Our revenue comes exclusively from paid subscriptions and ethical advertising.',
    isOpen: false
  },
  {
    question: 'How is this free?',
    answer: 'Our free tier is designed to be valuable enough that users naturally upgrade to Pro. Think of it as a "freemium" model - free users get genuine value, and Pro subscribers subsidize the free tier while getting advanced features.',
    isOpen: false
  },
  {
    question: 'What data do you actually show?',
    answer: 'For free users, we show breach confirmations (that your email was found) but NOT actual passwords or sensitive data. We show metadata like breach dates and data types. Pro users can access evidence packages with proper authorization.',
    isOpen: false
  },
  {
    question: 'Can I remove my data?',
    answer: 'We can help you identify where your data has been exposed. For actual removal, we offer Pro users access to our takedown request service. You can also contact data brokers directly - we provide guidance on how to do this.',
    isOpen: false
  },
  {
    question: 'Is my search private?',
    answer: 'Yes. We do not log or store your searches. All queries are processed anonymously. We offer Tor (.onion) access for users who need maximum anonymity.',
    isOpen: false
  }
]);

const toggleFaq = (index: number) => {
  faqs.value[index].isOpen = !faqs.value[index].isOpen;
};
</script>

<template>
  <div class="py-12">
    <div class="text-center mb-12">
      <h2 class="text-3xl font-bold mb-4 text-white">Frequently Asked Questions</h2>
      <p class="text-gray-400">Got questions? We've got answers.</p>
    </div>

    <div class="max-w-3xl mx-auto space-y-4">
      <div 
        v-for="(faq, index) in faqs" 
        :key="index"
        class="bg-gray-800/50 backdrop-blur-sm rounded-xl border border-gray-700/50 overflow-hidden"
      >
        <button 
          @click="toggleFaq(index)"
          class="w-full px-6 py-4 flex items-center justify-between text-left hover:bg-gray-700/30 transition-colors"
        >
          <span class="text-white font-medium">{{ faq.question }}</span>
          <svg 
            class="w-5 h-5 text-gray-400 transition-transform duration-300"
            :class="{ 'transform rotate-180': faq.isOpen }"
            fill="none" 
            stroke="currentColor" 
            viewBox="0 0 24 24"
          >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
        
        <div 
          class="overflow-hidden transition-all duration-300"
          :class="faq.isOpen ? 'max-h-40' : 'max-h-0'"
        >
          <p class="px-6 pb-4 text-gray-400">
            {{ faq.answer }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
