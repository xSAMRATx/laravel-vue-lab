<!--
  Level 75 - Job status in Vue
  Flow: dispatch (level 74) -> the job updates its job_runs row as it works
        (pending -> processing + progress -> done/failed) -> this page polls
        GET /api/queue/runs every 1.5s and draws a progress bar per run.
  Polling is the simple, honest way to show background progress. Level 81
  shows the push way (WebSockets) for when polling is not fast enough.
-->
<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import axios from 'axios';
import BaseBadge from '../components/base/BaseBadge.vue';

const runs = ref([]);
const waiting = ref(null);
let timer = null;

async function load() {
    const { data } = await axios.get('/api/queue/runs');
    runs.value = data.runs;
    waiting.value = data.waiting_jobs;
}

async function dispatch() {
    await axios.post('/api/queue/report');
    await load();
}

function tone(status) {
    return { pending: 'amber', processing: 'sky', done: 'brand', failed: 'red' }[status] ?? 'slate';
}

onMounted(() => {
    load();
    timer = setInterval(load, 1500);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" class="btn btn-primary" data-test="status-dispatch" @click="dispatch">Dispatch another report</button>
            <p v-if="waiting" class="text-sm text-muted" data-test="status-waiting">
                {{ waiting }} job(s) waiting - start <code class="font-mono">php artisan queue:work</code> to run them.
            </p>
        </div>

        <ul class="space-y-2" data-test="status-list">
            <li v-for="run in runs" :key="run.id" class="panel space-y-2 text-sm" data-test="status-run">
                <div class="flex flex-wrap items-center gap-2">
                    <strong>{{ run.name }} #{{ run.id }}</strong>
                    <BaseBadge :tone="tone(run.status)"><span data-test="status-value">{{ run.status }}</span></BaseBadge>
                    <span class="ml-auto text-muted">{{ run.progress }}%</span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-subtle">
                    <!-- Dynamic width: the one place a bound style is unavoidable (progress is data, not design). -->
                    <div class="h-full rounded-full bg-brand-500 transition-all" :style="{ width: `${run.progress}%` }" data-test="status-bar" />
                </div>
                <p class="text-muted">{{ run.message }}</p>
                <p v-if="run.result">{{ run.result.deals }} deals · total {{ run.result.total_price }} BDT · cheapest {{ run.result.cheapest }}</p>
            </li>
            <li v-if="!runs.length" class="text-sm text-muted">No runs yet - dispatch one above.</li>
        </ul>
    </div>
</template>
