<!--
  components/demo/CounterButtons.vue — changes the shared counter store (level 28).
  It has NO props: it talks to the store directly.
-->
<script setup>
import { useCounterStore } from '../../stores/counter';

const counter = useCounterStore();
</script>

<template>
    <div class="rounded border p-3">
        <p class="mb-2 text-xs uppercase text-slate-500">Component A (buttons)</p>
        <button type="button" class="rounded bg-emerald-600 px-3 py-1 text-white" data-test="store-add" @click="counter.add()">+ 1</button>
        <!-- you may also change state directly; actions are better when there is logic -->
        <button type="button" class="ml-2 rounded bg-slate-200 px-3 py-1" @click="counter.count--">− 1</button>
    </div>
</template>
