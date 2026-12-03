<!--
  Level 21 — Package: Laravel Telescope (dev only)
  Solves: a full history of requests, exceptions, queries, jobs, mail, logs… in its own dashboard at /telescope.
  Install: composer require laravel/telescope --dev → php artisan telescope:install → php artisan migrate
  Debugbar = "this request, right now". Telescope = "everything that happened, searchable, later".
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';

const status = ref('');

// Make something interesting for Telescope to record: a successful request and a failing one.
async function makeEntries() {
    await axios.get('/api/deals');
    try {
        await axios.post('/api/deals', { title: '' }); // fails validation → 422, also recorded
    } catch (e) {
        status.value = `Sent 2 requests (200 and ${e.response?.status}). Open Telescope → Requests to see both.`;
    }
}
</script>

<template>
    <button type="button" class="rounded bg-emerald-600 px-3 py-1 text-white" data-test="telescope-run" @click="makeEntries">Make 2 requests</button>
    <p v-if="status" class="mt-2 text-sm text-emerald-700">{{ status }}</p>

    <a href="/telescope/requests" target="_blank" class="mt-3 inline-block text-emerald-700 underline">Open Telescope (/telescope)</a>

    <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">
        <li><strong>Requests</strong>: each API call with its payload, response and the queries it ran.</li>
        <li><strong>Queries</strong>: every SQL statement; slow ones are highlighted.</li>
        <li><strong>Exceptions</strong> and <strong>Logs</strong>: errors with the full stack trace.</li>
    </ul>
    <p class="mt-3 text-sm text-slate-500">
        It only loads when APP_ENV=local (see AppServiceProvider). Clear old entries with <code>php artisan telescope:clear</code>.
    </p>
</template>
