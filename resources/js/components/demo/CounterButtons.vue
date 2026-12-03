<!--
  components/demo/CounterButtons.vue — changes the shared counter store (level 28).
  It has NO props: it talks to the store directly.
-->
<script setup>
import { useCounterStore } from '../../stores/counter';

const counter = useCounterStore();
</script>

<template>
    <div class="rounded-xl border border-line p-3">
        <p class="mb-2 text-xs uppercase text-muted">Component A (buttons)</p>
        <button type="button" class="btn btn-primary" data-test="store-add" @click="counter.add()">+ 1</button>
        <!-- you may also change state directly; actions are better when there is logic -->
        <button type="button" class="btn btn-secondary ml-2" @click="counter.count--">− 1</button>
    </div>
</template>
