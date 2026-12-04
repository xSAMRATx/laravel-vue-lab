<!--
  Level 61 — Package: Laravel Scout (database driver), full-text style search
  Install: composer require laravel/scout   then   php artisan vendor:publish --provider="Laravel\Scout\ScoutServiceProvider"
  Flow: type → refDebounced (VueUse, level 9) waits 400 ms → GET /api/scout/trips?q=emir → ScoutTripController
        → Trip::search('emir') → the database driver searches the columns from Trip::toSearchableArray() → paginate() → JSON.
  No search server: SCOUT_DRIVER=database uses your normal SQLite/MySQL. Later, change the driver and keep this code.
-->
<script setup>
import { ref, watch } from 'vue';
import { refDebounced } from '@vueuse/core';
import axios from 'axios';
import BaseInput from '../components/base/BaseInput.vue';
import BaseBadge from '../components/base/BaseBadge.vue';
import TripList from '../components/lists/TripList.vue';
import PageButtons from '../components/lists/PageButtons.vue';

const q = ref('');
const slowQ = refDebounced(q, 400); // the same debounce as level 57, in one line
const onlyActive = ref(false);
const page = ref(1);

const trips = ref([]);
const meta = ref(null);
const driver = ref('');

async function load() {
    const { data } = await axios.get('/api/scout/trips', {
        params: { q: slowQ.value || undefined, only_active: onlyActive.value ? 1 : undefined, page: page.value },
    });
    trips.value = data.data;
    meta.value = data.meta;
    driver.value = data.driver;
}

// A new search or checkbox → back to page 1. immediate: true = also load once at the start.
watch([slowQ, onlyActive], () => {
    page.value = 1;
    load();
}, { immediate: true });

function goTo(n) {
    page.value = n;
    load();
}
</script>

<template>
    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
            <BaseInput v-model="q" type="search" label="Trip::search( … )" placeholder="emirates, kat, dubai…" data-test="scout-q" autocomplete="off" />
            <label class="flex items-center gap-2 pb-2 text-sm">
                <input v-model="onlyActive" type="checkbox" class="size-4 accent-brand-700" data-test="scout-active" /> -&gt;where('active', true)
            </label>
        </div>

        <p class="flex flex-wrap items-center gap-2 text-sm text-muted">
            Driver: <BaseBadge tone="brand" data-test="scout-driver">{{ driver || '…' }}</BaseBadge>
            <span v-if="meta" data-test="scout-total">{{ meta.total }} results</span>
        </p>

        <template v-if="meta">
            <TripList :trips="trips" />
            <PageButtons :meta="meta" @go="goTo" />
        </template>
    </div>
</template>
