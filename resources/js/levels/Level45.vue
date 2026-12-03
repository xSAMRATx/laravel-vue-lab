<!--
  Level 45 — Install Sanctum for an SPA (cookie login, no tokens in the browser)
  Flow: Vue → GET /sanctum/csrf-cookie → Laravel sets the XSRF-TOKEN cookie
        → axios copies it into the X-XSRF-TOKEN header on every POST → Laravel's CSRF check passes.
  The 4 setup steps are listed below; each one is in the "How this works" box with its file and line.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import BaseButton from '../components/base/BaseButton.vue';
import BaseBadge from '../components/base/BaseBadge.vue';

const steps = [
    { done: true, text: 'composer require laravel/sanctum (php artisan install:api also does it)' },
    { done: true, text: 'bootstrap/app.php → $middleware->statefulApi()' },
    { done: true, text: 'config/sanctum.php → "stateful": the host your Vue app runs on (localhost:8000)' },
    { done: true, text: 'resources/js/bootstrap.js → axios withCredentials + withXSRFToken' },
];

const result = ref(null); // { status, hasCookie }

// The XSRF-TOKEN cookie is NOT httpOnly on purpose: JavaScript (axios) must read it.
// The session cookie IS httpOnly: JavaScript can't see it at all — that's what keeps logins safe.
const readCookie = () => document.cookie.split('; ').some((c) => c.startsWith('XSRF-TOKEN='));

async function getCsrfCookie() {
    const response = await axios.get('/sanctum/csrf-cookie'); // 204 No Content + Set-Cookie headers
    result.value = { status: response.status, hasCookie: readCookie() };
}
</script>

<template>
    <ol class="space-y-2 text-sm">
        <li v-for="(step, i) in steps" :key="i" class="flex items-start gap-2">
            <BaseBadge tone="brand">✓</BaseBadge>
            <span>{{ step.text }}</span>
        </li>
    </ol>

    <div class="mt-5 flex flex-wrap items-center gap-3">
        <BaseButton data-test="get-csrf" @click="getCsrfCookie">GET /sanctum/csrf-cookie</BaseButton>
        <p v-if="result" class="text-sm" data-test="csrf-result">
            Status <strong>{{ result.status }}</strong> ·
            XSRF-TOKEN cookie: <strong :class="result.hasCookie ? 'text-accent' : 'text-danger'">{{ result.hasCookie ? 'in the browser' : 'missing' }}</strong>
        </p>
    </div>
    <p class="mt-3 text-xs text-muted">Open DevTools → Application → Cookies: you'll see XSRF-TOKEN (readable) and laravel-vue-lab-session (httpOnly).</p>
</template>
