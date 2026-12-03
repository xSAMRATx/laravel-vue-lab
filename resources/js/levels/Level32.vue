<!--
  Level 32 — Package: TanStack Query (@tanstack/vue-query) — API data with caching built in
  Solves: what we hand-wrote in level 30's store — loading, errors, caching, refetching, and refreshing lists after a change.
  Install: npm install @tanstack/vue-query   (then app.use(VueQueryPlugin) in app.js)
-->
<script setup>
import { ref } from 'vue';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import axios from 'axios';

const queryClient = useQueryClient();

// useQuery: one KEY (['deals']) + one function that fetches. Any component using the same key shares the cache.
const { data: deals, isPending, isFetching, error, dataUpdatedAt } = useQuery({
    queryKey: ['deals'],
    queryFn: async () => (await axios.get('/api/deals')).data,
    staleTime: 30_000, // for 30 s the cached list counts as fresh → no new request when you come back
});

// useMutation: for changes (POST/PUT/DELETE). After success we "invalidate" the list → it refetches by itself.
const title = ref('');
const addDeal = useMutation({
    mutationFn: (deal) => axios.post('/api/deals', deal),
    onSuccess: () => {
        title.value = '';
        queryClient.invalidateQueries({ queryKey: ['deals'] });
    },
});
</script>

<template>
    <p class="text-sm text-slate-500">
        <span v-if="isFetching" data-test="vq-fetching">Fetching…</span>
        <span v-else>Cached at {{ new Date(dataUpdatedAt).toLocaleTimeString() }} — leave and come back within 30 s: no new request.</span>
    </p>

    <form class="mt-3 flex gap-2" @submit.prevent="addDeal.mutate({ title, price: 20000 })">
        <input v-model="title" data-test="vq-title" placeholder="New deal title" class="rounded border px-2 py-1" />
        <button class="rounded bg-emerald-600 px-3 py-1 text-white disabled:opacity-50" :disabled="addDeal.isPending.value">Add</button>
    </form>
    <p v-if="addDeal.isError.value" class="text-sm text-red-600">{{ addDeal.error.value?.response?.data?.message }}</p>

    <p v-if="isPending" class="mt-3 text-slate-500">Loading…</p>
    <p v-else-if="error" class="mt-3 text-red-600">Could not load deals.</p>
    <ul v-else class="mt-3 divide-y" data-test="vq-list">
        <li v-for="deal in deals" :key="deal.id" class="py-1.5">{{ deal.title }} <span class="text-sm text-slate-500">{{ deal.price_label }}</span></li>
    </ul>
</template>
