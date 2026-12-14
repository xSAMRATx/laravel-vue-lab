<!--
  Level 91 — Package: Laravel Pulse — app health dashboard (optional)
  Install: composer require laravel/pulse
  HONEST VERSION: Pulse is installed and config/pulse.php is committed, but it
  is OFF in this lab. Its storage needs MySQL or PostgreSQL — the lab runs on
  SQLite, so its migrations were deliberately not run and PULSE_ENABLED=false.
  This page asks GET /api/pulse-lab/status what is true on THIS machine and
  explains the setup instead of linking to a broken /pulse. Same pattern as
  Socialite (55) and Reverb (80): optional package, graceful page.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const status = ref(null);

onMounted(async () => {
    const { data } = await axios.get('/api/pulse-lab/status');
    status.value = data;
});
</script>

<template>
    <div class="space-y-4">
        <div v-if="status" class="card space-y-3 p-4">
            <p class="text-sm" data-test="pulse-state">
                <span class="badge" :class="status.ready ? 'badge-brand' : 'badge-amber'">
                    {{ status.ready ? 'Pulse is ready' : 'Pulse is off in this lab (by design)' }}
                </span>
            </p>
            <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4" data-test="pulse-facts">
                <div class="panel"><dt class="text-muted">Package installed</dt><dd class="font-semibold" data-test="pulse-installed">{{ status.installed ? 'yes' : 'no' }}</dd></div>
                <div class="panel"><dt class="text-muted">Enabled</dt><dd class="font-semibold" data-test="pulse-enabled">{{ status.enabled ? 'yes' : 'no' }}</dd></div>
                <div class="panel"><dt class="text-muted">Your database</dt><dd class="font-semibold" data-test="pulse-driver">{{ status.db_driver }}</dd></div>
                <div class="panel"><dt class="text-muted">Pulse tables</dt><dd class="font-semibold" data-test="pulse-tables">{{ status.tables_migrated ? 'migrated' : 'not migrated' }}</dd></div>
            </dl>

            <div v-if="!status.ready" class="space-y-2 text-sm [overflow-wrap:anywhere]" data-test="pulse-explain">
                <p>
                    Pulse records slow queries, exceptions, queues and more — but it stores them in
                    <strong>MySQL or PostgreSQL only</strong>. This lab uses
                    <strong>{{ status.db_driver }}</strong>, so turning it on here would break the app.
                    Nothing is missing from your setup; the lab stays fully working without it.
                </p>
                <h3 class="font-semibold">To really use Pulse (on a MySQL/PostgreSQL project)</h3>
                <ol class="list-decimal space-y-1 pl-5 text-muted">
                    <li><code class="font-mono">composer require laravel/pulse</code></li>
                    <li><code class="font-mono">php artisan vendor:publish --provider="Laravel\Pulse\PulseServiceProvider"</code></li>
                    <li><code class="font-mono">php artisan migrate</code> (creates the pulse_* tables)</li>
                    <li>Set <code class="font-mono">PULSE_ENABLED=true</code> in .env</li>
                    <li>Open <code class="font-mono">/pulse</code> — in this lab the <code class="font-mono">viewPulse</code> gate (AppServiceProvider) lets lab-staff emails in; everyone else gets 403.</li>
                </ol>
            </div>
            <p v-else class="text-sm" data-test="pulse-ready">
                Everything checks out — open the dashboard:
                <a :href="status.dashboard_url" class="font-medium underline" data-test="pulse-link">{{ status.dashboard_url }}</a>
                (log in as a lab user first; the viewPulse gate decides).
            </p>
        </div>
        <p v-else class="text-sm text-muted">Checking Pulse status…</p>
    </div>
</template>
