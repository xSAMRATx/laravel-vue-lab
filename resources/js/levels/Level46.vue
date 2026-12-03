<!--
  Level 46 — Register form
  Flow: GET /sanctum/csrf-cookie → POST /api/register { name, email, password, password_confirmation }
        → RegisterRequest rules → 422 errors per field, or 201 + you are logged in (session cookie).
-->
<script setup>
import { reactive, ref } from 'vue';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';
import BaseInput from '../components/base/BaseInput.vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseAlert from '../components/base/BaseAlert.vue';

const auth = useAuthStore();
const form = reactive({ name: '', email: '', password: '', password_confirmation: '' });
const errors = ref({});
const created = ref(null);

async function register() {
    errors.value = {};
    try {
        await axios.get('/sanctum/csrf-cookie'); // 1) CSRF cookie first
        const { data } = await axios.post('/api/register', form, { quiet: true }); // 2) create + log in
        created.value = data.user;
        auth.setUser(data.user); // tell the auth store (level 50) so the header updates
    } catch (e) {
        if (e.response?.status === 422) errors.value = e.response.data.errors; // { email: ['…'], … }
        else throw e;
    }
}
</script>

<template>
    <BaseAlert v-if="created" tone="success" title="Account created — you are logged in" data-test="registered">
        {{ created.name }} ({{ created.email }}) · role: {{ created.roles.join(', ') || 'none' }}
    </BaseAlert>

    <form v-else class="grid gap-4 sm:grid-cols-2" @submit.prevent="register">
        <BaseInput v-model="form.name" label="Name" autocomplete="name" :error="errors.name?.[0]" data-test="reg-name" />
        <BaseInput v-model="form.email" label="Email" type="email" autocomplete="email" :error="errors.email?.[0]" data-test="reg-email" />
        <BaseInput v-model="form.password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters" :error="errors.password?.[0]" data-test="reg-password" />
        <BaseInput v-model="form.password_confirmation" label="Repeat password" type="password" autocomplete="new-password" data-test="reg-password2" />
        <div class="sm:col-span-2">
            <BaseButton type="submit" data-test="reg-submit">Create account</BaseButton>
            <span class="ml-3 text-xs text-muted">Try it empty first, or with admin@lab.test, to see the 422 errors.</span>
        </div>
    </form>
</template>
