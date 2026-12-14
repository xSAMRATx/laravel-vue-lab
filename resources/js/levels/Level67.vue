<!--
  Level 67 — One-to-many: airline has many deals
  Flow: GET /api/airlines → AirlineController loads airlines WITH their deals (hasMany)
        → nested JSON: each airline carries a deals array → Vue groups the list by airline.
  The other direction is belongsTo: a deal knows its one airline (see the picker at the bottom).
-->
<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';
import BaseBadge from '../components/base/BaseBadge.vue';

const airlines = ref([]);
const openIds = ref(new Set()); // which airline cards are expanded
const pickedDealId = ref(null);

async function load() {
    const { data } = await axios.get('/api/airlines');
    airlines.value = data;
    // Open the first airline that has deals, so the nesting is visible at once.
    const first = data.find((a) => a.deals.length);
    if (first) openIds.value = new Set([first.id]);
    pickedDealId.value = first?.deals[0]?.id ?? null;
}

function toggle(id) {
    const next = new Set(openIds.value); // new Set so Vue notices the change
    next.has(id) ? next.delete(id) : next.add(id);
    openIds.value = next;
}

// Every deal with its airline name attached — for the belongsTo picker below.
const allDeals = computed(() =>
    airlines.value.flatMap((airline) => airline.deals.map((deal) => ({ ...deal, airlineName: airline.name }))),
);
const pickedDeal = computed(() => allDeals.value.find((d) => d.id === pickedDealId.value) ?? null);

onMounted(load);
</script>

<template>
    <div class="space-y-4">
        <p class="text-sm text-muted">
            One airline <strong>has many</strong> deals; each deal <strong>belongs to</strong> one airline
            (<code class="font-mono">deals.airline_id</code>). The JSON is nested the same way.
        </p>

        <div class="space-y-3">
            <section v-for="airline in airlines" :key="airline.id" class="card p-4" data-test="airline-card">
                <button
                    type="button"
                    class="flex w-full flex-wrap items-center gap-2 text-left"
                    data-test="airline-toggle"
                    :aria-expanded="openIds.has(airline.id)"
                    @click="toggle(airline.id)"
                >
                    <span class="font-semibold">{{ airline.name }}</span>
                    <span v-if="airline.country" class="text-sm text-muted">{{ airline.country }}</span>
                    <BaseBadge tone="brand">{{ airline.deals.length }} deal(s)</BaseBadge>
                    <span class="ml-auto text-sm text-muted">{{ openIds.has(airline.id) ? 'Hide deals' : 'Show deals' }}</span>
                </button>

                <ul v-if="openIds.has(airline.id)" class="mt-3 space-y-2" data-test="airline-deals">
                    <li v-for="deal in airline.deals" :key="deal.id" class="panel flex flex-wrap items-center gap-2" data-test="airline-deal">
                        <span>{{ deal.title }}</span>
                        <span class="text-sm text-muted">{{ deal.price_label }}</span>
                        <BaseBadge v-if="!deal.active" tone="amber">inactive</BaseBadge>
                    </li>
                    <li v-if="!airline.deals.length" class="text-sm text-muted">No deals yet — give it one in level 69.</li>
                </ul>
            </section>
        </div>

        <div class="panel space-y-2">
            <label for="level67-deal" class="label">The other direction: pick a deal, see its airline ($deal-&gt;airline)</label>
            <select id="level67-deal" v-model="pickedDealId" class="input w-full" data-test="deal-picker">
                <option v-for="deal in allDeals" :key="deal.id" :value="deal.id">{{ deal.title }}</option>
            </select>
            <p v-if="pickedDeal" class="text-sm" data-test="deal-airline">
                <strong>{{ pickedDeal.title }}</strong> belongs to <BaseBadge tone="sky">{{ pickedDeal.airlineName }}</BaseBadge>
            </p>
        </div>
    </div>
</template>
