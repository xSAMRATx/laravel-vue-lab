<!--
  Level 69 — Select a parent in a form
  Flow: GET /api/airlines fills the <select> → the form sends airline_id with the deal
        → StoreDealRequest checks exists:airlines,id → a real parent is saved, a made-up
        id gets a 422 under the select. "No airline" sends null (the column is nullable).
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import BaseBadge from '../components/base/BaseBadge.vue';
import BaseInput from '../components/base/BaseInput.vue';

const airlines = ref([]);
const deals = ref([]);
const editingId = ref(null); // null = creating, an id = editing that deal
const form = ref({ title: '', price: '', airline_id: null });
const errors = ref({});
const saved = ref('');

async function load() {
    const [airlineRes, dealRes] = await Promise.all([axios.get('/api/airlines'), axios.get('/api/deals')]);
    airlines.value = airlineRes.data;
    deals.value = dealRes.data;
}

function edit(deal) {
    editingId.value = deal.id;
    form.value = { title: deal.title, price: deal.price, airline_id: deal.airline_id };
    errors.value = {};
    saved.value = '';
}

function reset() {
    editingId.value = null;
    form.value = { title: '', price: '', airline_id: null };
    errors.value = {};
}

async function save() {
    errors.value = {};
    saved.value = '';
    try {
        const payload = { ...form.value, price: Number(form.value.price) };
        if (editingId.value) await axios.put(`/api/deals/${editingId.value}`, payload);
        else await axios.post('/api/deals', payload);
        saved.value = editingId.value ? 'Deal updated with its airline.' : 'Deal created with its airline.';
        reset();
        await load();
    } catch (e) {
        // 422: Laravel's errors per field, shown under each input (level 14 again).
        errors.value = e.response?.data?.errors ?? {};
    }
}

// Prove the exists rule: send an airline_id that is not in the table.
async function sendBadAirline() {
    errors.value = {};
    saved.value = '';
    try {
        await axios.post('/api/deals', { title: 'Dhaka → Nowhere', price: 1000, airline_id: 999999 });
    } catch (e) {
        errors.value = e.response?.data?.errors ?? {};
    }
}

async function remove(deal) {
    await axios.delete(`/api/deals/${deal.id}`);
    if (editingId.value === deal.id) reset();
    await load();
}

onMounted(load);
</script>

<template>
    <div class="space-y-4">
        <form class="card space-y-3 p-4" @submit.prevent="save">
            <div class="grid gap-3 sm:grid-cols-3">
                <BaseInput v-model="form.title" label="Title" placeholder="Dhaka → Sylhet" data-test="parent-title" :error="errors.title?.[0]" />
                <BaseInput v-model="form.price" type="number" min="1" label="Price (BDT)" data-test="parent-price" :error="errors.price?.[0]" />
                <div>
                    <label for="level69-airline" class="label">Airline (the parent)</label>
                    <select id="level69-airline" v-model="form.airline_id" class="input mt-1 w-full" data-test="parent-airline">
                        <option :value="null">No airline</option>
                        <option v-for="airline in airlines" :key="airline.id" :value="airline.id">{{ airline.name }}</option>
                    </select>
                    <p v-if="errors.airline_id" class="mt-1 text-xs text-danger" data-test="parent-airline-error">{{ errors.airline_id[0] }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary" data-test="parent-save">{{ editingId ? 'Update deal' : 'Create deal' }}</button>
                <button v-if="editingId" type="button" class="btn btn-ghost" data-test="parent-cancel" @click="reset">Cancel edit</button>
                <button type="button" class="btn btn-secondary" data-test="parent-bad" @click="sendBadAirline">Send airline_id 999999</button>
            </div>
            <p v-if="saved" class="text-sm text-muted" data-test="parent-saved">{{ saved }}</p>
        </form>

        <ul class="space-y-2">
            <li v-for="deal in deals" :key="deal.id" class="panel flex flex-wrap items-center gap-2" data-test="parent-deal">
                <span>{{ deal.title }}</span>
                <span class="text-sm text-muted">{{ deal.price_label }}</span>
                <BaseBadge v-if="deal.airline" tone="sky" data-test="parent-deal-airline">{{ deal.airline.name }}</BaseBadge>
                <BaseBadge v-else tone="slate">no airline</BaseBadge>
                <span class="ml-auto flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-test="parent-edit" @click="edit(deal)">Edit</button>
                    <button type="button" class="btn btn-ghost btn-sm" data-test="parent-delete" @click="remove(deal)">Delete</button>
                </span>
            </li>
        </ul>
    </div>
</template>
