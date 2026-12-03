<!--
  Level 53 — Show or hide buttons by permission
  Flow: auth.can('deals.create') (stores/auth.js) decides if "New deal" is shown; deal.can.update / can.delete
        come from the SERVER's policy answer in GET /api/owned-deals.
  Hiding is only for a clean screen. Tick "show hidden buttons" and click them: the server still says 403.
-->
<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';
import { useAuthStore } from '../stores/auth';
import BaseButton from '../components/base/BaseButton.vue';
import BaseBadge from '../components/base/BaseBadge.vue';
import DemoLogin from '../components/auth/DemoLogin.vue';

const auth = useAuthStore();
const deals = ref([]);
const showAll = ref(false); // the "hacker" switch
const message = ref(null);  // { ok, text }

async function load() {
    deals.value = auth.isLoggedIn ? (await axios.get('/api/owned-deals')).data : [];
}
watch(() => auth.user?.id, () => {
    message.value = null;
    load();
}, { immediate: true });

// The interceptor (level 54) shows a toast for 403; here we also write the answer on the page
async function run(action) {
    try {
        await action();
        message.value = { ok: true, text: 'Done — the server said yes.' };
        await load();
    } catch (e) {
        if (e.response?.status !== 403) throw e;
        message.value = { ok: false, text: '403 — the server refused. Hiding a button is not security; the policy is.' };
    }
}

const create = () => run(() => axios.post('/api/owned-deals', { title: `New deal by ${auth.user.name}`, price: 9999 }));
const remove = (deal) => run(() => axios.delete(`/api/owned-deals/${deal.id}`));
</script>

<template>
    <DemoLogin />
    <p v-if="!auth.isLoggedIn" class="text-sm text-muted">Log in as admin, then editor, then viewer — watch the buttons change.</p>

    <template v-else>
        <div class="flex flex-wrap items-center gap-3">
            <BaseButton v-if="auth.can('deals.create') || showAll" size="sm" data-test="new-deal" @click="create">+ New deal</BaseButton>
            <label class="ml-auto flex items-center gap-2 text-sm text-muted">
                <input v-model="showAll" type="checkbox" class="size-4 accent-brand-600" data-test="show-all" /> Show hidden buttons anyway
            </label>
        </div>
        <p v-if="message" class="mt-3 text-sm font-semibold" :class="message.ok ? 'text-accent' : 'text-danger'" data-test="perm-answer">{{ message.text }}</p>

        <ul class="mt-3 divide-y divide-line rounded-xl ring-1 ring-line">
            <li v-for="deal in deals" :key="deal.id" class="flex flex-wrap items-center gap-3 p-3 text-sm">
                <span class="min-w-0 flex-1 break-words">{{ deal.title }}</span>
                <BaseBadge :tone="deal.mine ? 'brand' : 'slate'">{{ deal.mine ? 'yours' : deal.owner }}</BaseBadge>
                <BaseButton v-if="deal.can.delete || showAll" size="sm" variant="danger" data-test="delete" @click="remove(deal)">Delete</BaseButton>
            </li>
        </ul>
    </template>
</template>
