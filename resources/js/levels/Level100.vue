<!--
  Level 100 — Final project: build a feature end to end 🎉
  The worked example is a deal wishlist, built with only earlier levels:
  migration (deal_favourites, unique deal_id, cascade delete) → model +
  relationship (67) → validation 422 (14) → API Resource (17) → this Vue
  page with axios (11) → PHPUnit tests (92-94) + a Playwright flow (99).
  Like progress it is one shared lab list, no login needed. YOUR variant
  (checklist at the bottom) adds the user_id and makes it truly yours.
-->
<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';

const deals = ref([]);
const favourites = ref([]);
const note = ref('');
const busy = ref(false);
const message = ref('');

// Which deal ids are saved right now — a Set makes the button label O(1).
const savedIds = computed(() => new Set(favourites.value.map((f) => f.deal.id)));

async function load() {
    const [dealsRes, favouritesRes] = await Promise.all([
        axios.get('/api/deals'),
        axios.get('/api/favourites'),
    ]);
    deals.value = dealsRes.data.slice(0, 8); // keep the demo list short
    favourites.value = favouritesRes.data;
}

async function toggle(deal) {
    busy.value = true;
    message.value = '';
    try {
        if (savedIds.value.has(deal.id)) {
            await axios.delete(`/api/favourites/${deal.id}`);
            message.value = `Removed "${deal.title}" from your wishlist.`;
        } else {
            // The note input applies to the next deal you save.
            await axios.post('/api/favourites', { deal_id: deal.id, note: note.value || null });
            message.value = `Saved "${deal.title}" to your wishlist.`;
            note.value = '';
        }
        await load(); // simplest honest refresh: ask Laravel what is true now
    } finally {
        busy.value = false;
    }
}

// The checklist for building YOUR variant (tick as you go, like module 12).
const steps = [
    'Pick your feature: trip notes, price alerts, saved searches… one small thing.',
    'Migration first: table, foreign keys, unique rules, cascade deletes. Run php artisan migrate.',
    'Model + relationship both ways (belongsTo / hasMany), $fillable set.',
    'Routes in routes/api.php, then a thin controller: validate (422), query, Resource out.',
    'Decide ownership: add user_id, scope every query to $request->user(), policy for 403s.',
    'Vue page: load with axios, loading + empty + error states, data-test on every control.',
    'Tests before you call it done: PHPUnit happy path + 422 + 403, one Vitest, one Playwright flow.',
    'composer analyse clean, php artisan test green, npm run test:unit green. Then ship it.',
];
const checked = ref(steps.map(() => false));
const doneCount = computed(() => checked.value.filter(Boolean).length);

onMounted(load);
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4 text-sm" data-test="wishlist-demo">
            <p>
                <span class="badge badge-brand">Worked example</span>
                A <strong>deal wishlist</strong>, end to end: migration → model → API → this page → tests.
                Save a deal, reload, it is still here. That is the whole lab in one feature.
            </p>
            <label class="block">
                <span class="text-muted">Note for the next deal you save (optional, max 120 characters)</span>
                <input
                    v-model="note"
                    type="text"
                    maxlength="120"
                    class="input mt-1 w-full"
                    placeholder="Book before Eid"
                    data-test="wishlist-note"
                />
            </label>
            <p v-if="message" class="text-muted" data-test="wishlist-message">{{ message }}</p>

            <ul class="space-y-2" data-test="wishlist-deals">
                <li v-for="deal in deals" :key="deal.id" class="panel flex flex-wrap items-center gap-3">
                    <span class="min-w-0 flex-1">
                        <span class="font-medium">{{ deal.title }}</span>
                        <span class="text-muted"> · {{ deal.price_label }}</span>
                    </span>
                    <button
                        type="button"
                        class="btn btn-sm"
                        :class="savedIds.has(deal.id) ? 'btn-secondary' : 'btn-primary'"
                        :disabled="busy"
                        :data-test="savedIds.has(deal.id) ? 'wishlist-remove' : 'wishlist-add'"
                        @click="toggle(deal)"
                    >
                        {{ savedIds.has(deal.id) ? '♥ Saved — remove' : '♡ Save to wishlist' }}
                    </button>
                </li>
            </ul>
        </div>

        <div class="card space-y-2 p-4 text-sm">
            <h3 class="font-semibold">Your wishlist ({{ favourites.length }})</h3>
            <p v-if="favourites.length === 0" class="text-muted" data-test="wishlist-empty">
                Nothing saved yet — tap “Save to wishlist” above.
            </p>
            <ul v-else class="space-y-1" data-test="wishlist-list">
                <li v-for="favourite in favourites" :key="favourite.id">
                    ♥ {{ favourite.deal.title }}
                    <span class="text-muted">· {{ favourite.deal.price_label }}</span>
                    <span v-if="favourite.note" class="text-muted">— “{{ favourite.note }}”</span>
                </li>
            </ul>
        </div>

        <div class="card space-y-2 p-4 text-sm">
            <h3 class="font-semibold">
                Now build your own variant
                <span class="text-muted" data-test="final-progress">({{ doneCount }} of {{ steps.length }})</span>
            </h3>
            <p class="text-muted">
                Copy the wishlist's shape, change the idea. The order below is the order that hurts least:
                database first, tests before “done”.
            </p>
            <label v-for="(step, i) in steps" :key="step" class="flex items-start gap-2">
                <input v-model="checked[i]" type="checkbox" class="mt-1" :data-test="`final-check-${i}`" />
                <span :class="{ 'text-muted line-through': checked[i] }">{{ step }}</span>
            </label>
            <p v-if="doneCount === steps.length" class="font-semibold" data-test="final-done">
                🎉 That is a shipped feature. 100 levels, done — now go build the real thing.
            </p>
        </div>
    </div>
</template>
