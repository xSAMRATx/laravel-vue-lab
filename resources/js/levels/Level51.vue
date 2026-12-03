<!--
  Level 51 — Policies and gates: who may edit a deal
  Flow (policy): PUT /api/owned-deals/{id} → OwnedDealController@update → Gate::authorize('update', $deal)
                 → DealPolicy@update: "is it yours, or may you edit any?" → no = 403, nothing changes.
  Flow (gate):   GET /api/lab-stats → Gate::authorize('see-lab-stats') → the closure in AppServiceProvider.
  The Edit buttons are shown for EVERY deal on purpose, so you can watch the server refuse.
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
const answers = ref({}); // { dealId: { ok: true/false, text } }
const stats = ref(null);

async function load() {
    answers.value = {};
    stats.value = null;
    deals.value = auth.isLoggedIn ? (await axios.get('/api/owned-deals')).data : [];
}
watch(() => auth.user?.id, load, { immediate: true }); // reload when you switch user

// Rename the deal: adds a "✎" so you can see that it changed. quiet = we show the 403 here ourselves.
async function edit(deal) {
    try {
        const title = deal.title.endsWith(' ✎') ? deal.title.slice(0, -2) : `${deal.title} ✎`;
        const { data } = await axios.put(`/api/owned-deals/${deal.id}`, { title, price: deal.price }, { quiet: true });
        deal.title = data.title;
        answers.value[deal.id] = { ok: true, text: '200 — saved' };
    } catch (e) {
        if (e.response?.status !== 403) throw e;
        answers.value[deal.id] = { ok: false, text: `403 — ${e.response.data.message}` };
    }
}

async function loadStats() {
    try {
        stats.value = { ok: true, data: (await axios.get('/api/lab-stats', { quiet: true })).data };
    } catch (e) {
        stats.value = { ok: false, data: `${e.response?.status} — ${e.response?.data?.message}` };
    }
}
</script>

<template>
    <DemoLogin />
    <p v-if="!auth.isLoggedIn" class="text-sm text-muted">Log in as someone above to see the deals.</p>

    <template v-else>
        <p class="text-sm font-semibold">Policy: DealPolicy@update</p>
        <ul class="mt-2 divide-y divide-line rounded-xl ring-1 ring-line" data-test="owned-deals">
            <li v-for="deal in deals" :key="deal.id" class="flex flex-wrap items-center gap-x-3 gap-y-2 p-3 text-sm" :data-test="`deal-${deal.owner.split(' ')[0].toLowerCase()}`">
                <span class="min-w-0 flex-1 font-medium break-words">{{ deal.title }}</span>
                <BaseBadge :tone="deal.mine ? 'brand' : 'slate'">{{ deal.mine ? 'yours' : deal.owner }}</BaseBadge>
                <BaseButton size="sm" variant="secondary" data-test="edit" @click="edit(deal)">Edit</BaseButton>
                <span
                    v-if="answers[deal.id]"
                    class="w-full text-xs font-semibold sm:w-auto"
                    :class="answers[deal.id].ok ? 'text-accent' : 'text-danger'"
                    data-test="edit-answer"
                >
                    {{ answers[deal.id].text }}
                </span>
            </li>
        </ul>

        <p class="mt-6 text-sm font-semibold">Gate: see-lab-stats (only emails ending in @lab.test)</p>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <BaseButton size="sm" variant="secondary" data-test="lab-stats" @click="loadStats">GET /api/lab-stats</BaseButton>
            <span v-if="stats" class="text-sm" :class="stats.ok ? 'text-accent' : 'text-danger'" data-test="stats-answer">
                {{ stats.ok ? `${stats.data.users} users · ${stats.data.deals} deals · ${stats.data.owned_deals} owned` : stats.data }}
            </span>
        </div>
        <p class="mt-2 text-xs text-muted">All three demo users pass this gate. An account you registered in level 46 (another email) gets 403.</p>
    </template>
</template>
