<!--
  pages/LevelPage.vue — one level: goal, live demo, "How this works", the demo's code, a challenge and "Mark done".
  Flow: URL /levels/7 → router.js → this page → route.params.number = '7'
        → level info from stores/lab.js (GET /api/levels) → demo component resources/js/levels/Level07.vue.
-->
<script setup>
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { useLabStore } from '../stores/lab';
import HowItWorks from '../components/HowItWorks.vue';
import CodeBlock from '../components/CodeBlock.vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseCard from '../components/base/BaseCard.vue';
import BaseBadge from '../components/base/BaseBadge.vue';

const route = useRoute();
const lab = useLabStore();

// Vite finds every demo file at build time. We get a "loader" function per file (loaded only when needed)…
const demos = import.meta.glob('../levels/Level*.vue');
// …and the same files as plain text (?raw), so the page can show the demo's own source code.
const sources = import.meta.glob('../levels/Level*.vue', { query: '?raw', import: 'default' });

const number = computed(() => Number(route.params.number));
const level = computed(() => lab.level(number.value));
const fileName = computed(() => `../levels/Level${String(number.value).padStart(2, '0')}.vue`);

// The demo component for this level (async = downloaded the first time you open the level).
const demo = computed(() => (demos[fileName.value] ? defineAsyncComponent(demos[fileName.value]) : null));

// Load the demo's source text when the "Show the full demo code" box is opened.
const source = ref('');
async function loadSource(event) {
    if (event.target.open && sources[fileName.value]) {
        source.value = await sources[fileName.value]();
    }
}
watch(number, () => (source.value = '')); // new level → forget the old level's code

// Previous / next built level for the buttons at the bottom
const previous = computed(() => [...lab.builtLevels].reverse().find((l) => l.number < number.value));
const next = computed(() => lab.builtLevels.find((l) => l.number > number.value));

const saving = ref(false);
async function toggleDone() {
    saving.value = true;
    try {
        lab.isDone(number.value) ? await lab.undo(number.value) : await lab.markDone(number.value);
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <p v-if="!lab.loaded && !lab.error" class="text-muted">Loading…</p>

    <div v-else-if="!level || !level.built" class="card p-10 text-center">
        <h1 class="text-xl font-semibold">Level {{ number }} {{ level ? `· ${level.title}` : '' }}</h1>
        <p class="mt-1 text-muted">This level isn't built yet. It's on the roadmap.</p>
        <BaseButton :to="{ name: 'home' }" variant="secondary" class="mt-6">Back to all levels</BaseButton>
    </div>

    <!-- :key makes Vue rebuild the page when you go from /levels/3 to /levels/4 -->
    <article v-else :key="number" class="animate-fade-in space-y-6">
        <header>
            <nav class="flex flex-wrap items-center gap-2 text-sm text-muted">
                <RouterLink to="/" class="link">Levels</RouterLink>
                <span aria-hidden="true">/</span>
                <span>Module {{ level.module }}</span>
                <span aria-hidden="true">/</span>
                <span>Level {{ level.number }} of 100</span>
                <BaseBadge v-if="lab.isDone(number)" tone="brand">✓ done</BaseBadge>
            </nav>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-balance sm:text-3xl" data-test="level-title">{{ level.title }}</h1>
            <p class="mt-2 max-w-3xl text-pretty text-muted">{{ level.goal }}</p>
        </header>

        <BaseCard title="Live demo" tone="brand">
            <component :is="demo" v-if="demo" />
            <p v-else class="text-danger">Demo file {{ fileName }} is missing.</p>
        </BaseCard>

        <!-- Package levels: what to install -->
        <section v-if="level.package" class="rounded-card bg-sky-50 p-5 ring-1 ring-sky-200 dark:bg-sky-500/10 dark:ring-sky-400/20" data-test="package-box">
            <h2 class="font-semibold text-sky-900 dark:text-sky-100">Package: {{ level.package.name }}</h2>
            <p class="mt-1 text-sm text-sky-900/80 dark:text-sky-100/80">Already installed in this lab. In your own project:</p>
            <pre class="mt-3 rounded-lg bg-code p-3 font-mono text-xs whitespace-pre-wrap break-words text-slate-100">{{ level.package.install }}</pre>
        </section>

        <BaseCard title="How this works">
            <p v-if="level.flow" class="mb-5 rounded-xl bg-subtle p-3 font-mono text-xs leading-relaxed break-words text-ink">{{ level.flow }}</p>
            <HowItWorks :files="level.files" />
            <p class="mt-5 text-xs text-muted" data-test="vscode-hint">
                Click a file name to open that line in VS Code. (Ctrl+click is only for the VS Code terminal. Firefox may ask "Open Visual Studio Code?" the first time.)
            </p>
        </BaseCard>

        <!-- <details> opens and closes without any JavaScript; open: styles it when open -->
        <details class="group card p-5 sm:p-6" @toggle="loadSource">
            <summary class="flex cursor-pointer list-none items-center gap-2 font-semibold marker:hidden">
                <span class="text-faint transition group-open:rotate-90" aria-hidden="true">▶</span>
                Show the full demo code <span class="font-mono text-xs font-normal break-all text-muted">({{ fileName.replace('../', 'resources/js/') }})</span>
            </summary>
            <CodeBlock v-if="source" :code="source" class="mt-4" />
        </details>

        <section class="rounded-card bg-amber-50 p-5 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:ring-amber-400/20">
            <h2 class="font-semibold text-amber-900 dark:text-amber-100">Try it</h2>
            <p class="mt-1 text-amber-900/90 dark:text-amber-100/90">{{ level.challenge }}</p>
        </section>

        <footer class="flex flex-wrap items-center gap-3 pt-2">
            <BaseButton data-test="mark-done" :variant="lab.isDone(number) ? 'secondary' : 'primary'" :disabled="saving" @click="toggleDone">
                {{ lab.isDone(number) ? '✓ Done (click to undo)' : 'Mark done' }}
            </BaseButton>
            <div class="ml-auto flex gap-2">
                <BaseButton v-if="previous" variant="ghost" size="sm" :to="{ name: 'level', params: { number: previous.number } }">
                    ← Level {{ previous.number }}
                </BaseButton>
                <BaseButton v-if="next" variant="secondary" size="sm" :to="{ name: 'level', params: { number: next.number } }">
                    Level {{ next.number }} →
                </BaseButton>
            </div>
        </footer>
    </article>
</template>
