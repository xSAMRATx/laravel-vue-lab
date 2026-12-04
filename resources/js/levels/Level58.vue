<!--
  Level 58 — Filters and sorting (active, price range, column)
  All filters live in ONE reactive object. When any of them changes, page 1 of the new result is loaded.
  Flow: change a filter → watch(filters, deep) → GET /api/trips?city=Dubai&active=1&min_price=…&sort=price&direction=desc
        → TripIndexRequest checks every value (unknown sort column? max < min? → 422) → TripController adds only the filters sent.
-->
<script setup>
import { onMounted, onWatcherCleanup, reactive, ref, watch } from 'vue';
import axios from 'axios';
import BaseInput from '../components/base/BaseInput.vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseAlert from '../components/base/BaseAlert.vue';
import TripList from '../components/lists/TripList.vue';
import PageButtons from '../components/lists/PageButtons.vue';

const empty = { city: '', active: '', min_price: '', max_price: '', sort: 'departs_on', direction: 'asc' };
const filters = reactive({ ...empty });
const page = ref(1);

const trips = ref([]);
const meta = ref(null);
const cities = ref([]);
const errors = ref({}); // Laravel's 422 errors: { max_price: ['…'] }

// Only send filters that have a value: { city: '', active: '1' } → ?active=1
function params(extra = {}) {
    const all = { ...filters, page: page.value, per_page: 8, ...extra };
    return Object.fromEntries(Object.entries(all).filter(([, value]) => value !== '' && value !== null));
}

async function load(extra) {
    try {
        const { data } = await axios.get('/api/trips', { params: params(extra) });
        trips.value = data.data;
        meta.value = data.meta;
        cities.value = data.cities;
        errors.value = {};
    } catch (error) {
        if (error.response?.status !== 422) throw error;
        errors.value = error.response.data.errors; // show them next to the fields; keep the old rows
    }
}

// deep: true = also react when ONE property inside the object changes (filters.city = 'Dubai')
watch(filters, () => {
    page.value = 1; // new filters → the old page number may not exist any more
    const timer = setTimeout(load, 300); // small wait so typing "25000" sends 1 request, not 5
    onWatcherCleanup(() => clearTimeout(timer));
}, { deep: true });

function goTo(n) {
    page.value = n;
    load();
}

function reset() {
    Object.assign(filters, empty);
}

onMounted(() => load());
</script>

<template>
    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <label class="label">City
                <select v-model="filters.city" class="input mt-1 w-full" data-test="filter-city">
                    <option value="">All cities</option>
                    <option v-for="city in cities" :key="city" :value="city">{{ city }}</option>
                </select>
            </label>
            <label class="label">Status
                <select v-model="filters.active" class="input mt-1 w-full" data-test="filter-active">
                    <option value="">Active and inactive</option>
                    <option value="1">Active only</option>
                    <option value="0">Inactive only</option>
                </select>
            </label>
            <label class="label">Sort by
                <span class="mt-1 flex gap-2">
                    <select v-model="filters.sort" class="input w-full" data-test="sort">
                        <option value="departs_on">Departure date</option>
                        <option value="price">Price</option>
                        <option value="title">Title</option>
                        <option value="nights">Nights</option>
                    </select>
                    <button type="button" class="btn btn-secondary shrink-0" data-test="direction" :aria-label="`Direction: ${filters.direction}`" @click="filters.direction = filters.direction === 'asc' ? 'desc' : 'asc'">
                        {{ filters.direction === 'asc' ? '↑ low–high' : '↓ high–low' }}
                    </button>
                </span>
            </label>
            <BaseInput v-model="filters.min_price" type="number" min="0" step="1000" label="Lowest price (BDT)" data-test="min-price" :error="errors.min_price?.[0]" />
            <BaseInput v-model="filters.max_price" type="number" min="0" step="1000" label="Highest price (BDT)" data-test="max-price" :error="errors.max_price?.[0]" />
            <div class="flex flex-wrap items-end gap-2">
                <BaseButton variant="ghost" data-test="reset" @click="reset">Reset filters</BaseButton>
                <!-- Sends ?sort=password on purpose: the whitelist in TripIndexRequest answers 422 -->
                <BaseButton variant="secondary" size="sm" data-test="bad-sort" @click="load({ sort: 'password' })">Try ?sort=password</BaseButton>
            </div>
        </div>

        <BaseAlert v-if="errors.sort" tone="danger" title="422 from Laravel" data-test="sort-error">{{ errors.sort[0] }}</BaseAlert>

        <template v-if="meta">
            <TripList :trips="trips" />
            <PageButtons :meta="meta" @go="goTo" />
        </template>
    </div>
</template>
