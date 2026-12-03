<!--
  Level 29 — Getters and actions
  getters = computed values of the store (double, isBig). actions = functions with logic (add, reset).
  It's the same counter store as level 28, so the number you made there is here too.
-->
<script setup>
import { storeToRefs } from 'pinia';
import { useCounterStore } from '../stores/counter';

const counter = useCounterStore();

// storeToRefs keeps state and getters reactive when you pull them out of the store.
// (Actions are plain functions, so take those from the store directly.)
const { count, double, isBig, history } = storeToRefs(counter);
const { add, reset } = counter;
</script>

<template>
    <p>count: <strong data-test="g-count">{{ count }}</strong> · double (getter): <strong data-test="g-double">{{ double }}</strong></p>
    <p v-if="isBig" class="text-amber-700">isBig getter says: 10 or more!</p>

    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" class="rounded bg-emerald-600 px-3 py-1 text-white" data-test="add-5" @click="add(5)">add(5)</button>
        <button type="button" class="rounded bg-slate-200 px-3 py-1" @click="add(-1)">add(-1)</button>
        <button type="button" class="rounded bg-slate-200 px-3 py-1" @click="reset">reset()</button>
    </div>

    <ul class="mt-3 text-sm text-slate-500">
        <li v-for="(line, i) in history.slice(0, 5)" :key="i">{{ line }}</li>
    </ul>
</template>
