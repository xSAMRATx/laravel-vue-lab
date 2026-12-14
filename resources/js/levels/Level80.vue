<!--
  Level 80 - Package: Laravel Reverb - your own WebSocket server
  Install: composer require laravel/reverb && php artisan reverb:install
           (already done in this lab: config/reverb.php + config/broadcasting.php
            are committed, and .env.example carries lab-only REVERB_* values)
  Run it:  php artisan reverb:start   <- its own terminal, next to serve + Vite.
           On Windows that is a third Git Bash / PowerShell window; leave it open.
  Flow: Laravel broadcasts an event -> Reverb (a long-running PHP server on
        ws://localhost:8080) pushes it to every browser subscribed to the channel.
  No Reverb running? This page says so and the demo falls back to polling.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import RealtimeLab from '../components/RealtimeLab.vue';

const status = ref(null);

onMounted(async () => {
    const { data } = await axios.get('/api/broadcast-lab/status');
    status.value = data;
});
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4 text-sm">
            <p v-if="status" data-test="reverb-status">
                Broadcasting connection: <code class="font-mono">{{ status.connection }}</code> ·
                Reverb {{ status.reverb_configured ? `configured for ${status.reverb_host}:${status.reverb_port}` : 'NOT configured in .env yet' }}
            </p>
            <ol class="list-decimal space-y-1 pl-5 text-muted">
                <li>Make sure your <code class="font-mono">.env</code> has the <code class="font-mono">REVERB_*</code> + <code class="font-mono">VITE_REVERB_*</code> block from <code class="font-mono">.env.example</code> and <code class="font-mono">BROADCAST_CONNECTION=reverb</code>, then restart serve + Vite.</li>
                <li>Start the server in its own terminal: <code class="font-mono">php artisan reverb:start</code></li>
                <li>Send a message below - with Reverb up, the badge says <strong>connected</strong> and delivery is instant; without it, polling still delivers within 3s.</li>
            </ol>
        </div>

        <BaseAlert v-if="status && !status.reverb_configured" tone="warning" title="Reverb values missing">
            <span data-test="reverb-missing">
                Copy the REVERB block from .env.example into .env (lab-only values), set
                BROADCAST_CONNECTION=reverb, restart serve + Vite, then run php artisan reverb:start.
            </span>
        </BaseAlert>

        <RealtimeLab scope="public" prefix="reverb" />
    </div>
</template>
