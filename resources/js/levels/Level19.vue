<!--
  Level 19 — Package: vee-validate + Zod (form validation in the browser)
  Solves: checking a form BEFORE it is sent, with one schema for all rules and errors per field.
  Install: npm install vee-validate zod
  Laravel still validates too (StoreDealRequest) — never trust the browser alone. Browser rules = fast feedback,
  server rules = real protection. This demo shows both: Zod first, then Laravel's 422 if it still disagrees.
-->
<script setup>
import { ref } from 'vue';
import { useForm } from 'vee-validate';
import { z } from 'zod';
import axios from 'axios';
import { zodSchema } from '../lib/zodSchema';

// One schema = every rule of the form. Same limits as StoreDealRequest on the Laravel side.
const schema = z.object({
    title: z.string().trim().min(3, 'Title needs at least 3 letters.').max(120),
    price: z.number({ error: 'Price must be a number.' }).int().min(1, 'Price must be at least 1 Taka.'),
});

// useForm gives us the fields, their errors and a submit handler. zodSchema() lets it understand Zod (see lib/zodSchema.js).
const { defineField, errors, handleSubmit, setErrors, resetForm, isSubmitting } = useForm({
    validationSchema: zodSchema(schema),
    initialValues: { title: '', price: 10000 },
});

const [title, titleAttrs] = defineField('title');
const [price, priceAttrs] = defineField('price');
const saved = ref('');

// handleSubmit only calls our function when the Zod rules pass
const onSubmit = handleSubmit(async (values) => {
    saved.value = '';
    try {
        const { data } = await axios.post('/api/deals', values);
        saved.value = `Saved deal #${data.id}`;
        resetForm();
    } catch (e) {
        // Laravel disagreed → show its messages in the same places (errors.title, errors.price)
        if (e.response?.status === 422) setErrors(Object.fromEntries(Object.entries(e.response.data.errors).map(([k, v]) => [k, v[0]])));
    }
});
</script>

<template>
    <form class="space-y-3" novalidate @submit="onSubmit">
        <label class="block text-sm">Title
            <input v-model="title" v-bind="titleAttrs" data-test="vv-title" class="mt-1 block w-full rounded border px-2 py-1" :class="errors.title ? 'border-red-500' : ''" />
            <span v-if="errors.title" class="text-red-600" data-test="vv-error-title">{{ errors.title }}</span>
        </label>
        <label class="block text-sm">Price (BDT)
            <input v-model.number="price" v-bind="priceAttrs" type="number" class="mt-1 block w-40 rounded border px-2 py-1" :class="errors.price ? 'border-red-500' : ''" />
            <span v-if="errors.price" class="block text-red-600">{{ errors.price }}</span>
        </label>
        <button class="rounded bg-emerald-600 px-3 py-1.5 text-white disabled:opacity-50" :disabled="isSubmitting">Save</button>
        <span v-if="saved" class="ml-3 text-emerald-700" data-test="vv-saved">{{ saved }}</span>
    </form>
    <p class="mt-3 text-sm text-slate-500">Type one letter in Title and click Save: the error appears instantly, without any request to Laravel.</p>
</template>
