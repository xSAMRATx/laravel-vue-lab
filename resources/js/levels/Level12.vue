<!--
  Level 12 — GET one item, and handle 404
  Flow: axios.get('/api/deals/3') → DealController@show(Deal $deal) — Laravel finds row 3 itself ("route model binding").
  No row 3? Laravel answers 404 before your controller code even runs.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';

const id = ref(1);
const deal = ref(null);
const message = ref('');

async function find() {
    deal.value = null;
    message.value = '';
    try {
        const { data } = await axios.get(`/api/deals/${id.value}`);
        deal.value = data;
    } catch (e) {
        // e.response is Laravel's answer; e.response.status is the HTTP status code
        message.value = e.response?.status === 404 ? `There is no deal #${id.value} (404 Not Found).` : 'Something went wrong.';
    }
}
</script>

<template>
    <div class="flex items-center gap-2">
        <span>Deal #</span>
        <input v-model.number="id" data-test="deal-id" type="number" min="1" class="w-24 rounded border px-2 py-1" @keyup.enter="find" />
        <button type="button" class="rounded bg-emerald-600 px-3 py-1 text-white" @click="find">Find</button>
    </div>

    <div v-if="deal" class="mt-3 rounded bg-slate-100 p-3" data-test="deal">
        <p class="font-medium">{{ deal.title }}</p>
        <p class="text-sm text-slate-600">{{ deal.price_label }} · {{ deal.active ? 'active' : 'hidden' }}</p>
    </div>
    <p v-if="message" class="mt-3 text-red-600" data-test="message">{{ message }}</p>
</template>
