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
    <form class="mb-4 flex flex-wrap items-start gap-2 rounded bg-slate-50 p-3" data-test="manager-form" @submit.prevent="submit">
        <div>
            <input v-model="form.title" placeholder="Title" class="rounded border px-2 py-1" />
            <p v-if="errors.title" class="text-sm text-red-600">{{ errors.title[0] }}</p>
        </div>
        <div>
            <input v-model.number="form.price" type="number" class="w-28 rounded border px-2 py-1" />
            <p v-if="errors.price" class="text-sm text-red-600">{{ errors.price[0] }}</p>
        </div>
        <label class="flex items-center gap-1 py-1 text-sm"><input v-model="form.active" type="checkbox" /> active</label>
        <button class="rounded bg-emerald-600 px-3 py-1 text-white">{{ form.id ? 'Update' : 'Add' }}</button>
        <button v-if="form.id" type="button" class="py-1 text-sm text-slate-500" @click="resetForm">Cancel</button>
    </form>

    <p v-if="loading" class="text-slate-500">Loading…</p>
    <ul class="divide-y" data-test="manager-list">
        <li v-for="deal in deals" :key="deal.id" class="flex items-center gap-3 py-2">
            <span class="flex-1" :class="deal.active ? '' : 'text-slate-400'">{{ deal.title }}</span>
            <span class="text-sm text-slate-500">{{ deal.price_label }}</span>
            <button type="button" class="text-sm text-emerald-700" @click="startEdit(deal)">Edit</button>
            <button type="button" class="text-sm text-red-600" @click="remove(deal.id)">Delete</button>
        </li>
    </ul>
</template>
