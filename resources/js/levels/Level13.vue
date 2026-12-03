<!--
  Level 13 — POST: create a deal
  Flow: form → axios.post('/api/deals', form) → StoreDealRequest checks the data → DealController@store → Deal::create → 201 + JSON
-->
<script setup>
import { reactive, ref } from 'vue';
import axios from 'axios';

// reactive() = like ref() but for an object; no .value needed (form.title)
const form = reactive({ title: '', price: 10000 });
const created = ref(null);
const sending = ref(false);
const failed = ref('');

async function save() {
    sending.value = true;
    failed.value = '';
    try {
        const response = await axios.post('/api/deals', form); // axios sends the object as JSON
        created.value = { status: response.status, deal: response.data };
        form.title = '';
    } catch (e) {
        failed.value = 'Laravel said no (' + e.response?.status + '). Level 14 shows the reasons under each field.';
    } finally {
        sending.value = false;
    }
}
</script>

<template>
    <!-- @submit.prevent = stop the browser's normal page reload, run save() instead -->
    <form class="flex flex-wrap items-end gap-2" @submit.prevent="save">
        <label class="text-sm">Title
            <input v-model="form.title" data-test="title" placeholder="Dhaka → Singapore return" class="input mt-1 block" />
        </label>
        <label class="text-sm">Price (BDT)
            <input v-model.number="form.price" type="number" class="input mt-1 block w-32" />
        </label>
        <button class="btn btn-primary" :disabled="sending">
            {{ sending ? 'Saving…' : 'Create deal' }}
        </button>
    </form>

    <p v-if="failed" class="mt-3 text-danger">{{ failed }}</p>
    <div v-if="created" class="mt-3 rounded bg-brand-50 dark:bg-brand-500/10 p-3 text-sm" data-test="created">
        <p class="font-medium text-accent">Status {{ created.status }} Created — new deal #{{ created.deal.id }}</p>
        <pre class="mt-1 whitespace-pre-wrap break-words text-xs">{{ created.deal }}</pre>
    </div>
</template>
