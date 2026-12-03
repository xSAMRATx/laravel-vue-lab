/*
 * stores/deals.js — a store that loads data from Laravel ONCE and shares it (level 30).
 * Flow: any component → useDealsStore().fetch() → GET /api/deals (only if not loaded yet) → state.items.
 */
import { defineStore } from 'pinia';
import axios from 'axios';

export const useDealsStore = defineStore('deals', {
    state: () => ({
        items: [],
        loadedAt: null,  // when we last asked Laravel
        requests: 0,     // how many times we really called the API (to prove the caching)
    }),

    getters: {
        activeDeals: (state) => state.items.filter((deal) => deal.active),
        cheapest: (state) => [...state.items].sort((a, b) => a.price - b.price)[0] ?? null,
    },

    actions: {
        // force = true skips the cache and asks Laravel again
        async fetch(force = false) {
            if (this.loadedAt && !force) return;
            this.requests++;
            this.items = (await axios.get('/api/deals')).data;
            this.loadedAt = new Date().toLocaleTimeString();
        },
    },
});
