<!--
  pages/demo/DealDetail.vue — the page behind /demo/deals/:id (levels 28 and 25).
  Flow: router.js → this page → route.params.id → GET /api/deals/{id} → DealController@show → JSON.
-->
<script setup>
import { ref, watch } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import axios from 'axios';

const route = useRoute();
const router = useRouter();
const deal = ref(null);
const notFound = ref(false);

async function load(id) {
    deal.value = null;
    notFound.value = false;
    try {
        deal.value = (await axios.get(`/api/deals/${id}`)).data;
    } catch (e) {
        notFound.value = e.response?.status === 404;
    }
}

// Going from /demo/deals/1 to /demo/deals/2 REUSES this component, so we watch the param
// instead of only loading in onMounted. { immediate: true } also runs it the first time.
watch(() => route.params.id, load, { immediate: true });
</script>

<template>
    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <p class="text-sm text-slate-500">route.params.id = <span class="font-mono" data-test="param-id">{{ route.params.id }}</span></p>
        <h1 v-if="deal" class="mt-1 text-2xl font-bold" data-test="detail-title">{{ deal.title }}</h1>
        <p v-if="deal" class="text-slate-600">{{ deal.price_label }}</p>
        <p v-if="notFound" class="mt-1 text-red-600">No deal with id {{ route.params.id }}.</p>

        <div class="mt-4 flex gap-3 text-sm">
            <RouterLink :to="{ name: 'demo-deal', params: { id: Number(route.params.id) + 1 } }" class="text-emerald-700 hover:underline">Next id →</RouterLink>
            <!-- router.back() = the browser's Back button -->
            <button type="button" class="text-slate-600 hover:underline" @click="router.back()">← Back</button>
            <RouterLink to="/levels/23" class="text-slate-600 hover:underline">Level 23</RouterLink>
            <RouterLink to="/levels/25" class="text-slate-600 hover:underline">Level 25</RouterLink>
        </div>
    </div>
</template>
