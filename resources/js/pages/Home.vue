<!--
  pages/Home.vue — the Levels home page: progress bar + every module with its levels.
  Flow: URL "/" → router.js → this page → reads levels + progress from stores/lab.js (filled by GET /api/levels).
-->
<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { useLabStore } from '../stores/lab';
import ProgressStrip from '../components/ProgressStrip.vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseBadge from '../components/base/BaseBadge.vue';

const lab = useLabStore();

// Group the 100 levels under their module, e.g. { 1: [level1..level10], 2: [...] }
const levelsByModule = computed(() => Object.groupBy(lab.levels, (level) => level.module));

// First built level that is not done yet = "continue here"
const next = computed(() => lab.builtLevels.find((level) => !lab.isDone(level.number)));
const percent = computed(() => Math.round((lab.done.length / 100) * 100));
</script>

<template>
    <!-- Hero: gradient glow + dotted grid (bg-dots is our own @utility) -->
    <section class="card relative mb-10 overflow-hidden p-6 sm:p-10">
        <div class="bg-dots pointer-events-none absolute inset-0 [mask-image:radial-gradient(ellipse_at_top_right,black,transparent_70%)]"></div>
        <div class="pointer-events-none absolute -top-24 -right-24 size-72 rounded-full bg-brand-500/20 blur-3xl"></div>

        <div class="relative">
            <BaseBadge tone="brand">Laravel 12 · Vue 3.5 · Tailwind 4</BaseBadge>
            <h1 class="mt-4 text-3xl font-bold tracking-tight text-balance sm:text-4xl">
                Learn <span class="text-gradient">Vue 3 inside Laravel</span>, level by level
            </h1>
            <p class="mt-3 max-w-2xl text-pretty text-muted">
                Every level is one small idea with a live demo, the files it runs through, and a tiny challenge.
            </p>

            <div class="mt-8 max-w-xl">
                <div class="flex items-baseline justify-between text-sm">
                    <span class="font-medium" data-test="progress-text">{{ lab.done.length }} of 100 levels done</span>
                    <span class="text-muted">{{ percent }}% · {{ lab.builtLevels.length }} ready so far</span>
                </div>
                <ProgressStrip class="mt-2" />
            </div>

            <BaseButton v-if="next" :to="{ name: 'level', params: { number: next.number } }" size="lg" class="mt-8">
                Continue: Level {{ next.number }} · {{ next.title }}
            </BaseButton>
        </div>
    </section>

    <p v-if="!lab.loaded && !lab.error" class="text-muted">Loading levels…</p>

    <section v-for="module in lab.modules" :key="module.number" class="mb-10" :data-test="`module-${module.number}`">
        <div class="mb-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <h2 class="text-lg font-semibold tracking-tight">
                <span class="text-faint">Module {{ module.number }} ·</span> {{ module.title }}
            </h2>
            <span class="text-sm text-muted">levels {{ module.from }}–{{ module.to }}</span>
            <p class="w-full text-sm text-muted">{{ module.summary }}</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <template v-for="level in levelsByModule[module.number]" :key="level.number">
                <!-- group: hovering the card also changes the number circle (group-hover:) -->
                <RouterLink
                    v-if="level.built"
                    :to="{ name: 'level', params: { number: level.number } }"
                    class="group flex items-center gap-3 rounded-xl bg-surface p-3 shadow-xs ring-1 ring-line transition hover:-translate-y-0.5 hover:shadow-soft hover:ring-brand-500/50 focus-visible:outline-2 focus-visible:outline-brand-500"
                >
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-full text-sm font-bold transition"
                        :class="lab.isDone(level.number) ? 'bg-brand-500 text-white' : 'bg-subtle text-muted group-hover:bg-brand-100 group-hover:text-brand-800 dark:group-hover:bg-brand-500/20 dark:group-hover:text-brand-200'"
                    >
                        {{ lab.isDone(level.number) ? '✓' : level.number }}
                    </span>
                    <span class="text-sm leading-snug">{{ level.title }}</span>
                    <BaseBadge v-if="level.package" tone="sky" class="ml-auto shrink-0">pkg</BaseBadge>
                </RouterLink>

                <div v-else class="flex items-center gap-3 rounded-xl border border-dashed border-line p-3 text-faint">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-subtle text-sm">{{ level.number }}</span>
                    <span class="text-sm">{{ level.title }} <em class="not-italic">· soon</em></span>
                </div>
            </template>
        </div>
    </section>
</template>
