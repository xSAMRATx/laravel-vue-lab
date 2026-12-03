<!--
  Level 48 — Who am I? GET /api/user
  Flow: axios.get('/api/user') sends the session cookie → auth:sanctum finds the user
        → 200 { user: {...} }  or  401 { message: "Unauthenticated." } when nobody is logged in.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';
import BaseButton from '../components/base/BaseButton.vue';
import DemoLogin from '../components/auth/DemoLogin.vue';

const auth = useAuthStore();
const result = ref(null); // { status, body }

async function whoAmI() {
    try {
        const response = await axios.get('/api/user', { quiet: true });
        result.value = { status: response.status, body: response.data };
        auth.setUser(response.data.user);
    } catch (e) {
        result.value = { status: e.response?.status, body: e.response?.data }; // 401 for guests
        auth.setUser(null);
    }
}
</script>

<template>
    <DemoLogin @changed="result = null" />
    <BaseButton data-test="whoami" @click="whoAmI">GET /api/user</BaseButton>
    <div v-if="result" class="mt-4">
        <p class="text-sm">Status: <strong data-test="whoami-status" :class="result.status === 200 ? 'text-accent' : 'text-danger'">{{ result.status }}</strong></p>
        <pre data-test="whoami-body" class="mt-2 rounded-lg bg-code p-3 font-mono text-xs leading-5 whitespace-pre-wrap break-words text-slate-100">{{ JSON.stringify(result.body, null, 2) }}</pre>
    </div>
</template>
