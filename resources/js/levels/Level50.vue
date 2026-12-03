<!--
  Level 50 — Auth store in Pinia (stores/auth.js)
  Flow: App.vue → auth.fetchUser() once → GET /api/user → auth.user
        → the header (UserMenu.vue), the router guard and this page all read the SAME store,
        so logging in here updates the header at once.
-->
<script setup>
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../stores/auth';
import BaseBadge from '../components/base/BaseBadge.vue';
import DemoLogin from '../components/auth/DemoLogin.vue';

const auth = useAuthStore();
const { user, isLoggedIn, checked } = storeToRefs(auth); // keep reactivity when destructuring state
const perms = ['deals.create', 'deals.edit-any', 'deals.delete-any', 'users.view'];
</script>

<template>
    <DemoLogin />
    <dl class="grid gap-3 text-sm sm:grid-cols-3">
        <div class="rounded-xl bg-subtle p-3">
            <dt class="text-xs text-muted">checked</dt>
            <dd class="font-mono" data-test="store-checked">{{ checked }}</dd>
        </div>
        <div class="rounded-xl bg-subtle p-3">
            <dt class="text-xs text-muted">isLoggedIn</dt>
            <dd class="font-mono" data-test="store-logged-in">{{ isLoggedIn }}</dd>
        </div>
        <div class="rounded-xl bg-subtle p-3">
            <dt class="text-xs text-muted">user.name</dt>
            <dd class="font-mono" data-test="store-name">{{ user?.name ?? 'null' }}</dd>
        </div>
    </dl>
    <p class="mt-4 text-sm font-semibold">auth.can(…) for each permission</p>
    <ul class="mt-2 flex flex-wrap gap-2">
        <li v-for="perm in perms" :key="perm">
            <BaseBadge :tone="auth.can(perm) ? 'brand' : 'slate'" :data-test="`can-${perm}`">{{ auth.can(perm) ? '✓' : '✗' }} {{ perm }}</BaseBadge>
        </li>
    </ul>
</template>
