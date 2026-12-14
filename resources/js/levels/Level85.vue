<!--
  Level 85 — Artisan command + scheduler
  app/Console/Commands/DealsReportCommand.php is `php artisan lab:deals-report`
  (try --min-price=5000 --active-only). routes/console.php schedules it daily
  at 08:00. Laravel needs ONE outside trigger every minute: `php artisan
  schedule:work` while learning, one cron line on Linux, or Windows Task
  Scheduler running `php artisan schedule:run` every minute. The button below
  runs the same command through the API so you can see its output + last run.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const status = ref(null);
const output = ref('');
const busy = ref(false);

async function load() {
    const { data } = await axios.get('/api/console-lab/status');
    status.value = data;
}

async function run() {
    busy.value = true;
    try {
        const { data } = await axios.post('/api/console-lab/run');
        output.value = data.output;
        status.value = { ...status.value, last_run: data.last_run };
    } finally {
        busy.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4">
            <p class="text-sm">
                Command: <code class="font-mono" data-test="console-command">php artisan lab:deals-report</code>
                <span class="text-muted"> · scheduled {{ status?.schedule }}</span>
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" class="btn btn-primary" data-test="console-run" :disabled="busy" @click="run">
                    Run it now
                </button>
                <p v-if="status?.last_run" class="text-sm text-muted" data-test="console-last-run">
                    Last run {{ new Date(status.last_run.ran_at).toLocaleString() }} —
                    {{ status.last_run.total }} deals, average ৳{{ status.last_run.average_price.toLocaleString() }}
                </p>
                <p v-else class="text-sm text-muted" data-test="console-never">Never run yet — run it here or in your terminal.</p>
            </div>
            <pre v-if="output" class="panel overflow-x-auto font-mono text-xs" data-test="console-output">{{ output }}</pre>
        </div>

        <div class="card space-y-2 p-4 text-sm">
            <h3 class="font-semibold">Making the scheduler actually fire</h3>
            <ul class="list-disc space-y-1 pl-5 text-muted">
                <li>Learning locally: <code class="font-mono">php artisan schedule:work</code> in its own terminal (leave it open).</li>
                <li>Linux server: one cron line — <code class="font-mono">* * * * * cd /path/to/lab &amp;&amp; php artisan schedule:run</code></li>
                <li>Windows: Task Scheduler → new task every 1 minute → <code class="font-mono">php artisan schedule:run</code> in the project folder. Or just <code class="font-mono">schedule:work</code> in Git Bash while you learn.</li>
                <li>See the schedule: <code class="font-mono">php artisan schedule:list</code>. To watch it fire, change <code class="font-mono">dailyAt('08:00')</code> to <code class="font-mono">everyMinute()</code> in routes/console.php.</li>
            </ul>
        </div>
    </div>
</template>
