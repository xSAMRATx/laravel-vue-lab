<!--
  components/demo/CounterDisplay.vue — shows the shared counter (level 28). A different component, same store.
-->
<script setup>
import { useCounterStore } from '../../stores/counter';

const counter = useCounterStore();
</script>

<template>
    <div class="rounded border p-3">
        <p class="mb-2 text-xs uppercase text-slate-500">Component B (display)</p>
        <p class="text-3xl font-bold" data-test="store-count">{{ counter.count }}</p>
    </div>
</template>
