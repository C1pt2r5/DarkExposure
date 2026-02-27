<script setup lang="ts">
import { onMounted } from 'vue';
import { RouterView } from 'vue-router';
import { provideFreeTierState } from './composables/useFreeTier';

// Provide global state to all components
const freeTierState = provideFreeTierState();

// Reset daily limits on new day
onMounted(() => {
  const today = new Date().toDateString();
  if (freeTierState.value.lastReset !== today) {
    freeTierState.value.dailySearches = 0;
    freeTierState.value.viewedBreaches = 0;
    freeTierState.value.lastReset = today;
  }
});
</script>

<template>
  <div class="min-h-screen bg-gray-900 text-gray-100">
    <RouterView v-slot="{ Component }">
      <transition name="fade" mode="out-in">
        <component :is="Component" />
      </transition>
    </RouterView>
  </div>
</template>

<style>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

/* Custom scrollbar */
::-webkit-scrollbar {
  width: 8px;
}

::-webkit-scrollbar-track {
  background: #1f2937;
}

::-webkit-scrollbar-thumb {
  background: #4b5563;
  border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
  background: #6b7280;
}
</style>