<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';

const userCount = ref(127493);
const activityFeed = ref([
  { name: 'John D.', country: '🇺🇸', action: 'found 3 breaches', time: '2m ago' },
  { name: 'Sarah M.', country: '🇬🇧', action: 'started monitoring', time: '5m ago' },
  { name: 'Mike R.', country: '🇩🇪', action: 'checked exposure', time: '8m ago' },
  { name: 'Anna K.', country: '🇫🇷', action: 'found 7 breaches', time: '12m ago' },
]);

let interval: number;

onMounted(() => {
  // Simulate growing user count
  interval = setInterval(() => {
    userCount.value += Math.floor(Math.random() * 3);
  }, 3000) as unknown as number;
});

onUnmounted(() => {
  clearInterval(interval);
});

const formatNumber = (num: number) => {
  return num.toLocaleString();
};
</script>

<template>
  <div class="py-12">
    <!-- User Counter -->
    <div class="text-center mb-8">
      <div class="inline-flex items-center space-x-2 bg-gray-800/50 backdrop-blur-sm rounded-full px-6 py-3 border border-gray-700/50">
        <span class="text-3xl font-bold text-white">
          {{ formatNumber(userCount) }}
        </span>
        <span class="text-gray-400">people monitoring the dark web</span>
        <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
      </div>
    </div>

    <!-- Activity Feed -->
    <div class="max-w-2xl mx-auto">
      <div class="bg-gray-800/30 backdrop-blur-sm rounded-xl border border-gray-700/30 p-4">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-sm font-medium text-gray-400">Live Activity</h3>
          <span class="text-xs text-gray-500">Real-time</span>
        </div>
        <div class="space-y-2">
          <div 
            v-for="(activity, index) in activityFeed" 
            :key="index"
            class="flex items-center justify-between text-sm animate-pulse"
            :style="{ animationDelay: `${index * 0.5}s` }"
          >
            <div class="flex items-center space-x-3">
              <span class="text-lg">{{ activity.country }}</span>
              <span class="text-white font-medium">{{ activity.name }}</span>
              <span class="text-gray-500">{{ activity.action }}</span>
            </div>
            <span class="text-gray-500 text-xs">{{ activity.time }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
