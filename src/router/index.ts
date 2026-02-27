import { createRouter, createWebHistory } from 'vue-router';
import LandingPage from '../components/landing/LandingPage.vue';
import SearchResults from '../components/search/SearchResults.vue';
import RiskScore from '../components/gamification/RiskScore.vue';
import Pricing from '../components/pricing/Pricing.vue';
import Learn from '../components/educational/Learn.vue';

const routes = [
  {
    path: '/',
    name: 'Landing',
    component: LandingPage,
    meta: { title: 'DarkExposure - Free Dark Web Monitoring' }
  },
  {
    path: '/results',
    name: 'SearchResults',
    component: SearchResults,
    meta: { title: 'Search Results - DarkExposure' }
  },
  {
    path: '/risk-score',
    name: 'RiskScore',
    component: RiskScore,
    meta: { title: 'Exposure Risk Score Calculator' }
  },
  {
    path: '/pricing',
    name: 'Pricing',
    component: Pricing,
    meta: { title: 'Pricing - DarkExposure' }
  },
  {
    path: '/learn',
    name: 'Learn',
    component: Learn,
    meta: { title: 'Learn About Data Breaches - DarkExposure' }
  }
];

const router = createRouter({
  history: createWebHistory(),
  routes
});

router.beforeEach((to, from, next) => {
  document.title = String(to.meta.title || 'DarkExposure');
  next();
});

export default router;
