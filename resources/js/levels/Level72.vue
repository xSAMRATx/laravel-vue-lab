<!--
  Level 72 — Package: vuedraggable — drag to reorder, save the order
  Install: npm install vuedraggable@next   (the Vue 3 build; plain "vuedraggable" is Vue 2!)
  Flow: GET /api/deal-order → drag a row (or use ↑ ↓) → PUT /api/deal-order {ids: […]}
        → Laravel writes deals.sort_order = 1, 2, 3… → reload and the order is still there.
  vuedraggable wraps SortableJS: v-model is the list, item-key tells rows apart,
  handle limits dragging to the grip, and @end fires when you drop.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import draggable from 'vuedraggable';
import BaseBadge from '../components/base/BaseBadge.vue';

const deals = ref([]);
const status = ref('');

async function load() {
    const { data } = await axios.get('/api/deal-order');
    deals.value = data;
}

async function save() {
    status.value = 'Saving order…';
    const { data } = await axios.put('/api/deal-order', { ids: deals.value.map((deal) => deal.id) });
    deals.value = data; // the server's copy, with the new sort_order values
    status.value = 'Order saved. Reload the page — it stays.';
}

// The ↑ ↓ buttons do the same job without dragging (keyboard-friendly, and testable).
function move(index, step) {
    const target = index + step;
    if (target < 0 || target >= deals.value.length) return;
    const next = [...deals.value];
    [next[index], next[target]] = [next[target], next[index]];
    deals.value = next;
    save();
}

onMounted(load);
</script>

<template>
    <div class="space-y-4">
        <p class="text-sm text-muted">
            Drag a row by its grip, or use the arrows. Every change saves
            <code class="font-mono">sort_order</code> in the database.
        </p>

        <draggable v-model="deals" item-key="id" handle=".drag-handle" animation="200" class="space-y-2" data-test="order-list" @end="save">
            <template #item="{ element: deal, index }">
                <div class="panel flex flex-wrap items-center gap-2" data-test="order-item">
                    <span class="drag-handle cursor-grab select-none text-muted" title="Drag to reorder" aria-hidden="true">⠿</span>
                    <BaseBadge tone="slate">#{{ deal.sort_order || '—' }}</BaseBadge>
                    <span data-test="order-title">{{ deal.title }}</span>
                    <span class="text-sm text-muted">{{ deal.price_label }}</span>
                    <BaseBadge v-if="deal.airline" tone="sky">{{ deal.airline.name }}</BaseBadge>
                    <span class="ml-auto flex gap-1">
                        <button type="button" class="btn btn-secondary btn-sm" data-test="move-up" :disabled="index === 0" @click="move(index, -1)">↑</button>
                        <button
                            type="button"
                            class="btn btn-secondary btn-sm"
                            data-test="move-down"
                            :disabled="index === deals.length - 1"
                            @click="move(index, 1)"
                        >
                            ↓
                        </button>
                    </span>
                </div>
            </template>
        </draggable>

        <div class="flex flex-wrap items-center gap-3">
            <button type="button" class="btn btn-secondary" data-test="order-reload" @click="load">Reload from server</button>
            <p v-if="status" class="text-sm text-muted" data-test="order-status">{{ status }}</p>
        </div>
    </div>
</template>
