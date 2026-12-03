<!--
  pages/demo/AccountPage.vue — only for logged-in users (meta: { requiresAuth: true } in router.js, level 49).
-->
<script setup>
import { useAuthStore } from '../../stores/auth';
import BaseButton from '../../components/base/BaseButton.vue';
import BaseCard from '../../components/base/BaseCard.vue';

const auth = useAuthStore();
</script>

<template>
    <BaseCard title="My account" subtitle="The router guard let you in because the auth store has a user.">
        <h1 class="text-2xl font-bold" data-test="account-title">Hi, {{ auth.user?.name }}!</h1>
        <p class="mt-1 text-muted">{{ auth.user?.email }} · roles: {{ auth.user?.roles.join(', ') || 'none' }}</p>
        <BaseButton class="mt-4" variant="secondary" :to="{ name: 'level', params: { number: 49 } }">Back to level 49</BaseButton>
    </BaseCard>
</template>
