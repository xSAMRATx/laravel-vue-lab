<!--
  Level 49 — Protect API routes (auth:sanctum) and pages (router guard)
  Two locks, both needed:
   - Server: routes inside Route::middleware('auth:sanctum') answer 401 to guests. This is the REAL protection.
   - Browser: routes with meta: { requiresAuth: true } send guests to /login?redirect=… (nicer, not security).
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';
import BaseButton from '../components/base/BaseButton.vue';
import DemoLogin from '../components/auth/DemoLogin.vue';

const auth = useAuthStore();
const apiStatus = ref(null);

async function callProtected() {
    try {
        apiStatus.value = (await axios.get('/api/owned-deals', { quiet: true })).status;
    } catch (e) {
        apiStatus.value = e.response?.status; // 401 when logged out
    }
}
</script>

<template>
    <DemoLogin @changed="apiStatus = null" />
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl bg-subtle p-4">
            <p class="text-sm font-semibold">1. The page lock (router guard)</p>
            <p class="mt-1 text-sm text-muted">{{ auth.isLoggedIn ? 'You are logged in, so it opens.' : 'Logged out → you land on /login, then come back.' }}</p>
            <BaseButton class="mt-3" :to="{ name: 'demo-account' }" data-test="account-link">Open /demo/account</BaseButton>
        </div>
        <div class="rounded-xl bg-subtle p-4">
            <p class="text-sm font-semibold">2. The API lock (auth:sanctum)</p>
            <p class="mt-1 text-sm text-muted">GET /api/owned-deals is inside the auth:sanctum group.</p>
            <BaseButton class="mt-3" variant="secondary" data-test="call-protected" @click="callProtected">Call the API</BaseButton>
            <p v-if="apiStatus" class="mt-2 text-sm">
                Status <strong data-test="protected-status" :class="apiStatus === 200 ? 'text-accent' : 'text-danger'">{{ apiStatus }}</strong>
                {{ apiStatus === 401 ? '— Unauthenticated' : '' }}
            </p>
        </div>
    </div>
</template>
