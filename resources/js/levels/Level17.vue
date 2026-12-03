<!--
  Level 17 — API Resources: Laravel decides the JSON shape
  Flow: DealController returns new DealResource($deal) → DealResource::toArray() picks the fields → JSON.
  The database has no "price_label" column — the Resource adds it.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const json = ref(null);

// Where every JSON field comes from
const fields = [
    { key: 'id', from: 'deals.id column' },
    { key: 'title', from: 'deals.title column' },
    { key: 'price', from: 'deals.price column (cast to integer in the model)' },
    { key: 'price_label', from: "made in DealResource: 'BDT '.number_format(price)" },
    { key: 'active', from: 'deals.active column (0/1 in SQLite, cast to true/false)' },
    { key: 'created_at', from: 'deals.created_at, formatted as ISO 8601' },
];

onMounted(async () => {
    const list = (await axios.get('/api/deals')).data;
    if (list.length) json.value = (await axios.get(`/api/deals/${list[0].id}`)).data;
});
</script>

<template>
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <p class="mb-1 text-sm font-medium">What Vue receives</p>
            <pre class="whitespace-pre-wrap break-words rounded bg-code p-3 text-xs text-slate-100" data-test="json">{{ json }}</pre>
        </div>
        <table class="text-sm">
            <tbody>
                <tr v-for="field in fields" :key="field.key" class="border-b align-top">
                    <td class="py-1 pr-3 font-mono" :class="field.key === 'price_label' ? 'text-accent' : ''">{{ field.key }}</td>
                    <td class="py-1 text-muted">{{ field.from }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
