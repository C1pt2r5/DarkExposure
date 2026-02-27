<template>
  <div>
    <div v-if="results.length === 0" class="text-center py-20 border border-dashed border-slate-800 rounded">
      <p class="text-slate-500 uppercase text-xs tracking-widest">No Intelligence Matching Query Found</p>
    </div>
    <div v-else class="space-y-4">
      <div v-for="leak in results" :key="leak.id" class="result-card rounded-lg p-6">
        <div class="flex justify-between items-start mb-2">
          <h3 class="text-lg font-bold text-sky-400">{{ leak.title }}</h3>
          <span class="bg-slate-900 border border-slate-800 text-[10px] px-2 py-1 rounded">RISK ID: {{ leak.risk_score }}</span>
        </div>
        <div class="text-xs text-slate-500 font-mono mb-4">{{ leak.source_forum }} | Detected: {{ leak.discovered_at }}</div>
        <p class="text-sm text-slate-400 line-clamp-2 leading-relaxed mb-4">
          {{ leak.summary || leak.content.slice(0, 200) }}
        </p>
        <div class="flex gap-4">
          <span v-if="leak.has_credentials" class="text-[9px] bg-red-500/10 text-red-500 border border-red-500/30 px-2 py-0.5 rounded font-bold uppercase">Credentials Included</span>
          <span v-if="leak.has_source_code" class="text-[9px] bg-sky-500/10 text-sky-500 border border-sky-500/30 px-2 py-0.5 rounded font-bold uppercase">Source Code</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const props = defineProps({
  query: String,
});

const results = ref([]);

onMounted(async () => {
  if (props.query) {
    const response = await fetch(`/api/v1/leaks/search?q=${encodeURIComponent(props.query)}`);
    if (response.ok) {
      results.value = await response.json();
    }
  }
});
</script>

<style scoped>
.result-card {
  background: #0a0a0a;
  border: 1px solid #1a1a1a;
  transition: all 0.2s;
}
.result-card:hover {
  border-color: #0ea5e9;
  box-shadow: 0 0 15px rgba(14, 165, 233, 0.1);
}
</style>
