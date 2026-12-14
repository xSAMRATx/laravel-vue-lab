<!--
  Level 74 - Your first queued job and the queue worker (database driver)
  Flow: click -> POST /api/queue/report -> Laravel writes a row in the "jobs" table
        and answers 202 at once (watch how fast!) -> a worker process runs
        GenerateDealReport::handle() in the background -> the status below flips
        to done. No worker? The job just waits - that is the whole lesson.
  Worker: `php artisan queue:work` in its own terminal, or use `composer run dev`
          (it already runs queue:listen next to serve + Vite).
-->
<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import BaseBadge from '../components/base/BaseBadge.vue';

const run = ref(null);
const connection = ref('');
const waiting = ref(null);
const busy = ref(false);
let timer = null;

async function load() {
    const { data } = await axios.get('/api/queue/runs');
    connection.value = data.queue_connection;
    waiting.value = data.waiting_jobs;
    if (data.runs.length) run.value = data.runs[0];
}

async function dispatch() {
    busy.value = true;
    try {
        const { data } = await axios.post('/api/queue/report');
        run.value = data; // 202: accepted/queued - usually still "pending" here
        await load();
    } finally {
        busy.value = false;
    }
}

onMounted(() => {
    load();
    timer = setInterval(load, 2000); // watch pending -> processing -> done
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4">
            <p class="text-sm text-muted">
                Queue connection: <code class="font-mono" data-test="queue-connection">{{ connection || '...' }}</code>
                <span v-if="waiting !== null"> · jobs waiting in the database: <strong data-test="queue-waiting">{{ waiting }}</strong></span>
            </p>
            <button type="button" class="btn btn-primary" data-test="queue-dispatch" :disabled="busy" @click="dispatch">
                Dispatch GenerateDealReport
            </button>
            <p class="text-sm text-muted">
                The report pretends to take about a second. The click still answers instantly,
                because dispatching only writes a row - the worker does the slow part.
            </p>
        </div>

        <div v-if="run" class="panel space-y-2 text-sm" data-test="queue-run">
            <div class="flex flex-wrap items-center gap-2">
                <strong>{{ run.name }} #{{ run.id }}</strong>
                <BaseBadge :tone="run.status === 'done' ? 'brand' : run.status === 'failed' ? 'red' : 'amber'">
                    <span data-test="queue-status">{{ run.status }}</span>
                </BaseBadge>
            </div>
            <p class="text-muted" data-test="queue-message">{{ run.message }}</p>
            <p v-if="run.result" data-test="queue-result">
                {{ run.result.deals }} lab deals, total {{ run.result.total_price }} BDT,
                cheapest: {{ run.result.cheapest }} ({{ run.result.cheapest_price }} BDT).
            </p>
        </div>

        <BaseAlert v-if="run && run.status === 'pending'" tone="warning" title="Job is waiting - no worker is running">
            <span data-test="queue-worker-hint">
                Start one in a second terminal: <code class="font-mono">php artisan queue:work</code>
                (or stop everything and use <code class="font-mono">composer run dev</code>, which runs a worker for you).
                Then watch this page: the waiting job runs by itself.
            </span>
        </BaseAlert>
    </div>
</template>
