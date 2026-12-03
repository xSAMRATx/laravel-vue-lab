<!--
  components/auth/DemoLogin.vue — "who am I + switch user" bar for the auth levels (51–54).
  One click logs in as admin, editor or viewer (AuthLabSeeder accounts), so you can compare what each may do.
  Flow: click → auth.login({ email, password: 'password' }) → stores/auth.js → POST /api/login → emit('changed')
-->
<script setup>
import { ref } from 'vue';
import { useAuthStore } from '../../stores/auth';
import { useAuthLabStatus } from '../../composables/useAuthLabStatus';
import BaseBadge from '../base/BaseBadge.vue';
import BaseButton from '../base/BaseButton.vue';
import SeedNotice from './SeedNotice.vue';

const emit = defineEmits(['changed']);
const auth = useAuthStore();
const status = useAuthLabStatus();
const busy = ref('');

async function loginAs(role) {
    busy.value = role;
    try {
        await auth.login({ email: `${role}@lab.test`, password: 'password' });
        emit('changed');
    } finally {
        busy.value = '';
    }
}

async function logout() {
    await auth.logout();
    emit('changed');
}
</script>

<template>
    <SeedNotice v-if="status && !status.demoUsers" class="mb-4" />
    <div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl bg-subtle p-3 text-sm" data-test="demo-login">
        <template v-if="auth.isLoggedIn">
            <span>Logged in as <strong data-test="who">{{ auth.user.name }}</strong></span>
            <BaseBadge v-for="role in auth.user.roles" :key="role" tone="brand">{{ role }}</BaseBadge>
        </template>
        <span v-else class="text-muted" data-test="who">Not logged in</span>

        <span class="ml-auto text-xs text-muted">Log in as:</span>
        <BaseButton
            v-for="role in ['admin', 'editor', 'viewer']"
            :key="role"
            size="sm"
            :variant="auth.hasRole(role) ? 'primary' : 'secondary'"
            :disabled="busy !== ''"
            :data-test="`login-as-${role}`"
            @click="loginAs(role)"
        >
            {{ role }}
        </BaseButton>
        <BaseButton v-if="auth.isLoggedIn" size="sm" variant="ghost" data-test="demo-logout" @click="logout">Log out</BaseButton>
    </div>
</template>
