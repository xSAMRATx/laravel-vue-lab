<!--
  Level 56 — Laravel pagination: page buttons and "load more"
  Laravel's paginate(8) answers { data: [8 trips], meta: { current_page, last_page, total… }, links: { next… } }.
  Flow: click a page → GET /api/trips?page=3&per_page=8 → TripController@index → paginate() → JSON → the list shows page 3.
  Two common screens from the SAME endpoint: page buttons (replace the rows) and "Load more" (add the rows to the end).
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import TripList from '../components/lists/TripList.vue';
import PageButtons from '../components/lists/PageButtons.vue';
import EmptyTripsHint from '../components/lists/EmptyTripsHint.vue';

const mode = ref('pages'); // 'pages' | 'more'
const trips = ref([]);
const meta = ref(null);
const loading = ref(false);

// One function for both screens. append = true → keep the old rows ("load more").
async function load(page = 1, append = false) {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/trips', { params: { page, per_page: 8 } });
        trips.value = append ? [...trips.value, ...data.data] : data.data;
        meta.value = data.meta; // current_page, last_page, from, to, total, per_page
    } finally {
        loading.value = false;
    }
}

function switchMode(next) {
    mode.value = next;
    load(1); // start again from page 1
}

onMounted(() => load());
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Pagination style">
            <button type="button" class="btn btn-sm" :class="mode === 'pages' ? 'btn-primary' : 'btn-secondary'" :aria-pressed="mode === 'pages'" data-test="mode-pages" @click="switchMode('pages')">Page buttons</button>
            <button type="button" class="btn btn-sm" :class="mode === 'more' ? 'btn-primary' : 'btn-secondary'" :aria-pressed="mode === 'more'" data-test="mode-more" @click="switchMode('more')">Load more</button>
        </div>

        <EmptyTripsHint v-if="meta && meta.total === 0" />

        <template v-if="meta">
            <TripList :trips="trips" :loading="loading && mode === 'pages'" />

            <PageButtons v-if="mode === 'pages'" :meta="meta" @go="(page) => load(page)" />

            <div v-else class="flex flex-wrap items-center gap-3">
                <!-- Hide the button on the last page: meta tells us when there's nothing more -->
                <button v-if="meta.current_page < meta.last_page" type="button" class="btn btn-primary" :disabled="loading" data-test="load-more" @click="load(meta.current_page + 1, true)">
                    {{ loading ? 'Loading…' : 'Load more' }}
                </button>
                <span class="text-sm text-muted" data-test="loaded-count">{{ trips.length }} of {{ meta.total }} loaded</span>
            </div>

            <!-- What Laravel sent next to "data" -->
            <dl class="grid grid-cols-2 gap-x-4 gap-y-1 panel text-sm sm:grid-cols-4" data-test="meta">
                <div><dt class="text-muted">current_page</dt><dd class="font-mono">{{ meta.current_page }}</dd></div>
                <div><dt class="text-muted">last_page</dt><dd class="font-mono">{{ meta.last_page }}</dd></div>
                <div><dt class="text-muted">per_page</dt><dd class="font-mono">{{ meta.per_page }}</dd></div>
                <div><dt class="text-muted">total</dt><dd class="font-mono">{{ meta.total }}</dd></div>
            </dl>
        </template>
        <p v-else class="text-muted">Loading…</p>
    </div>
</template>
