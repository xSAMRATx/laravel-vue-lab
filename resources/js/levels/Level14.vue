<!--
  Level 14 — show Laravel's 422 validation errors under each field
  Flow: POST bad data → StoreDealRequest fails → Laravel answers 422 with
        { message: "...", errors: { title: ["Please give the deal a title."], price: [...] } } → we show errors.title[0]
-->
<script setup>
import { reactive, ref } from 'vue';
import axios from 'axios';

const form = reactive({ title: '', price: 0 });
const errors = ref({}); // { title: [...], price: [...] } from Laravel
const saved = ref('');

async function save() {
    errors.value = {};
    saved.value = '';
    try {
        const { data } = await axios.post('/api/deals', form);
        saved.value = `Saved deal #${data.id}`;
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors; // the exact messages from StoreDealRequest
        } else {
            throw e; // not a validation problem → let it show in the console
        }
    }
}
</script>

<template>
    <p class="mb-3 text-sm text-slate-500">Press Save with the form as it is — Laravel will refuse it.</p>
    <form class="space-y-3" @submit.prevent="save">
        <label class="block text-sm">Title
            <!-- red border only when there is an error for this field -->
            <input v-model="form.title" class="mt-1 block w-full rounded border px-2 py-1" :class="errors.title ? 'border-red-500' : ''" />
            <span v-if="errors.title" class="text-red-600" data-test="error-title">{{ errors.title[0] }}</span>
        </label>
        <label class="block text-sm">Price (BDT)
            <input v-model.number="form.price" type="number" class="mt-1 block w-40 rounded border px-2 py-1" :class="errors.price ? 'border-red-500' : ''" />
            <span v-if="errors.price" class="block text-red-600" data-test="error-price">{{ errors.price[0] }}</span>
        </label>
        <button class="rounded bg-emerald-600 px-3 py-1.5 text-white">Save</button>
        <span v-if="saved" class="ml-3 text-emerald-700">{{ saved }}</span>
    </form>
</template>
