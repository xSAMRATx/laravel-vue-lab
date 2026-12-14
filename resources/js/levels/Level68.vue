<!--
  Level 68 — Eager loading with ->with() (check with Flow Tracer)
  Flow: both buttons call GET /api/eager-loading-demo?mode=lazy|eager. The controller runs
        the SAME data two ways and counts the real SQL queries (DB query log) for each.
  Lazy = 1 query for airlines + 1 per airline for its deals (the "N+1" problem).
  Eager = with('deals') loads every deal in ONE extra query, however many airlines there are.
  Hold Alt and click a button: Flow Tracer shows the queries. Debugbar (level 20) shows them too.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import BaseBadge from '../components/base/BaseBadge.vue';

const lazy = ref(null);
const eager = ref(null);
const busy = ref('');

async function run(mode) {
    busy.value = mode;
    const { data } = await axios.get('/api/eager-loading-demo', { params: { mode } });
    if (mode === 'lazy') lazy.value = data;
    else eager.value = data;
    busy.value = '';
}

onMounted(async () => {
    await run('lazy');
    await run('eager');
});
</script>

<template>
    <div class="space-y-4">
        <p class="text-sm text-muted">
            Same page, same data — only the queries differ. Hold <kbd class="kbd">Alt</kbd> and click a button
            to see every query in Flow Tracer, or watch the Debugbar count.
        </p>

        <div class="grid gap-3 md:grid-cols-2">
            <section class="card space-y-3 p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-semibold">Lazy loading (N+1)</h3>
                    <BaseBadge v-if="lazy" tone="red" data-test="lazy-count">{{ lazy.query_count }} queries</BaseBadge>
                </div>
                <code class="block font-mono text-xs text-muted">Airline::all() then $airline-&gt;deals in a loop</code>
                <button type="button" class="btn btn-secondary btn-sm" data-test="run-lazy" :disabled="busy === 'lazy'" @click="run('lazy')">
                    Run lazy again
                </button>
                <ul v-if="lazy" class="space-y-1 text-sm" data-test="lazy-result">
                    <li v-for="airline in lazy.airlines" :key="airline.name">
                        <strong>{{ airline.name }}</strong>
                        <span class="text-muted"> — {{ airline.deals.length }} deal(s)</span>
                    </li>
                </ul>
                <p v-if="lazy" class="text-sm text-muted">
                    1 query for {{ lazy.airlines_count }} airlines + {{ lazy.airlines_count }} more, one per airline.
                    Add 100 airlines and this page runs 101 queries.
                </p>
            </section>

            <section class="card space-y-3 p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-semibold">Eager loading with()</h3>
                    <BaseBadge v-if="eager" tone="brand" data-test="eager-count">{{ eager.query_count }} queries</BaseBadge>
                </div>
                <code class="block font-mono text-xs text-muted">Airline::with('deals')-&gt;get()</code>
                <button type="button" class="btn btn-primary btn-sm" data-test="run-eager" :disabled="busy === 'eager'" @click="run('eager')">
                    Run eager again
                </button>
                <ul v-if="eager" class="space-y-1 text-sm" data-test="eager-result">
                    <li v-for="airline in eager.airlines" :key="airline.name">
                        <strong>{{ airline.name }}</strong>
                        <span class="text-muted"> — {{ airline.deals.length }} deal(s)</span>
                    </li>
                </ul>
                <p v-if="eager" class="text-sm text-muted">
                    Always 2 queries: one for the airlines, one for ALL their deals
                    (<code class="font-mono">WHERE airline_id IN (…)</code>). Eloquent matches them up in PHP.
                </p>
            </section>
        </div>
    </div>
</template>
