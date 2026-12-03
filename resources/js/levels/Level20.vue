<!--
  Level 20 — Package: Laravel Debugbar (barryvdh/laravel-debugbar, dev only)
  Solves: "what did Laravel do for this request?" — SQL queries, time, memory, views, route, request data.
  Install: composer require barryvdh/laravel-debugbar --dev   (shows only when APP_DEBUG=true)
  Debugbar also records the axios (AJAX) calls Vue makes: pick them from the request list at the right of the bar.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';

const result = ref('');

async function run() {
    const { data } = await axios.get('/api/deals'); // this request will appear in Debugbar
    result.value = `Laravel returned ${data.length} deals — now open the Debugbar "Queries" tab for this request.`;
}
</script>

<template>
    <ol class="list-decimal space-y-1 pl-5 text-sm">
        <li>Make sure <code>APP_DEBUG=true</code> in <code>.env</code> (it is by default on your PC).</li>
        <li>Look at the bottom of this page: the Debugbar strip with the Laravel logo.</li>
        <li>Click the button below, then choose the new <code>GET /api/deals</code> request in Debugbar's request list.</li>
        <li>Open <strong>Queries</strong>: you'll see the exact SQL DealController@index ran, and how long it took.</li>
    </ol>
    <button type="button" class="mt-3 rounded bg-emerald-600 px-3 py-1 text-white" data-test="debugbar-run" @click="run">Send GET /api/deals</button>
    <p v-if="result" class="mt-2 text-sm text-emerald-700">{{ result }}</p>
    <p class="mt-3 text-sm text-slate-500">Turn it off any time with <code>DEBUGBAR_ENABLED=false</code> in .env. Never enable it on a live server.</p>
</template>
