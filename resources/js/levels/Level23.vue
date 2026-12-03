<!--
  Level 23 — Route params: /demo/deals/:id
  One route in router.js serves every deal: /demo/deals/1, /demo/deals/2 … The page reads route.params.id.
  Flow: RouterLink → /demo/deals/2 → router.js matches '/demo/deals/:id' → pages/demo/DealDetail.vue → GET /api/deals/2
-->
<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import axios from 'axios';

const deals = ref([]);
onMounted(async () => {
    deals.value = (await axios.get('/api/deals')).data;
});
</script>

<template>
    <p class="mb-2 text-sm text-slate-600">Each link goes to the same page component with a different :id.</p>
    <ul class="space-y-1">
        <li v-for="deal in deals" :key="deal.id">
            <RouterLink :to="{ name: 'demo-deal', params: { id: deal.id } }" class="text-emerald-700 hover:underline">
                /demo/deals/{{ deal.id }} — {{ deal.title }}
            </RouterLink>
        </li>
    </ul>
</template>
