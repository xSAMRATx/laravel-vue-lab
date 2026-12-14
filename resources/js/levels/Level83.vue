<!--
  Level 83 — Cache a slow query and clear it when data changes
  Flow: button → GET /api/cache-lab/stats → Cache::remember (app/Support/DealStats.php).
  First load is a MISS: the "slow" aggregate runs (~400ms pretend sleep) and is
  stored for 60s. Next loads are HITs: same numbers, a few ms. Create/edit/delete
  any deal (even in another level) and Deal::booted forgets the key — next load
  is a miss with fresh numbers. The database cache store on SQLite is enough.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';

const result = ref(null);
const note = ref('');
const busy = ref(false);

async function load() {
    busy.value = true;
    try {
        const { data } = await axios.get('/api/cache-lab/stats');
        result.value = data;
        note.value = data.cached
            ? 'Cache HIT — queries skipped, same computed_at as before.'
            : 'Cache MISS — the slow aggregate ran and was stored for 60 seconds.';
    } finally {
        busy.value = false;
    }
}

async function clear() {
    const { data } = await axios.delete('/api/cache-lab/stats');
    note.value = data.message;
}

async function createDeal() {
    // Any deal change forgets the cache (Deal::booted) — watch the next load.
    await axios.post('/api/deals', { title: `Cache demo deal ${new Date().toLocaleTimeString()}`, price: 7777 });
    note.value = 'Deal created — that save forgot the cache key. Load again: miss, total +1.';
}
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4">
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary" data-test="cache-load" :disabled="busy" @click="load">
                    Load deal stats
                </button>
                <button type="button" class="btn btn-secondary" data-test="cache-clear" @click="clear">Clear cache</button>
                <button type="button" class="btn btn-secondary" data-test="cache-create-deal" @click="createDeal">
                    Create a deal (invalidates)
                </button>
            </div>
            <p v-if="note" class="text-sm text-muted" data-test="cache-note">{{ note }}</p>

            <div v-if="result" class="space-y-2">
                <p class="text-sm">
                    <span class="badge" :class="result.cached ? 'badge-brand' : 'badge-amber'" data-test="cache-state">
                        {{ result.cached ? 'HIT' : 'MISS' }}
                    </span>
                    <span class="ml-2" data-test="cache-ms">took {{ result.ms }} ms</span>
                    <span class="ml-2 text-muted">store: {{ result.store }} · key: {{ result.key }} · TTL {{ result.ttl_seconds }}s</span>
                </p>
                <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-5" data-test="cache-stats">
                    <div class="panel"><dt class="text-muted">Deals</dt><dd class="text-lg font-semibold" data-test="cache-total">{{ result.stats.total }}</dd></div>
                    <div class="panel"><dt class="text-muted">Active</dt><dd class="text-lg font-semibold">{{ result.stats.active }}</dd></div>
                    <div class="panel"><dt class="text-muted">Average</dt><dd class="text-lg font-semibold">৳{{ result.stats.average_price.toLocaleString() }}</dd></div>
                    <div class="panel"><dt class="text-muted">Cheapest</dt><dd class="text-lg font-semibold">৳{{ result.stats.cheapest?.toLocaleString() }}</dd></div>
                    <div class="panel"><dt class="text-muted">Priciest</dt><dd class="text-lg font-semibold">৳{{ result.stats.priciest?.toLocaleString() }}</dd></div>
                </dl>
                <p class="text-xs text-muted">Computed at {{ new Date(result.stats.computed_at).toLocaleTimeString() }} — on a HIT this time does not change.</p>
            </div>
            <p v-else class="text-sm text-muted">Load once (slow miss), load again (fast hit), then create a deal and load a third time.</p>
        </div>
    </div>
</template>
