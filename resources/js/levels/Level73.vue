<!--
  Level 73 — Package: spatie/laravel-activitylog — who changed what
  Install: composer require spatie/laravel-activitylog
           php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-config" --tag="activitylog-migrations"
           php artisan migrate
  Flow: the LogsActivity trait on Deal writes an activity_log row on every create/update/delete
        (old + new values) → GET /api/activities → this timeline. The causer is the logged-in
        user; as a guest it is null and shows as "Guest". Try editing a deal below, then look
        at the top of the feed. Creating/deleting in levels 13/16 and tag syncs in level 70 log too.
-->
<script setup>
import { onMounted, ref, watch } from 'vue';
import axios from 'axios';
import BaseBadge from '../components/base/BaseBadge.vue';
import BaseInput from '../components/base/BaseInput.vue';

const deals = ref([]);
const dealId = ref(null);
const form = ref({ title: '', price: '' });
const activities = ref([]);
const saved = ref('');

async function loadDeals(keepId = null) {
    const { data } = await axios.get('/api/deals');
    deals.value = data;
    dealId.value = keepId ?? data[0]?.id ?? null; // after a save, stay on the edited deal
}

async function loadActivities() {
    const { data } = await axios.get('/api/activities');
    activities.value = data.activities;
}

// Keep the edit form in step with the picked deal.
watch(dealId, () => {
    const deal = deals.value.find((d) => d.id === dealId.value);
    if (deal) form.value = { title: deal.title, price: deal.price, airline_id: deal.airline_id };
});

async function save() {
    await axios.put(`/api/deals/${dealId.value}`, { ...form.value, price: Number(form.value.price) });
    saved.value = 'Saved — the newest feed entry below is this change.';
    await Promise.all([loadDeals(dealId.value), loadActivities()]);
}

function show(value) {
    if (value === null || value === undefined) return '—';
    if (typeof value === 'boolean') return value ? 'yes' : 'no';
    return String(value);
}

function tone(event) {
    return { created: 'brand', updated: 'sky', deleted: 'red' }[event] ?? 'amber';
}

onMounted(async () => {
    await loadDeals();
    await loadActivities();
});
</script>

<template>
    <div class="space-y-4">
        <form class="card space-y-3 p-4" @submit.prevent="save">
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label for="level73-deal" class="label">Deal to edit</label>
                    <select id="level73-deal" v-model="dealId" class="input mt-1 w-full" data-test="activity-deal">
                        <option v-for="deal in deals" :key="deal.id" :value="deal.id">{{ deal.title }}</option>
                    </select>
                </div>
                <BaseInput v-model="form.title" label="Title" data-test="activity-title" />
                <BaseInput v-model="form.price" type="number" min="1" label="Price (BDT)" data-test="activity-price" />
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="btn btn-primary" data-test="activity-save" :disabled="!dealId">Save change</button>
                <button type="button" class="btn btn-secondary" data-test="activity-refresh" @click="loadActivities">Refresh feed</button>
                <p v-if="saved" class="text-sm text-muted" data-test="activity-saved">{{ saved }}</p>
            </div>
        </form>

        <ol class="space-y-2" data-test="activity-feed">
            <li v-for="activity in activities" :key="activity.id" class="panel space-y-1" data-test="activity-item">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <BaseBadge :tone="tone(activity.event)">{{ activity.event ?? 'note' }}</BaseBadge>
                    <strong>{{ activity.description }}</strong>
                    <span v-if="activity.deal_title" class="text-muted">· {{ activity.deal_title }}</span>
                    <span class="ml-auto text-muted" data-test="activity-causer">by {{ activity.causer ?? 'Guest' }}</span>
                </div>
                <ul v-if="activity.changes.length" class="space-y-0.5 text-sm text-muted">
                    <li v-for="change in activity.changes" :key="change.field" data-test="activity-change">
                        <code class="font-mono">{{ change.field }}</code>: {{ show(change.old) }} → {{ show(change.new) }}
                    </li>
                </ul>
                <p v-if="activity.tags" class="text-sm text-muted">tags now: {{ activity.tags.join(', ') || 'none' }}</p>
                <p class="text-xs text-muted">{{ new Date(activity.created_at).toLocaleString() }}</p>
            </li>
            <li v-if="!activities.length" class="text-sm text-muted">No activity yet — save a change above.</li>
        </ol>
    </div>
</template>
