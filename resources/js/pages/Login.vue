<!--
  pages/Login.vue — the login page (/login). The router guard sends guests here (level 49).
  Flow: guard adds ?redirect=/demo/account → you log in → we go back to that page.
-->
<script setup>
import { useRoute, useRouter } from 'vue-router';
import LoginForm from '../components/auth/LoginForm.vue';
import BaseCard from '../components/base/BaseCard.vue';

const route = useRoute();
const router = useRouter();

function done() {
    // Only follow our own paths ("/..."), never a full URL to another site
    const target = String(route.query.redirect || '');
    router.push(target.startsWith('/') && !target.startsWith('//') ? target : '/levels/49');
}
</script>

<template>
    <div class="mx-auto max-w-md">
        <BaseCard title="Log in" subtitle="Demo accounts: admin, editor or viewer @lab.test — password: password">
            <p v-if="route.query.redirect" class="mb-4 text-sm text-muted" data-test="login-reason">
                You need to log in to open <code class="font-mono text-ink">{{ route.query.redirect }}</code>.
            </p>
            <LoginForm @done="done" />
        </BaseCard>
    </div>
</template>
