<!--
  Level 59 — Keep list state in the URL
  Same list as levels 57–58, but search, filters, sort and page are read from AND written to the URL (?search=…&page=2).
  Flow: type or click → useUrlState() → router.replace / router.push → URL changes → watch(route.query) → GET /api/trips?… → list.
  Try it: filter, go to page 2, press F5 (same list), press Back (page 1 again), or copy the URL into a new tab.
-->
<script setup>
import { onWatcherCleanup, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import axios from 'axios';
import { useUrlState } from '../composables/useUrlState';
import BaseInput from '../components/base/BaseInput.vue';
import BaseAlert from '../components/base/BaseAlert.vue';
import TripList from '../components/lists/TripList.vue';
import PageButtons from '../components/lists/PageButtons.vue';

const route = useRoute();
const { search, active, sort, direction, page } = useUrlState({ search: '', active: '', sort: 'departs_on', direction: 'asc', page: 1 });

// The text box needs its own ref: writing the URL on every keystroke would be too much.
const typed = ref(search.value);
watch(typed, (value) => {
    const timer = setTimeout(() => (search.value = value), 400); // debounce (level 57), then into the URL
    onWatcherCleanup(() => clearTimeout(timer));
});
watch(search, (value) => (typed.value = value)); // Back button changed the URL → update the text box too

// A page click → push a new URL (Back goes to the previous page)
function goTo(n) {
    page.value = n;
}

function flipDirection() {
    direction.value = direction.value === 'asc' ? 'desc' : 'asc';
}

const trips = ref([]);
const meta = ref(null);
const error = ref('');

// The ONE place that loads data: whenever the URL's query changes. immediate = also on first open / reload.
watch(
    () => route.query,
    async () => {
        try {
            const { data } = await axios.get('/api/trips', {
                params: { search: search.value || undefined, active: active.value || undefined, sort: sort.value, direction: direction.value, page: page.value, per_page: 8 },
            });
            trips.value = data.data;
            meta.value = data.meta;
            error.value = '';
        } catch (e) {
            if (e.response?.status !== 422) throw e;
            error.value = Object.values(e.response.data.errors).flat().join(' '); // someone typed a bad value into the URL
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-3">
            <BaseInput v-model="typed" type="search" label="Search" placeholder="bang, dubai…" data-test="url-search" autocomplete="off" />
            <label class="label">Status
                <select v-model="active" class="input mt-1 w-full" data-test="url-active">
                    <option value="">All</option>
                    <option value="1">Active only</option>
                    <option value="0">Inactive only</option>
                </select>
            </label>
            <label class="label">Sort by
                <span class="mt-1 flex gap-2">
                    <select v-model="sort" class="input w-full" data-test="url-sort">
                        <option value="departs_on">Departure date</option>
                        <option value="price">Price</option>
                        <option value="title">Title</option>
                        <option value="nights">Nights</option>
                    </select>
                    <button type="button" class="btn btn-secondary shrink-0" data-test="url-direction" @click="flipDirection">
                        {{ direction === 'asc' ? '↑' : '↓' }}
                    </button>
                </span>
            </label>
        </div>

        <p class="panel text-sm break-all">URL now: <span class="font-mono" data-test="url-now">{{ route.fullPath }}</span></p>

        <BaseAlert v-if="error" tone="danger" title="This URL has a bad value" data-test="url-error">{{ error }}</BaseAlert>

        <template v-if="meta">
            <TripList :trips="trips" />
            <PageButtons :meta="meta" @go="goTo" />
        </template>
    </div>
</template>
