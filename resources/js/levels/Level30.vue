<!--
  Level 30 — A store that talks to Laravel (load once, use everywhere)
  Flow: onMounted → dealsStore.fetch() → GET /api/deals only the first time → every page reuses state.items.
-->
<script setup>
import { onMounted } from 'vue';
import { useDealsStore } from '../stores/deals';

const dealsStore = useDealsStore();
onMounted(() => dealsStore.fetch());
</script>

<template>
    <p class="text-sm">
        API calls made: <strong data-test="requests">{{ dealsStore.requests }}</strong>
        · loaded at {{ dealsStore.loadedAt ?? '…' }}
    </p>
    <p class="text-sm text-slate-500">Go to level 29 and come back: the number stays the same — no new request.</p>

    <p class="mt-3">Active deals (getter): <strong>{{ dealsStore.activeDeals.length }}</strong> of {{ dealsStore.items.length }}</p>
    <p v-if="dealsStore.cheapest">Cheapest (getter): {{ dealsStore.cheapest.title }} — {{ dealsStore.cheapest.price_label }}</p>

    <button type="button" class="mt-3 rounded bg-slate-200 px-3 py-1 text-sm" data-test="refresh" @click="dealsStore.fetch(true)">Refresh from Laravel</button>
</template>
