<!--
  Level 47 — Log in and log out with Sanctum cookies (+ a login rate limit)
  Flow: LoginForm → auth.login() → GET /sanctum/csrf-cookie → POST /api/login → LoginRequest checks the
        password and the rate limit → session cookie → logged in.  Log out → POST /api/logout.
-->
<script setup>
import { useAuthStore } from '../stores/auth';
import LoginForm from '../components/auth/LoginForm.vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseAlert from '../components/base/BaseAlert.vue';
import SeedNotice from '../components/auth/SeedNotice.vue';
import { useAuthLabStatus } from '../composables/useAuthLabStatus';

const auth = useAuthStore();
const status = useAuthLabStatus();
</script>

<template>
    <SeedNotice v-if="status && !status.demoUsers" class="mb-4" />

    <div v-if="auth.isLoggedIn" class="space-y-3">
        <BaseAlert tone="success" title="You are logged in" data-test="logged-in">
            {{ auth.user.name }} · {{ auth.user.email }}
        </BaseAlert>
        <BaseButton variant="secondary" data-test="logout" @click="auth.logout()">Log out</BaseButton>
    </div>

    <template v-else>
        <LoginForm class="max-w-md" />
        <p class="mt-4 text-xs text-muted">
            Rate limit: type a wrong password 5 times for the same email → the 6th try is refused with 429 for a minute,
            even with the right password.
        </p>
    </template>
</template>
