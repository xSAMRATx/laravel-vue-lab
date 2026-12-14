<!--
  Level 71 — Counts with withCount
  Flow: GET /api/relationship-counts?direction=desc → Airline::withCount('deals') adds a
        deals_count column in SQL (no deals are loaded) → orderBy('deals_count') sorts by it.
  Counting in PHP ($airline->deals->count()) would load every deal first — withCount does not.
-->
<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';
import BaseBadge from '../components/base/BaseBadge.vue';

const direction = ref('desc');
const airlines = ref([]);
const tags = ref([]);

async function load() {
    const { data } = await axios.get('/api/relationship-counts', { params: { direction: direction.value } });
    airlines.value = data.airlines;
    tags.value = data.tags;
}

function setDirection(next) {
    direction.value = next;
    load();
}

// For the little bars: each count as a share of the biggest one in its list.
const maxAirline = computed(() => Math.max(1, ...airlines.value.map((a) => a.deals_count)));
const maxTag = computed(() => Math.max(1, ...tags.value.map((t) => t.deals_count)));

onMounted(load);
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-muted">Sort by deals_count:</span>
            <button
                type="button"
                class="btn btn-sm"
                :class="direction === 'desc' ? 'btn-primary' : 'btn-secondary'"
                data-test="counts-desc"
                @click="setDirection('desc')"
            >
                Most first
            </button>
            <button
                type="button"
                class="btn btn-sm"
                :class="direction === 'asc' ? 'btn-primary' : 'btn-secondary'"
                data-test="counts-asc"
                @click="setDirection('asc')"
            >
                Fewest first
            </button>
            <code class="font-mono text-xs text-muted">-&gt;withCount('deals')-&gt;orderBy('deals_count', '{{ direction }}')</code>
        </div>

        <div class="grid gap-3 md:grid-cols-2">
            <section class="card space-y-2 p-4">
                <h3 class="font-semibold">Airlines by deal count</h3>
                <ul class="space-y-2">
                    <li v-for="airline in airlines" :key="airline.id" data-test="count-airline">
                        <div class="flex items-center gap-2 text-sm">
                            <span class="font-medium">{{ airline.name }}</span>
                            <BaseBadge tone="brand" data-test="count-airline-value">{{ airline.deals_count }}</BaseBadge>
                        </div>
                        <!-- Dynamic width: the one place a bound style is unavoidable (a % from data). -->
                        <div class="mt-1 h-2 rounded-full bg-subtle">
                            <div class="h-2 rounded-full bg-brand-500" :style="{ width: `${(airline.deals_count / maxAirline) * 100}%` }"></div>
                        </div>
                    </li>
                </ul>
            </section>

            <section class="card space-y-2 p-4">
                <h3 class="font-semibold">Tags by deal count</h3>
                <ul class="space-y-2">
                    <li v-for="tag in tags" :key="tag.id" data-test="count-tag">
                        <div class="flex items-center gap-2 text-sm">
                            <span class="font-medium">{{ tag.name }}</span>
                            <BaseBadge tone="sky" data-test="count-tag-value">{{ tag.deals_count }}</BaseBadge>
                        </div>
                        <!-- Dynamic width: same reason as the airline bars above. -->
                        <div class="mt-1 h-2 rounded-full bg-subtle">
                            <div class="h-2 rounded-full bg-sky-500" :style="{ width: `${(tag.deals_count / maxTag) * 100}%` }"></div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>

        <p class="text-sm text-muted">
            The JSON has <code class="font-mono">deals_count</code> but no <code class="font-mono">deals</code> array:
            SQL counted, PHP never loaded the rows. Add a deal in level 69 and watch a count grow.
        </p>
    </div>
</template>
