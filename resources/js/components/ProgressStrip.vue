<!--
  components/ProgressStrip.vue — the progress bar: 100 thin cells, one per level.
  Green = done, white = ready to learn, grey = coming soon. Reads stores/lab.js, so it updates the moment you press "Mark done".
-->
<script setup>
import { useLabStore } from '../stores/lab';

defineProps({
    height: { type: String, default: 'h-3' }, // pass a Tailwind height class, e.g. "h-2"
});

const lab = useLabStore();

function cellClass(level) {
    if (lab.isDone(level.number)) return 'bg-emerald-500';
    return level.built ? 'bg-white' : 'bg-slate-200';
}
</script>

<template>
    <div class="flex gap-px overflow-hidden rounded-full border border-slate-200 bg-slate-200" :class="height" data-test="progress-strip">
        <span v-for="level in lab.levels" :key="level.number" class="flex-1" :class="cellClass(level)" :title="`Level ${level.number}`"></span>
    </div>
</template>
