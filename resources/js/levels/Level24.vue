<!--
  Level 24 — Query strings: keep UI state in the URL (?tab=bags)
  route.query reads ?tab=… ; router.replace changes it. Reload the page or share the link — the same tab opens.
-->
<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();

const tabs = { flight: 'Flight times and airline', bags: '2 bags of 23 kg included', refund: 'Refund up to 7 days before' };

// The URL is the "source of truth": no ref needed, just read the query
const active = computed(() => (tabs[route.query.tab] ? route.query.tab : 'flight'));

function open(tab) {
    // replace (not push) = don't add a Back-button step for every tab click
    router.replace({ query: { ...route.query, tab } });
}
</script>

<template>
    <div class="flex gap-2">
        <button
            v-for="(text, tab) in tabs"
            :key="tab"
            type="button"
            :data-test="`tab-${tab}`"
            class="rounded px-3 py-1 capitalize"
            :class="active === tab ? 'bg-emerald-600 text-white' : 'bg-slate-200'"
            @click="open(tab)"
        >
            {{ tab }}
        </button>
    </div>
    <p class="mt-3 rounded bg-slate-100 p-3" data-test="tab-text">{{ tabs[active] }}</p>
    <p class="mt-2 text-sm text-slate-500">URL now: <span class="font-mono">{{ route.fullPath }}</span></p>
</template>
