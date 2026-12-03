<!--
  Level 7 — watch(): do something WHEN a value changes
  computed = "give me a value". watch = "run some code (a request, a log, saving) after a change".
-->
<script setup>
import { ref, watch } from 'vue';

const search = ref('');
const log = ref([]);
let timer = null;

// Runs every time `search` changes. We wait 500 ms after the last key ("debounce"),
// so a real app would send one request instead of one per letter.
watch(search, (newValue, oldValue) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        log.value.unshift(`Would search for "${newValue}" (was "${oldValue}")`);
    }, 500);
});
</script>

<template>
    <input v-model="search" data-test="search" placeholder="Type a city slowly…" class="input w-full" />

    <ul class="mt-3 space-y-1 text-sm text-muted" data-test="log">
        <li v-for="(line, i) in log" :key="log.length - i">{{ line }}</li>
    </ul>
    <p v-if="log.length === 0" class="mt-3 text-sm text-faint">Nothing yet — stop typing for half a second.</p>
</template>
