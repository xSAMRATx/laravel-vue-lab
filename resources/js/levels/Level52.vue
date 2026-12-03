<!--
  Level 52 — Package: spatie/laravel-permission — roles and permissions
  Flow: AuthLabSeeder makes permissions + roles (admin / editor / viewer) and gives each demo user one role
        → GET /api/roles draws the table → GET /api/users is behind ->middleware('permission:users.view')
        → only admin gets 200, everyone else 403.
-->
<script setup>
import { onMounted, ref, watch } from 'vue';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';
import BaseButton from '../components/base/BaseButton.vue';
import DemoLogin from '../components/auth/DemoLogin.vue';

const auth = useAuthStore();
const roles = ref([]);
const allPerms = ['deals.create', 'deals.edit-any', 'deals.delete-any', 'users.view'];
const users = ref(null); // { ok, data }

onMounted(async () => (roles.value = (await axios.get('/api/roles')).data));
watch(() => auth.user?.id, () => (users.value = null));

async function loadUsers() {
    try {
        users.value = { ok: true, data: (await axios.get('/api/users', { quiet: true })).data };
    } catch (e) {
        users.value = { ok: false, data: `${e.response?.status} — ${e.response?.data?.message}` };
    }
}
</script>

<template>
    <DemoLogin />
    <div class="rounded-xl ring-1 ring-line">
        <table class="w-full table-fixed text-left text-xs sm:text-sm" data-test="roles-table">
            <thead class="bg-subtle text-muted">
                <tr>
                    <th class="p-2 sm:p-3">Permission</th>
                    <th v-for="role in roles" :key="role.name" class="p-2 text-center capitalize sm:p-3">{{ role.name }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <tr v-for="perm in allPerms" :key="perm">
                    <td class="p-2 font-mono break-words sm:p-3">{{ perm }}</td>
                    <td v-for="role in roles" :key="role.name" class="p-2 text-center sm:p-3">
                        <span :class="role.permissions.includes(perm) ? 'text-accent' : 'text-faint'">{{ role.permissions.includes(perm) ? '✓' : '—' }}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-3">
        <BaseButton size="sm" variant="secondary" data-test="load-users" @click="loadUsers">GET /api/users (needs users.view)</BaseButton>
        <span v-if="users && !users.ok" class="text-sm font-semibold text-danger" data-test="users-answer">{{ users.data }}</span>
    </div>
    <ul v-if="users?.ok" class="mt-3 space-y-1 text-sm" data-test="users-list">
        <li v-for="u in users.data" :key="u.email" class="break-words">
            <strong>{{ u.name }}</strong> <span class="text-muted">{{ u.email }} · {{ u.roles.join(', ') || 'no role' }}</span>
        </li>
    </ul>
</template>
