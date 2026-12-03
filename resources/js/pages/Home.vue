<!--
  pages/Home.vue — the Levels home page: progress bar + every module with its levels.
  Flow: URL "/" → router.js → this page → reads levels + progress from stores/lab.js (filled by GET /api/levels).
-->
<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { useLabStore } from '../stores/lab';
import ProgressStrip from '../components/ProgressStrip.vue';

const lab = useLabStore();

// Group the 100 levels under their module, e.g. { 1: [level1..level8], 2: [...] }
const levelsByModule = computed(() => {
    const groups = {};
    for (const level of lab.levels) {
        (groups[level.module] ??= []).push(level);
    }
    return groups;
});

// First built level that is not done yet = "continue here"
const next = computed(() => lab.builtLevels.find((level) => !lab.isDone(level.number)));
</script>

<template>
    <section class="mb-8 rounded-2xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-bold">Learn Vue 3 inside Laravel, level by level</h1>
        <p class="mt-1 text-slate-600">
            Every level is one small idea with a live demo, the files it runs through, and a tiny challenge.
        </p>

        <div class="mt-5">
            <div class="flex justify-between text-sm">
                <span data-test="progress-text">{{ lab.done.length }} of 100 levels done</span>
                <span class="text-slate-500">{{ lab.builtLevels.length }} levels ready so far</span>
            </div>
            <ProgressStrip class="mt-2" />
        </div>

        <RouterLink
            v-if="next"
            :to="{ name: 'level', params: { number: next.number } }"
            class="mt-5 inline-block rounded-lg bg-emerald-600 px-4 py-2 font-medium text-white hover:bg-emerald-700"
        >
            Continue: Level {{ next.number }} · {{ next.title }}
        </RouterLink>
    </section>

    <p v-if="!lab.loaded && !lab.error" class="text-slate-500">Loading levels…</p>

    <section v-for="module in lab.modules" :key="module.number" class="mb-6" :data-test="`module-${module.number}`">
        <h2 class="font-semibold">
            Module {{ module.number }} · {{ module.title }}
            <span class="text-sm font-normal text-slate-500">(levels {{ module.from }}–{{ module.to }})</span>
        </h2>
        <p class="text-sm text-slate-500">{{ module.summary }}</p>

        <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <template v-for="level in levelsByModule[module.number]" :key="level.number">
                <RouterLink
                    v-if="level.built"
                    :to="{ name: 'level', params: { number: level.number } }"
                    class="flex items-center gap-3 rounded-lg border bg-white p-3 hover:border-emerald-500"
                    :class="lab.isDone(level.number) ? 'border-emerald-300' : 'border-slate-200'"
                >
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                        :class="lab.isDone(level.number) ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-600'"
                    >
                        {{ lab.isDone(level.number) ? '✓' : level.number }}
                    </span>
                    <span class="text-sm">{{ level.title }}</span>
                    <span v-if="level.package" class="ml-auto rounded bg-sky-100 px-1.5 text-xs text-sky-800">pkg</span>
                </RouterLink>

                <div v-else class="flex items-center gap-3 rounded-lg border border-dashed border-slate-200 p-3 text-slate-400">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-50 text-sm">{{ level.number }}</span>
                    <span class="text-sm">{{ level.title }} <em class="not-italic">· soon</em></span>
                </div>
            </template>
        </div>
    </section>
</template>
