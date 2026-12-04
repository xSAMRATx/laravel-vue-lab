<!--
  Level 57 — Search with a debounce
  Without a debounce, typing "bangkok" sends 7 requests. With one, Vue waits until you stop typing for 400 ms, then sends 1.
  Flow: type → watch(search) starts a 400 ms timer → you type again? onWatcherCleanup cancels the old timer (and the old request)
        → timer ends → GET /api/trips?search=bang → TripController: WHERE (title LIKE '%bang%' OR city … OR airline …) → list.
-->
<script setup>
import { onMounted, onWatcherCleanup, ref, watch } from 'vue';
import axios from 'axios';
import BaseInput from '../components/base/BaseInput.vue';
import TripList from '../components/lists/TripList.vue';

const search = ref('');
const trips = ref([]);
const meta = ref(null);
const waiting = ref(false); // true while the timer runs
const sent = ref(0);        // how many requests really went to Laravel

async function load(signal) {
    sent.value++;
    try {
        const { data } = await axios.get('/api/trips', { params: { search: search.value || undefined, per_page: 8 }, signal });
        trips.value = data.data;
        meta.value = data.meta;
    } catch (error) {
        if (!axios.isCancel(error)) throw error; // a cancelled old request is not an error
    }
}

watch(search, () => {
    waiting.value = true;
    const controller = new AbortController(); // lets us cancel this request later
    const timer = setTimeout(() => {
        waiting.value = false;
        load(controller.signal);
    }, 400);

    // Vue 3.5: onWatcherCleanup runs when search changes AGAIN (or the component closes).
    // Old way: watch(search, (value, old, onCleanup) => …) with a third argument.
    onWatcherCleanup(() => {
        clearTimeout(timer);  // the timer of the previous keystroke never fires…
        controller.abort();   // …and a slow old answer can't overwrite the newer results
    });
});

onMounted(() => load());
</script>

<template>
    <div class="space-y-4">
        <BaseInput v-model="search" type="search" label="Search title, city or airline" placeholder="try bang, emirates, dubai…" data-test="search" autocomplete="off" />

        <p class="flex flex-wrap gap-x-4 text-sm text-muted">
            <span>Requests sent: <strong class="text-ink" data-test="sent">{{ sent }}</strong></span>
            <span data-test="debounce-state">{{ waiting ? 'waiting for you to stop typing…' : 'idle' }}</span>
        </p>

        <template v-if="meta">
            <TripList :trips="trips" :loading="waiting" />
            <p class="text-sm text-muted" data-test="search-total">{{ meta.total }} trips found</p>
        </template>
    </div>
</template>
