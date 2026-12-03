<!--
  Level 15 — PUT: edit a deal
  Flow: click Edit → copy the deal into a form → axios.put('/api/deals/5', form) → UpdateDealRequest → DealController@update → updated JSON
-->
<script setup>
import { onMounted, reactive, ref } from 'vue';
import axios from 'axios';

const deals = ref([]);
const editingId = ref(null);
const form = reactive({ title: '', price: 0, active: true });
const errors = ref({});

onMounted(async () => {
    deals.value = (await axios.get('/api/deals')).data;
});

function edit(deal) {
    editingId.value = deal.id;
    Object.assign(form, { title: deal.title, price: deal.price, active: deal.active }); // a COPY, so Cancel loses nothing
    errors.value = {};
}

async function update() {
    try {
        const { data } = await axios.put(`/api/deals/${editingId.value}`, form);
        // Replace the old row in our list with Laravel's updated version
        deals.value = deals.value.map((deal) => (deal.id === data.id ? data : deal));
        editingId.value = null;
    } catch (e) {
        if (e.response?.status === 422) errors.value = e.response.data.errors;
    }
}
</script>

<template>
    <ul class="divide-y">
        <li v-for="deal in deals" :key="deal.id" class="py-2">
            <form v-if="editingId === deal.id" class="flex flex-wrap items-center gap-2" data-test="edit-form" @submit.prevent="update">
                <input v-model="form.title" class="rounded border px-2 py-1" />
                <input v-model.number="form.price" type="number" class="w-28 rounded border px-2 py-1" />
                <label class="flex items-center gap-1 text-sm"><input v-model="form.active" type="checkbox" /> active</label>
                <button class="rounded bg-emerald-600 px-3 py-1 text-sm text-white">Save</button>
                <button type="button" class="text-sm text-slate-500" @click="editingId = null">Cancel</button>
                <span v-if="errors.title" class="w-full text-sm text-red-600">{{ errors.title[0] }}</span>
            </form>
            <div v-else class="flex items-center justify-between gap-2">
                <span :class="deal.active ? '' : 'text-slate-400 line-through'">{{ deal.title }} · {{ deal.price_label }}</span>
                <button type="button" class="text-sm text-emerald-700 hover:underline" @click="edit(deal)">Edit</button>
            </div>
        </li>
    </ul>
</template>
