<!--
  Level 54 — Handle 401 and 403 everywhere (axios interceptor)
  Flow: a button calls the API WITHOUT any catch → it fails → lib/httpErrors.js runs first
        → 401: clears the auth store (+ goes to /login on protected pages)   403/419/429: a toast at the bottom.
  Every earlier level that passes { quiet: true } handles its errors itself instead.
-->
<script setup>
import axios from 'axios';
import { useAuthStore } from '../stores/auth';
import BaseButton from '../components/base/BaseButton.vue';
import DemoLogin from '../components/auth/DemoLogin.vue';

const auth = useAuthStore();

// No try/catch on purpose: the interceptor handles it. (.catch(() => {}) only stops the "uncaught" warning.)
const call401 = () => axios.get('/api/user').catch(() => {});
const call403 = () => axios.get('/api/users').catch(() => {});
const call419 = () => axios.post('/api/logout', null, { headers: { 'X-CSRF-TOKEN': 'wrong' } }).catch(() => {});
</script>

<template>
    <DemoLogin />
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl bg-subtle p-4">
            <p class="text-sm font-semibold">401 Unauthenticated</p>
            <p class="mt-1 text-xs text-muted">Log out first, then click.</p>
            <BaseButton class="mt-3" size="sm" variant="secondary" data-test="call-401" @click="call401">GET /api/user</BaseButton>
        </div>
        <div class="rounded-xl bg-subtle p-4">
            <p class="text-sm font-semibold">403 Forbidden</p>
            <p class="mt-1 text-xs text-muted">Log in as editor or viewer, then click.</p>
            <BaseButton class="mt-3" size="sm" variant="secondary" data-test="call-403" @click="call403">GET /api/users</BaseButton>
        </div>
        <div class="rounded-xl bg-subtle p-4">
            <p class="text-sm font-semibold">419 Page expired</p>
            <p class="mt-1 text-xs text-muted">Sends a wrong CSRF token (while logged in).</p>
            <BaseButton class="mt-3" size="sm" variant="secondary" :disabled="!auth.isLoggedIn" data-test="call-419" @click="call419">POST /api/logout</BaseButton>
        </div>
    </div>
</template>
