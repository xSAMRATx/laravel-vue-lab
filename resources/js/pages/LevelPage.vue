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
    <p v-if="!lab.loaded && !lab.error" class="text-slate-500">Loading…</p>

    <div v-else-if="!level || !level.built" class="rounded-2xl bg-white p-8 text-center shadow-sm">
        <h1 class="text-xl font-semibold">Level {{ number }} {{ level ? `· ${level.title}` : '' }}</h1>
        <p class="mt-1 text-slate-500">This level isn't built yet. It's on the roadmap.</p>
        <RouterLink to="/" class="mt-4 inline-block text-emerald-700 underline">Back to all levels</RouterLink>
    </div>

    <!-- :key makes Vue rebuild the page when you go from /levels/3 to /levels/4 -->
    <article v-else :key="number" class="space-y-6">
        <header>
            <p class="text-sm text-slate-500">
                <RouterLink to="/" class="hover:underline">Levels</RouterLink>
                · Module {{ level.module }} · Level {{ level.number }} of 100
            </p>
            <h1 class="mt-1 text-2xl font-bold" data-test="level-title">{{ level.title }}</h1>
            <p class="mt-1 text-slate-600">{{ level.goal }}</p>
        </header>

        <section class="rounded-2xl border-2 border-emerald-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-emerald-700">Live demo</h2>
            <component :is="demo" v-if="demo" />
            <p v-else class="text-red-600">Demo file {{ fileName }} is missing.</p>
        </section>

        <!-- Package levels: what to install -->
        <section v-if="level.package" class="rounded-2xl bg-sky-50 p-5" data-test="package-box">
            <h2 class="font-semibold text-sky-900">Package: {{ level.package.name }}</h2>
            <p class="mt-1 text-sm text-sky-900">Already installed in this lab. In your own project:</p>
            <pre class="mt-2 overflow-x-auto rounded bg-slate-900 p-2 text-xs text-slate-100">{{ level.package.install }}</pre>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-semibold">How this works</h2>
            <p v-if="level.flow" class="mb-4 rounded-lg bg-slate-50 p-3 font-mono text-xs text-slate-700">{{ level.flow }}</p>
            <HowItWorks :files="level.files" />
        </section>

        <details class="rounded-2xl bg-white p-5 shadow-sm" @toggle="loadSource">
            <summary class="cursor-pointer font-semibold">Show the full demo code ({{ fileName.replace('../', 'resources/js/') }})</summary>
            <CodeBlock v-if="source" :code="source" class="mt-3" />
        </details>

        <section class="rounded-2xl bg-amber-50 p-5">
            <h2 class="font-semibold text-amber-900">Try it</h2>
            <p class="mt-1 text-amber-900">{{ level.challenge }}</p>
        </section>

        <footer class="flex flex-wrap items-center gap-3">
            <button
                type="button"
                data-test="mark-done"
                :disabled="saving"
                class="rounded-lg px-4 py-2 font-medium disabled:opacity-50"
                :class="lab.isDone(number) ? 'bg-emerald-100 text-emerald-800' : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                @click="toggleDone"
            >
                {{ lab.isDone(number) ? '✓ Done (click to undo)' : 'Mark done' }}
            </button>
            <RouterLink v-if="previous" :to="{ name: 'level', params: { number: previous.number } }" class="ml-auto text-sm text-slate-600 hover:underline">
                ← Level {{ previous.number }}
            </RouterLink>
            <RouterLink v-if="next" :to="{ name: 'level', params: { number: next.number } }" class="text-sm text-slate-600 hover:underline" :class="previous ? '' : 'ml-auto'">
                Level {{ next.number }} →
            </RouterLink>
        </footer>
    </article>
</template>
