<!--
  Level 2 — ref() and @click: values that change
  ref() makes a "reactive" value: when it changes, Vue updates the screen by itself.
-->
<script setup>
import { ref } from 'vue';

const count = ref(0); // a box holding 0. In JS you use count.value, in the template just count

function add() {
    count.value++; // changing .value → Vue re-renders everything that uses count
}
</script>

<template>
    <p class="text-3xl font-bold" data-test="count">{{ count }}</p>

    <div class="mt-3 flex gap-2">
        <!-- @click is short for v-on:click -->
        <button type="button" class="rounded bg-emerald-600 px-3 py-1 text-white" @click="add">+ 1</button>
        <!-- small code can go right in the template -->
        <button type="button" class="rounded bg-slate-200 px-3 py-1" @click="count--">− 1</button>
        <button type="button" class="rounded bg-slate-200 px-3 py-1" @click="count = 0">Reset</button>
    </div>
</template>
