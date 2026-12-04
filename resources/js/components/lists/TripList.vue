<!--
  components/lists/TripList.vue — shows a list of trips (module 7, levels 56–61).
  Flow: a level loads trips from the API → passes them in as the "trips" prop → this component only draws them.
  Rows wrap on small screens instead of becoming a wide table (title on its own line, details below), so a phone never scrolls sideways.
-->
<script setup>
import BaseBadge from '../base/BaseBadge.vue';

const { trips, loading = false } = defineProps({
    trips: { type: Array, required: true },
    loading: Boolean, // true = fade the old rows while the next page loads
});
</script>

<template>
    <ul class="divide-y divide-line transition-opacity" :class="{ 'opacity-50': loading }" data-test="trip-list" :aria-busy="loading">
        <li v-for="trip in trips" :key="trip.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2" data-test="trip-row">
            <span class="w-full font-medium sm:w-auto sm:min-w-0 sm:flex-1" :class="{ 'text-muted line-through decoration-1': !trip.active }">{{ trip.title }}</span>
            <span class="text-sm text-muted">{{ trip.airline }}</span>
            <span class="text-sm text-muted">{{ trip.nights }} nights · {{ trip.departs_on }}</span>
            <span class="font-mono text-sm" data-test="trip-price">{{ trip.price_label }}</span>
            <BaseBadge v-if="!trip.active" tone="slate">inactive</BaseBadge>
        </li>
    </ul>
    <p v-if="!loading && trips.length === 0" class="panel text-center text-muted" data-test="no-results">
        No trips match.
        <span class="block text-xs">Nothing at all, even without filters? Run <code class="kbd">php artisan db:seed --class=ListLabSeeder</code></span>
    </p>
</template>
