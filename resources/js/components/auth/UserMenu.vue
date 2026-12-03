<!--
  components/auth/UserMenu.vue — the "Log in" link or "name + Log out" in the header (level 50).
  It just reads stores/auth.js, so it updates by itself after any login or logout anywhere in the app.
-->
<script setup>
import { RouterLink, useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const router = useRouter();

async function logout() {
    await auth.logout();
    if (router.currentRoute.value.meta.requiresAuth) router.push('/login');
}
</script>

<template>
    <div v-if="auth.isLoggedIn" class="flex items-center gap-2" data-test="user-menu">
        <span class="hidden max-w-32 truncate text-muted sm:inline" data-test="user-name">{{ auth.user.name }}</span>
        <button type="button" class="btn btn-ghost btn-sm" data-test="header-logout" @click="logout">Log out</button>
    </div>
    <RouterLink v-else-if="auth.checked" to="/login" class="btn btn-ghost btn-sm" data-test="header-login">Log in</RouterLink>
</template>
