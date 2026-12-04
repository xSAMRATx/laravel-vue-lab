<!--
  Level 60 — Package: spatie/laravel-query-builder (filters and sorts from the URL)
  Install: composer require spatie/laravel-query-builder
  The URL follows one standard: ?filter[city]=Dubai&filter[title]=dha&sort=-price&page=2  ("-" = high → low).
  Flow: Vue builds that URL → QueryBuilderTripController → QueryBuilder::for(Trip::class)->allowedFilters([...])->allowedSorts([...])
        → only allowed names are used; anything else answers 400 → paginate() → JSON.
-->
<script setup>
import { computed, onMounted, reactive, ref, watch, onWatcherCleanup } from 'vue';
import axios from 'axios';
import BaseInput from '../components/base/BaseInput.vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseAlert from '../components/base/BaseAlert.vue';
import TripList from '../components/lists/TripList.vue';
import PageButtons from '../components/lists/PageButtons.vue';

const form = reactive({ title: '', city: '', active: '', max_price: '', sort: 'departs_on', desc: false });
const page = ref(1);
const cities = ref([]);
const trips = ref([]);
const meta = ref(null);
const problem = ref(''); // the 400 message from the package

// Turn the form into the package's URL format. URLSearchParams adds the & and = (and encodes spaces).
const query = computed(() => {
    const params = new URLSearchParams();
    for (const name of ['title', 'city', 'active', 'max_price']) {
        if (form[name] !== '') params.set(`filter[${name}]`, form[name]);
    }
    params.set('sort', (form.desc ? '-' : '') + form.sort);
    if (page.value > 1) params.set('page', page.value);
    return params.toString();
});
// Shown in the demo with readable [ ] (the browser sends them encoded as %5B %5D — Laravel reads both)
const readable = computed(() => decodeURIComponent(query.value));

async function load(url = `/api/qb/trips?${query.value}`) {
    try {
        const { data } = await axios.get(url);
        trips.value = data.data;
        meta.value = data.meta;
        problem.value = '';
    } catch (error) {
        if (error.response?.status !== 400) throw error;
        problem.value = error.response.data.message; // "Requested filter(s) `password` are not allowed…"
    }
}

watch(form, () => {
    page.value = 1;
    const timer = setTimeout(() => load(), 300);
    onWatcherCleanup(() => clearTimeout(timer));
}, { deep: true });

function goTo(n) {
    page.value = n;
    load();
}

onMounted(async () => {
    cities.value = (await axios.get('/api/trips', { params: { per_page: 5 } })).data.cities; // just for the menu
    load();
});
</script>

<template>
    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <BaseInput v-model="form.title" label="filter[title] (partial)" placeholder="dha, kat…" data-test="qb-title" autocomplete="off" />
            <label class="label">filter[city] (exact)
                <select v-model="form.city" class="input mt-1 w-full" data-test="qb-city">
                    <option value="">any</option>
                    <option v-for="city in cities" :key="city" :value="city">{{ city }}</option>
                </select>
            </label>
            <label class="label">filter[active] (exact)
                <select v-model="form.active" class="input mt-1 w-full" data-test="qb-active">
                    <option value="">any</option>
                    <option value="1">1 (active)</option>
                    <option value="0">0 (inactive)</option>
                </select>
            </label>
            <BaseInput v-model="form.max_price" type="number" min="0" step="1000" label="filter[max_price] (callback)" data-test="qb-max-price" />
            <label class="label">sort
                <select v-model="form.sort" class="input mt-1 w-full" data-test="qb-sort">
                    <option value="departs_on">departs_on</option>
                    <option value="price">price</option>
                    <option value="title">title</option>
                    <option value="nights">nights</option>
                </select>
            </label>
            <label class="flex items-end gap-2 pb-2 text-sm">
                <input v-model="form.desc" type="checkbox" class="size-4 accent-brand-700" data-test="qb-desc" /> high → low (adds "-")
            </label>
        </div>

        <p class="panel text-sm break-all">GET <span class="font-mono" data-test="qb-url">/api/qb/trips?{{ readable }}</span></p>

        <div class="flex flex-wrap gap-2">
            <!-- Not in allowedFilters / allowedSorts → the package refuses with 400 instead of running unknown SQL -->
            <BaseButton variant="secondary" size="sm" data-test="qb-bad-filter" @click="load('/api/qb/trips?filter[password]=x')">Try filter[password]</BaseButton>
            <BaseButton variant="secondary" size="sm" data-test="qb-bad-sort" @click="load('/api/qb/trips?sort=-created_at')">Try sort=-created_at</BaseButton>
        </div>
        <BaseAlert v-if="problem" tone="danger" title="400 from spatie/laravel-query-builder" data-test="qb-error">{{ problem }}</BaseAlert>

        <template v-if="meta">
            <TripList :trips="trips" />
            <PageButtons :meta="meta" @go="goTo" />
        </template>
    </div>
</template>
