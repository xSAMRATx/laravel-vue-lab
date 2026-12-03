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
    <p class="text-sm text-muted">
        <span v-if="isFetching" data-test="vq-fetching">Fetching…</span>
        <span v-else>Cached at {{ new Date(dataUpdatedAt).toLocaleTimeString() }} — leave and come back within 30 s: no new request.</span>
    </p>

    <form class="mt-3 flex gap-2" @submit.prevent="addDeal.mutate({ title, price: 20000 })">
        <input v-model="title" data-test="vq-title" placeholder="New deal title" class="input" />
        <button class="btn btn-primary" :disabled="addDeal.isPending.value">Add</button>
    </form>
    <p v-if="addDeal.isError.value" class="text-sm text-danger">{{ addDeal.error.value?.response?.data?.message }}</p>

    <p v-if="isPending" class="mt-3 text-muted">Loading…</p>
    <p v-else-if="error" class="mt-3 text-danger">Could not load deals.</p>
    <ul v-else class="mt-3 divide-y divide-line" data-test="vq-list">
        <li v-for="deal in deals" :key="deal.id" class="py-1.5">{{ deal.title }} <span class="text-sm text-muted">{{ deal.price_label }}</span></li>
    </ul>
</template>
