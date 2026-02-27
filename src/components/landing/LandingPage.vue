<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import SocialProof from './SocialProof.vue';
import FeatureComparison from './FeatureComparison.vue';
import TrustBadges from './TrustBadges.vue';
import FaqSection from './FaqSection.vue';
import InstantCheck from '../search/InstantCheck.vue';
import PaywallModal from '../search/PaywallModal.vue';

const router = useRouter();
const showPaywall = ref(false);
const paywallType = ref('');

// Free tier state
const freeTier = ref({
  searchesRemaining: 3,
  dailyLimit: 3,
  isLoggedIn: false
});

const handleScanComplete = (results: any) => {
  // Navigate to results page with data
  router.push({ 
    path: '/results', 
    query: { email: results.email, breached: results.breached } 
  });
};

const handleLimitReached = (type: string) => {
  paywallType.value = type;
  showPaywall.value = true;
};

const scrollToCheck = () => {
  const element = document.getElementById('instant-check');
  if (element) {
    element.scrollIntoView({ behavior: 'smooth' });
  }
};
</script>

<template>
  <div class="min-h-screen bg-gradient-to-b from-gray-900 via-purple-950/20 to-gray-900">
    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-gray-900/80 backdrop-blur-lg border-b border-gray-800">
      <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
        <div class="flex items-center space-x-3">
          <div class="w-10 h-10 bg-gradient-to-br from-purple-600 to-pink-600 rounded-lg flex items-center justify-center shadow-lg shadow-purple-500/30">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
          </div>
          <h1 class="text-2xl font-bold bg-gradient-to-r from-white to-purple-300 bg-clip-text text-transparent">
            DarkExposure
          </h1>
          <span class="px-2 py-1 bg-purple-500/20 text-purple-300 text-xs font-medium rounded-full border border-purple-500/30">
            FREE
          </span>
        </div>
        
        <div class="flex items-center space-x-4">
          <a href="#features" class="text-gray-400 hover:text-white transition-colors">Features</a>
          <a href="#pricing" class="text-gray-400 hover:text-white transition-colors">Pricing</a>
          <a href="/learn" class="text-gray-400 hover:text-white transition-colors">Learn</a>
          <router-link to="/pricing" class="px-4 py-2 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white font-medium rounded-lg transition-all shadow-lg shadow-purple-500/30">
            Upgrade to Pro
          </router-link>
        </div>
      </div>
    </nav>

    <!-- Hero Section -->
    <section class="relative pt-32 pb-20 overflow-hidden">
      <!-- Animated background -->
      <div class="absolute inset-0 overflow-hidden">
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-purple-500/10 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-pink-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
        
        <!-- Grid pattern -->
        <div class="absolute inset-0 bg-[linear-gradient(rgba(139,92,246,0.03)_1px,transparent_1px),linear-gradient(90deg,rgba(139,92,246,0.03)_1px,transparent_1px)] bg-[size:50px_50px]"></div>
      </div>

      <div class="relative max-w-7xl mx-auto px-4">
        <div class="text-center mb-12">
          <div class="inline-flex items-center space-x-2 bg-purple-500/10 border border-purple-500/20 rounded-full px-4 py-2 mb-6">
            <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
            <span class="text-purple-300 text-sm font-medium">127,493 free users protected today</span>
          </div>
          
          <h1 class="text-5xl md:text-7xl font-bold mb-6 leading-tight">
            <span class="bg-gradient-to-r from-white via-purple-200 to-purple-400 bg-clip-text text-transparent">
              Find Your Leaks
            </span>
            <br>
            <span class="bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">
              Before Hackers Do
            </span>
          </h1>
          
          <p class="text-xl text-gray-400 max-w-3xl mx-auto mb-8">
            Search the dark web for your email, password, or domain. 
            Discover what's been leaked and take action before it's exploited.
          </p>

          <!-- CTA Buttons -->
          <div class="flex flex-col sm:flex-row items-center justify-center space-y-4 sm:space-y-0 sm:space-x-4">
            <button 
              @click="scrollToCheck"
              class="group relative px-8 py-4 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white font-bold text-lg rounded-xl transition-all shadow-xl shadow-purple-500/30 hover:shadow-purple-500/50 transform hover:scale-105"
            >
              <span class="flex items-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <span>Check Your Exposure - Free</span>
              </span>
              <div class="absolute inset-0 rounded-xl bg-gradient-to-r from-purple-600 to-pink-600 animate-pulse opacity-0 group-hover:opacity-20"></div>
            </button>
            
            <router-link 
              to="/risk-score"
              class="px-8 py-4 bg-gray-800 hover:bg-gray-700 text-white font-medium text-lg rounded-xl transition-all border border-gray-700 hover:border-purple-500/50"
            >
              <span class="flex items-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                <span>Calculate Risk Score</span>
              </span>
            </router-link>
          </div>

          <!-- No login required badge -->
          <p class="mt-4 text-gray-500 text-sm">
            🔒 No login required • 3 free searches per day • Instant results
          </p>
        </div>

        <!-- 3D Dark Web Globe Visualization -->
        <div class="relative max-w-4xl mx-auto mb-16">
          <div class="relative aspect-video rounded-2xl overflow-hidden bg-gray-800/50 border border-gray-700/50 backdrop-blur-sm">
            <!-- Globe animation placeholder -->
            <div class="absolute inset-0 flex items-center justify-center">
              <div class="relative w-64 h-64">
                <!-- Rotating rings -->
                <div class="absolute inset-0 border-2 border-purple-500/30 rounded-full animate-spin" style="animation-duration: 10s;"></div>
                <div class="absolute inset-4 border-2 border-pink-500/30 rounded-full animate-spin" style="animation-duration: 15s; animation-direction: reverse;"></div>
                <div class="absolute inset-8 border-2 border-purple-400/40 rounded-full animate-spin" style="animation-duration: 20s;"></div>
                
                <!-- Center glow -->
                <div class="absolute inset-0 flex items-center justify-center">
                  <div class="w-32 h-32 bg-gradient-to-br from-purple-600 to-pink-600 rounded-full blur-2xl opacity-50 animate-pulse"></div>
                </div>
                
                <!-- Globe dots -->
                <div class="absolute top-1/4 left-1/4 w-2 h-2 bg-purple-400 rounded-full animate-ping"></div>
                <div class="absolute top-1/3 right-1/3 w-2 h-2 bg-pink-400 rounded-full animate-ping" style="animation-delay: 0.5s;"></div>
                <div class="absolute bottom-1/3 left-1/3 w-2 h-2 bg-purple-300 rounded-full animate-ping" style="animation-delay: 1s;"></div>
                <div class="absolute bottom-1/4 right-1/4 w-2 h-2 bg-pink-300 rounded-full animate-ping" style="animation-delay: 1.5s;"></div>
              </div>
            </div>
            
            <!-- Overlay text -->
            <div class="absolute bottom-4 left-4 right-4 flex items-center justify-between">
              <div class="flex items-center space-x-2 bg-gray-900/80 px-3 py-2 rounded-lg">
                <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                <span class="text-sm text-gray-300">Scanning 847 breach databases...</span>
              </div>
              <div class="text-purple-400 text-sm font-mono">2.4B+ records indexed</div>
            </div>
          </div>
        </div>

        <!-- Social Proof -->
        <SocialProof />

        <!-- Features Section -->
        <section id="features" class="py-20">
          <div class="text-center mb-16">
            <h2 class="text-4xl font-bold mb-4">
              <span class="bg-gradient-to-r from-white to-gray-300 bg-clip-text text-transparent">
                Everything You Need to
              </span>
              <br>
              <span class="bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">
                Protect Your Digital Identity
              </span>
            </h2>
            <p class="text-xl text-gray-400 max-w-2xl mx-auto">
              Our free tier gives you powerful tools to discover and monitor your exposure on the dark web.
            </p>
          </div>

          <div class="grid md:grid-cols-3 gap-8">
            <!-- Feature 1 -->
            <div class="bg-gray-800/50 backdrop-blur-sm rounded-2xl p-8 border border-gray-700/50 hover:border-purple-500/30 transition-all hover:transform hover:-translate-y-2">
              <div class="w-14 h-14 bg-gradient-to-br from-red-500 to-orange-500 rounded-xl flex items-center justify-center mb-6 shadow-lg">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
              </div>
              <h3 class="text-xl font-bold text-white mb-3">Breach Detection</h3>
              <p class="text-gray-400">
                Instantly check if your email or username has been compromised in known data breaches. Get details on what data was exposed.
              </p>
            </div>

            <!-- Feature 2 -->
            <div class="bg-gray-800/50 backdrop-blur-sm rounded-2xl p-8 border border-gray-700/50 hover:border-purple-500/30 transition-all hover:transform hover:-translate-y-2">
              <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-pink-500 rounded-xl flex items-center justify-center mb-6 shadow-lg">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
              </div>
              <h3 class="text-xl font-bold text-white mb-3">Domain Monitoring</h3>
              <p class="text-gray-400">
                Monitor one domain for free. Receive weekly alerts when your domain is mentioned on dark web forums or paste sites.
              </p>
            </div>

            <!-- Feature 3 -->
            <div class="bg-gray-800/50 backdrop-blur-sm rounded-2xl p-8 border border-gray-700/50 hover:border-purple-500/30 transition-all hover:transform hover:-translate-y-2">
              <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-xl flex items-center justify-center mb-6 shadow-lg">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l97z" />
