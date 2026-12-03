<!--
  Level 18 — Put it together: a mini deal manager with a composable
  All the API code lives in composables/useDeals.js. This component only handles the screen.
  Flow: buttons → useDeals() functions → /api/deals (GET, POST, PUT, DELETE) → list updates.
-->
<script setup>
import { onMounted, reactive } from 'vue';
import { useDeals } from '../composables/useDeals';

const { deals, loading, errors, load, save, remove } = useDeals();
const form = reactive({ id: null, title: '', price: 15000, active: true });

onMounted(load);

function startEdit(deal) {
    Object.assign(form, deal);
}

function resetForm() {
    Object.assign(form, { id: null, title: '', price: 15000, active: true });
}

async function submit() {
    if (await save({ ...form })) resetForm(); // only clear the form when Laravel accepted it
}
</script>

<template>
    <form class="mb-4 flex flex-wrap items-start gap-2 panel" data-test="manager-form" @submit.prevent="submit">
        <div>
            <input v-model="form.title" placeholder="Title" class="input" />
            <p v-if="errors.title" class="text-sm text-danger">{{ errors.title[0] }}</p>
        </div>
        <div>
            <input v-model.number="form.price" type="number" class="input w-28" />
            <p v-if="errors.price" class="text-sm text-danger">{{ errors.price[0] }}</p>
        </div>
        <label class="flex items-center gap-1 py-1 text-sm"><input v-model="form.active" type="checkbox" /> active</label>
        <button class="btn btn-primary">{{ form.id ? 'Update' : 'Add' }}</button>
        <button v-if="form.id" type="button" class="py-1 text-sm text-muted" @click="resetForm">Cancel</button>
    </form>

    <p v-if="loading" class="text-muted">Loading…</p>
    <ul class="divide-y divide-line" data-test="manager-list">
        <li v-for="deal in deals" :key="deal.id" class="flex items-center gap-3 py-2">
            <span class="flex-1" :class="deal.active ? '' : 'text-faint'">{{ deal.title }}</span>
            <span class="text-sm text-muted">{{ deal.price_label }}</span>
            <button type="button" class="text-sm text-accent" @click="startEdit(deal)">Edit</button>
            <button type="button" class="text-sm text-danger" @click="remove(deal.id)">Delete</button>
        </li>
    </ul>
</template>
