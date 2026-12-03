<!--
  Level 3 — v-if, v-else and v-show: show or hide things
  v-if adds/removes the element from the page. v-show only hides it with CSS (display: none).
-->
<script setup>
import { ref } from 'vue';

const open = ref(false);
const seats = ref(3);
</script>

<template>
    <button type="button" class="rounded bg-emerald-600 px-3 py-1 text-white" @click="open = !open">
        {{ open ? 'Hide' : 'Show' }} details
    </button>

    <!-- v-if: not in the page at all while open is false -->
    <p v-if="open" class="mt-3 rounded bg-slate-100 p-3" data-test="details">Dhaka → Bangkok, 2 bags included.</p>
    <p v-else class="mt-3 text-slate-500">Details are hidden.</p>

    <div class="mt-4 flex items-center gap-2">
        <span>Seats left:</span>
        <input v-model.number="seats" type="number" min="0" class="w-20 rounded border px-2 py-1" />
    </div>

    <!-- v-if / v-else-if / v-else chain, like if/elseif/else in PHP -->
    <p v-if="seats === 0" class="mt-2 font-semibold text-red-600">Sold out</p>
    <p v-else-if="seats < 5" class="mt-2 font-semibold text-amber-600">Hurry, only {{ seats }} left!</p>
    <p v-else class="mt-2 text-emerald-700">Plenty of seats</p>

    <!-- v-show: always in the page, just hidden. Good for things you toggle very often. -->
    <p v-show="open" class="mt-2 text-sm text-slate-500">(I am a v-show element — check DevTools: I stay in the HTML.)</p>
</template>
