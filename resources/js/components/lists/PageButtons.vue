<!--
  components/lists/PageButtons.vue — « Prev · 1 2 3 … · Next » buttons built from Laravel's pagination "meta" (levels 56, 58–61).
  Flow: the API answers { data: [...], meta: { current_page, last_page, from, to, total } }
        → the level passes meta in → a click emits "go" with a page number → the level loads that page.
-->
<script setup>
import { computed } from 'vue';

const { meta } = defineProps({
    meta: { type: Object, required: true },
});
const emit = defineEmits({ go: (page) => Number.isInteger(page) }); // declared event + a small payload check

// Show at most 5 numbers around the current page: 3 4 [5] 6 7
const pages = computed(() => {
    const first = Math.max(1, Math.min(meta.current_page - 2, meta.last_page - 4));
    const last = Math.min(meta.last_page, first + 4);
    return Array.from({ length: last - first + 1 }, (_, i) => first + i);
});
</script>

<template>
    <nav v-if="meta.last_page > 1" class="flex flex-wrap items-center gap-1.5" aria-label="Pages" data-test="pager">
        <button type="button" class="btn btn-secondary btn-sm" :disabled="meta.current_page === 1" @click="emit('go', meta.current_page - 1)">‹ Prev</button>
        <button
            v-for="page in pages"
            :key="page"
            type="button"
            class="btn btn-sm min-w-8"
            :class="page === meta.current_page ? 'btn-primary' : 'btn-ghost'"
            :aria-current="page === meta.current_page ? 'page' : undefined"
            :data-test="`page-${page}`"
            @click="emit('go', page)"
        >
            {{ page }}
        </button>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="meta.current_page === meta.last_page" data-test="next-page" @click="emit('go', meta.current_page + 1)">Next ›</button>
    </nav>
    <p class="mt-2 text-sm text-muted" data-test="page-info">
        <template v-if="meta.total">Showing {{ meta.from }}–{{ meta.to }} of {{ meta.total }} · page {{ meta.current_page }} of {{ meta.last_page }}</template>
        <template v-else>0 results</template>
    </p>
</template>
