<!--
  components/auth/LoginForm.vue — the login form, used by the /login page and level 47.
  Flow: submit → auth.login() (stores/auth.js) → GET /sanctum/csrf-cookie → POST /api/login
        → 200: emit('done', user)   422: show the message under the field   429: "too many attempts"
-->
<script setup>
import { reactive, ref } from 'vue';
import { useAuthStore } from '../../stores/auth';
import BaseInput from '../base/BaseInput.vue';
import BaseButton from '../base/BaseButton.vue';
import BaseAlert from '../base/BaseAlert.vue';

const emit = defineEmits({ done: (user) => typeof user === 'object' });

const auth = useAuthStore();
const form = reactive({ email: '', password: '', remember: false });
const errors = ref({});    // { email: ['…'] } from Laravel
const locked = ref('');    // the 429 message
const busy = ref(false);

async function submit() {
    errors.value = {};
    locked.value = '';
    busy.value = true;
    try {
        emit('done', await auth.login(form));
        form.password = '';
    } catch (e) {
        const status = e.response?.status;
        if (status === 422) errors.value = e.response.data.errors;
        else if (status === 429) locked.value = e.response.data.errors.email[0]; // rate limit (LoginRequest)
        else throw e;
    } finally {
        busy.value = false;
    }
}

// The demo accounts from AuthLabSeeder — one click fills the form
function fill(role) {
    form.email = `${role}@lab.test`;
    form.password = 'password';
}
</script>

<template>
    <form class="space-y-4" data-test="login-form" @submit.prevent="submit">
        <BaseAlert v-if="locked" tone="warning" title="Slow down" data-test="login-locked">{{ locked }}</BaseAlert>
        <BaseInput v-model="form.email" label="Email" type="email" autocomplete="username" :error="errors.email?.[0]" data-test="login-email" />
        <BaseInput v-model="form.password" label="Password" type="password" autocomplete="current-password" :error="errors.password?.[0]" data-test="login-password" />
        <label class="flex items-center gap-2 text-sm text-muted">
            <input v-model="form.remember" type="checkbox" class="size-4 accent-brand-600" /> Remember me
        </label>
        <div class="flex flex-wrap items-center gap-2">
            <BaseButton type="submit" :disabled="busy" data-test="login-submit">{{ busy ? 'Logging in…' : 'Log in' }}</BaseButton>
            <span class="text-xs text-muted">Demo:</span>
            <button v-for="role in ['admin', 'editor', 'viewer']" :key="role" type="button" class="badge badge-slate hover:ring-brand-400" :data-test="`fill-${role}`" @click="fill(role)">
                {{ role }}
            </button>
        </div>
    </form>
</template>
