<!--
  Level 79 - Events and listeners
  Flow: create a deal -> controller fires DealCreated::dispatch($deal) and stops
        caring -> LogDealCreated (found automatically in app/Listeners) logs it,
        writes an activity row and notifies the admin. Add a second listener
        tomorrow and this controller never changes. That decoupling is the point.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import BaseInput from '../components/base/BaseInput.vue';

const form = ref({ title: 'Dhaka -> Sylhet event deal', price: 4500 });
const result = ref(null);
const handled = ref([]);
const error = ref('');

async function loadHandled() {
    const { data } = await axios.get('/api/event-lab/handled');
    handled.value = data.handled;
}

async function create() {
    error.value = '';
    try {
        const { data } = await axios.post('/api/event-lab/deal', { ...form.value, price: Number(form.value.price) });
        result.value = data;
        await loadHandled();
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Could not create the deal.';
    }
}

async function remove() {
    await axios.delete(`/api/deals/${result.value.deal.id}`); // clean up the demo deal
    result.value = null;
    await loadHandled();
}

onMounted(loadHandled);
</script>

<template>
    <div class="space-y-4">
        <form class="card space-y-3 p-4" @submit.prevent="create">
            <div class="grid gap-3 sm:grid-cols-2">
                <BaseInput v-model="form.title" label="Deal title" data-test="event-title" />
                <BaseInput v-model="form.price" type="number" min="1" label="Price (BDT)" data-test="event-price" />
            </div>
            <button type="submit" class="btn btn-primary" data-test="event-create">Create deal + fire DealCreated</button>
            <p v-if="error" class="text-sm text-red-600 dark:text-red-400">{{ error }}</p>
        </form>

        <BaseAlert v-if="result" tone="success" title="Event dispatched - the listener did the rest">
            <div data-test="event-result">
                <p>Created "{{ result.deal.title }}" ({{ result.deal.price }} BDT). The controller only fired the event; LogDealCreated:</p>
                <ul class="mt-1 list-disc pl-5">
                    <li v-for="effect in result.listener_effects" :key="effect">{{ effect }}</li>
                </ul>
                <button type="button" class="btn btn-secondary btn-sm mt-2" data-test="event-delete" @click="remove">Delete this demo deal</button>
            </div>
        </BaseAlert>

        <div class="space-y-2">
            <h2 class="font-semibold">Listener activity (newest first)</h2>
            <ul class="space-y-2" data-test="event-handled-list">
                <li v-for="row in handled" :key="row.id" class="panel text-sm" data-test="event-handled">
                    DealCreated handled for "{{ row.deal_title ?? '(deleted deal)' }}"
                    <span class="text-muted">by {{ row.listener }}</span>
                </li>
                <li v-if="!handled.length" class="text-sm text-muted">Nothing handled yet - create a deal above.</li>
            </ul>
        </div>
    </div>
</template>
