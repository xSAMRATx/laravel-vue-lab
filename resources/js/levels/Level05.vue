<!--
  Level 5 — v-model: forms
  v-model connects an input and a ref both ways: typing changes the ref, changing the ref changes the input.
-->
<script setup>
import { ref } from 'vue';

const name = ref('');
const travellers = ref(1);
const cabin = ref('economy');
const extraBag = ref(false);
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="space-y-3">
            <label class="block">
                <span class="text-sm text-slate-600">Name</span>
                <input v-model="name" data-test="name" class="mt-1 block w-full rounded border px-2 py-1" />
            </label>
            <label class="block">
                <span class="text-sm text-slate-600">Travellers</span>
                <!-- .number turns the text "2" into the number 2 -->
                <input v-model.number="travellers" type="number" min="1" class="mt-1 block w-full rounded border px-2 py-1" />
            </label>
            <label class="block">
                <span class="text-sm text-slate-600">Cabin</span>
                <select v-model="cabin" class="mt-1 block w-full rounded border px-2 py-1">
                    <option value="economy">Economy</option>
                    <option value="business">Business</option>
                </select>
            </label>
            <label class="flex items-center gap-2">
                <input v-model="extraBag" type="checkbox" />
                <span>Extra bag</span>
            </label>
        </div>

        <!-- The same refs, shown live -->
        <div class="rounded bg-slate-100 p-3 text-sm" data-test="preview">
            <p class="font-semibold">Live preview</p>
            <p>Name: {{ name || '—' }}</p>
            <p>Travellers: {{ travellers }}</p>
            <p>Cabin: {{ cabin }}</p>
            <p>Extra bag: {{ extraBag ? 'yes' : 'no' }}</p>
        </div>
    </div>
</template>
