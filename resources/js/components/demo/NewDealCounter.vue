<!--
  components/demo/NewDealCounter.vue — the SAME counter as old/OldDealCounter.vue, written the modern way (level 44).
  No `this`: just variables and functions, grouped by what they do.
-->
<script setup>
import { computed, onMounted, ref, useTemplateRef, watch } from 'vue';

const { start = 0 } = defineProps({ start: Number }); // Vue 3.5 reactive destructure
const emit = defineEmits({ booked: (value) => typeof value === 'number' });

const count = ref(start);
const log = ref(['setup: runs once, top to bottom (= old created)']);
const label = computed(() => `${count.value} seats`);
const btn = useTemplateRef('btn');

watch(count, (value) => {
    if (value === 5) emit('booked', value);
});

onMounted(() => log.value.push(`onMounted: DOM ready, btn is a <${btn.value.tagName.toLowerCase()}>`));

function add() {
    count.value++;
}
</script>

<template>
    <div class="rounded-xl bg-surface p-4 ring-1 ring-brand-500/40">
        <p class="text-xs font-semibold tracking-wide text-accent uppercase">New · &lt;script setup&gt;</p>
        <p class="mt-2 text-2xl font-bold tabular-nums" data-test="new-count">{{ label }}</p>
        <button ref="btn" type="button" class="btn btn-primary btn-sm mt-2" data-test="new-add" @click="add">+ 1 seat</button>
        <ol class="mt-3 space-y-0.5 font-mono text-xs text-muted">
            <li v-for="line in log" :key="line">{{ line }}</li>
        </ol>
    </div>
</template>
