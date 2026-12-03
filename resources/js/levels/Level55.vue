<!--
  Level 55 — Package: Laravel Socialite — "Log in with GitHub / Google" (OPTIONAL: needs your own OAuth keys)
  Flow: <a href="/auth/github/redirect"> (a full page visit, not axios) → SocialController@redirect → GitHub
        → you click "Authorize" → GitHub sends you to /auth/github/callback?code=… → SocialController@callback
        → find or create the user by email → Auth::login → back here with ?social=ok
  No keys in .env? The buttons still work: you come back here with ?social=missing-keys and a how-to.
-->
<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useAuthLabStatus } from '../composables/useAuthLabStatus';
import BaseAlert from '../components/base/BaseAlert.vue';
import BaseBadge from '../components/base/BaseBadge.vue';

const route = useRoute();
const auth = useAuthStore();
const status = useAuthLabStatus();

const providers = [
    { id: 'github', name: 'GitHub', env: 'GITHUB', where: 'GitHub → Settings → Developer settings → OAuth Apps → New OAuth App' },
    { id: 'google', name: 'Google', env: 'GOOGLE', where: 'Google Cloud Console → APIs & Services → Credentials → OAuth client ID (Web application)' },
];

const result = computed(() => route.query.social); // ok | failed | missing-keys
const which = computed(() => providers.find((p) => p.id === route.query.provider)?.name ?? '');
</script>

<template>
    <BaseAlert v-if="result === 'ok'" tone="success" title="Logged in with Socialite" class="mb-4" data-test="social-ok">
        Welcome {{ auth.user?.name }} — you came back from {{ which }}.
    </BaseAlert>
    <BaseAlert v-else-if="result === 'missing-keys'" tone="warning" title="Add keys to try" class="mb-4" data-test="social-missing">
        {{ which }} has no client ID / secret in your .env yet, so the lab can't send you there. Follow the steps below, then click again.
    </BaseAlert>
    <BaseAlert v-else-if="result === 'failed'" tone="danger" title="That didn't work" class="mb-4" data-test="social-failed">
        {{ which }} sent you back without a login (you clicked Cancel, or the keys / callback URL don't match).
    </BaseAlert>

    <div class="grid gap-3 sm:grid-cols-2">
        <div v-for="p in providers" :key="p.id" class="rounded-xl bg-subtle p-4">
            <div class="flex items-center justify-between gap-2">
                <a :href="`/auth/${p.id}/redirect`" class="btn btn-secondary btn-sm" :data-test="`social-${p.id}`">Log in with {{ p.name }}</a>
                <BaseBadge v-if="status" :tone="status.social[p.id] ? 'brand' : 'amber'" :data-test="`keys-${p.id}`">
                    {{ status.social[p.id] ? 'keys set' : 'no keys' }}
                </BaseBadge>
            </div>
            <ol class="mt-3 list-decimal space-y-1 pl-5 text-xs text-muted">
                <li>{{ p.where }}</li>
                <li>Callback / redirect URL: <code class="font-mono break-all text-ink">http://localhost:8000/auth/{{ p.id }}/callback</code></li>
                <li>In .env: <code class="font-mono break-all text-ink">{{ p.env }}_CLIENT_ID=…</code> and <code class="font-mono break-all text-ink">{{ p.env }}_CLIENT_SECRET=…</code></li>
                <li>Run <code class="font-mono text-ink">php artisan config:clear</code> and reload this page.</li>
            </ol>
        </div>
    </div>
    <p class="mt-3 text-xs text-muted">Free: both GitHub and Google OAuth apps cost nothing. Never commit your .env.</p>
</template>
