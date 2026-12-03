<!--
  Level 28 — Your first Pinia store: share data between components
  Without a store, A would need to emit to the parent, and the parent pass a prop to B. With a store, both just use it.
  Flow: CounterButtons → useCounterStore().add() → state changes → CounterDisplay updates.
-->
<script setup>
import CounterButtons from '../components/demo/CounterButtons.vue';
import CounterDisplay from '../components/demo/CounterDisplay.vue';
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-2">
        <CounterButtons />
        <CounterDisplay />
    </div>
    <p class="mt-3 text-sm text-slate-500">
        Leave this page and come back: the number is still there, because the store lives as long as the app (until a full reload).
    </p>
</template>
