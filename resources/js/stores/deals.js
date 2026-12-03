/*
 * stores/deals.js — a setup store that loads data from Laravel ONCE and shares it (level 30).
 * Flow: any component → useDealsStore().fetch() → GET /api/deals (only if not loaded yet) → items.
 */
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import axios from 'axios';

export const useDealsStore = defineStore('deals', () => {
    const items = ref([]);
    const loadedAt = ref(null); // when we last asked Laravel
    const requests = ref(0);    // how many times we really called the API (to prove the caching)

    const activeDeals = computed(() => items.value.filter((deal) => deal.active));
    const cheapest = computed(() => items.value.toSorted((a, b) => a.price - b.price)[0] ?? null);

    // force = true skips the cache and asks Laravel again
    async function fetch(force = false) {
        if (loadedAt.value && !force) return;
        requests.value++;
        items.value = (await axios.get('/api/deals')).data;
        loadedAt.value = new Date().toLocaleTimeString();
    }

    return { items, loadedAt, requests, activeDeals, cheapest, fetch };
});
