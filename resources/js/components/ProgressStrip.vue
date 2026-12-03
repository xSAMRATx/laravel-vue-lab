<!--
  components/ProgressStrip.vue — the progress bar: 100 thin cells, one per level.
  Green = done, light = ready to learn, dim = coming soon. Reads stores/lab.js, so it updates the moment you press "Mark done".
-->
<script setup>
import { useLabStore } from '../stores/lab';

const { height = 'h-3' } = defineProps({
    height: String, // pass a Tailwind height class, e.g. "h-2"
});

const lab = useLabStore();

function cellClass(level) {
    if (lab.isDone(level.number)) return 'bg-linear-to-b from-brand-400 to-brand-600';
    return level.built ? 'bg-surface' : 'bg-line';
}
</script>

<template>
    <div class="flex gap-px overflow-hidden rounded-full bg-line ring-1 ring-line" :class="height" data-test="progress-strip">
        <span v-for="level in lab.levels" :key="level.number" class="flex-1 transition-colors" :class="cellClass(level)" :title="`Level ${level.number}`"></span>
    </div>
</template>
