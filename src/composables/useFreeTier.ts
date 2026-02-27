import { ref, provide, inject, type Ref } from 'vue';

// Type definition for free tier state
interface FreeTierState {
  dailySearches: number;
  domainsMonitored: number;
  viewedBreaches: number;
  lastReset: string;
  isLimited: boolean;
  showPaywall: boolean;
  paywallType: string;
}

// Create the state
const freeTierState = ref<FreeTierState>({
  dailySearches: 0,
  domainsMonitored: 0,
  viewedBreaches: 0,
  lastReset: new Date().toDateString(),
  isLimited: false,
  showPaywall: false,
  paywallType: ''
});

// Provide function - call this in App.vue
export function provideFreeTierState() {
  provide('freeTierState', freeTierState);
  return freeTierState;
}

// Check if user can perform action
export function canPerformAction(action: string): boolean {
  if (action === 'search' && freeTierState.value.dailySearches >= 3) {
    freeTierState.value.showPaywall = true;
    freeTierState.value.paywallType = 'daily-limit';
    return false;
  }
  if (action === 'view' && freeTierState.value.viewedBreaches >= 5) {
    freeTierState.value.showPaywall = true;
    freeTierState.value.paywallType = 'views-limit';
    return false;
  }
  return true;
}

// Inject function - call this in child components
export function useFreeTier() {
  const state = inject<Ref<FreeTierState>>('freeTierState');
  
  if (!state) {
    console.warn('freeTierState not provided. Make sure to call provideFreeTierState in App.vue');
    return {
      state: freeTierState,
      canPerformAction
    };
  }
  
  return {
    state,
    canPerformAction
  };
}