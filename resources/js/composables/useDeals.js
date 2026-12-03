/*
 * composables/useDeals.js — all the deal API calls in ONE reusable function (level 18).
 * A "composable" is just a function that uses ref()/computed() and returns them, so any component can share the logic.
 * Flow: component calls useDeals() → gets deals, errors, load(), save(), remove() → each talks to /api/deals.
 */
import { ref } from 'vue';
import axios from 'axios';

export function useDeals() {
    const deals = ref([]);
    const loading = ref(false);
    const errors = ref({});

    async function load() {
        loading.value = true;
        try {
            deals.value = (await axios.get('/api/deals')).data;
        } finally {
            loading.value = false;
        }
    }

    // Create when there is no id, update when there is one. Returns true when it worked.
    async function save(deal) {
        errors.value = {};
        try {
            if (deal.id) {
                const { data } = await axios.put(`/api/deals/${deal.id}`, deal);
                deals.value = deals.value.map((d) => (d.id === data.id ? data : d));
            } else {
                const { data } = await axios.post('/api/deals', deal);
                deals.value.unshift(data);
            }
            return true;
        } catch (e) {
            if (e.response?.status === 422) {
                errors.value = e.response.data.errors;
                return false;
            }
            throw e;
        }
    }

    async function remove(id) {
        await axios.delete(`/api/deals/${id}`);
        deals.value = deals.value.filter((d) => d.id !== id);
    }

    return { deals, loading, errors, load, save, remove };
}
