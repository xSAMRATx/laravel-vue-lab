<!--
  Level 10 — Package: Day.js (dates made easy)
  Solves: formatting dates, "3 hours ago", adding days, comparing dates — the built-in Date object is clumsy.
  Install: npm install dayjs   (2 KB; plugins add extra features only when you need them)
-->
<script setup>
import { computed, ref } from 'vue';
import dayjs from 'dayjs';
import relativeTime from 'dayjs/plugin/relativeTime';

dayjs.extend(relativeTime); // turns on .fromNow() / .to()

const travelDate = ref(dayjs().add(10, 'day').format('YYYY-MM-DD')); // default: 10 days from today

const travel = computed(() => dayjs(travelDate.value));
const daysLeft = computed(() => travel.value.diff(dayjs().startOf('day'), 'day'));
const returnDate = computed(() => travel.value.add(7, 'day'));

// Laravel sends dates like "2026-12-03T09:45:52+00:00" (see DealResource) — Day.js reads them directly
const createdAt = '2026-12-01T08:30:00+06:00';
</script>

<template>
    <label class="block text-sm">Travel date
        <input v-model="travelDate" type="date" data-test="travel-date" class="mt-1 block rounded border px-2 py-1" />
    </label>

    <ul class="mt-3 space-y-1 text-sm">
        <li>Nice format: <strong data-test="nice-date">{{ travel.format('dddd, D MMMM YYYY') }}</strong></li>
        <li>Days left: <strong data-test="days-left">{{ daysLeft }}</strong> ({{ travel.fromNow() }})</li>
        <li>Return after 7 days: {{ returnDate.format('D MMM') }}</li>
        <li>A Laravel timestamp "{{ createdAt }}" → {{ dayjs(createdAt).format('D MMM YYYY, h:mm A') }} · {{ dayjs(createdAt).fromNow() }}</li>
    </ul>
</template>