-11h-                </svg>
              </div>
              <h3 class="text-xl font-bold text-white mb-3">Risk Score</h3>
              <p class="text-gray-400">
                Get your personal exposure score (0-100). See what hackers can find about you across social media and data broker sites.
              </p>
            </div>
          </div>
        </section>

        <!-- Instant Check Section -->
        <section id="instant-check" class="py-20">
          <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 rounded-3xl p-8 md:p-12 border border-gray-700/50 backdrop-blur-sm">
            <div class="text-center mb-8">
              <h2 class="text-3xl font-bold mb-4 text-white">Check Your Exposure Now</h2>
              <p class="text-gray-400">Enter your email to instantly scan for breaches. No signup required.</p>
              <p class="text-purple-400 text-sm mt-2">{{ freeTier.searchesRemaining }} of {{ freeTier.dailyLimit }} free searches remaining today</p>
            </div>
            
            <InstantCheck 
              @complete="handleScanComplete" 
              @limit-reached="handleLimitReached"
              :searches-remaining="freeTier.searchesRemaining"
            />
          </div>
        </section>

        <!-- Feature Comparison -->
        <section id="pricing" class="py-20">
          <FeatureComparison />
        </section>

        <!-- Trust Badges -->
        <TrustBadges />

        <!-- FAQ Section -->
        <FaqSection />

        <!-- Final CTA -->
        <section class="py-20">
          <div class="text-center">
            <h2 class="text-4xl font-bold mb-6 text-white">Still Not Convinced?</h2>
            <p class="text-xl text-gray-400 mb-8 max-w-2xl mx-auto">
              Try our free tier risk-free. No credit card required. 
              No hidden fees. Just powerful dark web monitoring.
            </p>
            <button 
              @click="scrollToCheck"
              class="px-10 py-5 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white font-bold text-xl rounded-xl transition-all shadow-xl shadow-purple-500/30 hover:shadow-purple-500/50 transform hover:scale-105"
            >
              Scan Now - It's Free
            </button>
          </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-gray-800 py-12">
          <div class="flex flex-col md:flex-row items-center justify-between">
            <div class="flex items-center space-x-3 mb-4 md:mb-0">
              <div class="w-8 h-8 bg-gradient-to-br from-purple-600 to-pink-600 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
              </div>
              <span class="text-gray-400 text-sm">© 2026 DarkExposure. Truth in the Shadows.</span>
            </div>
            <div class="flex items-center space-x-6 text-sm text-gray-500">
              <a href="#" class="hover:text-gray-400 transition-colors">Privacy Policy</a>
              <a href="#" class="hover:text-gray-400 transition-colors">Terms of Service</a>
              <a href="#" class="hover:text-gray-400 transition-colors">Contact</a>
            </div>
          </div>
        </footer>
      </div>
    </section>

    <!-- Paywall Modal -->
    <PaywallModal 
      v-if="showPaywall" 
      :type="paywallType"
      @close="showPaywall = false"
    />
  </div>
</template>

<style scoped>
@keyframes float {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-20px); }
}

.animate-float {
  animation: float 6s ease-in-out infinite;
}
</style>
