<!--
  App.vue — the root component. It is always on screen.
  Flow: app.js mounts this → header stays → <RouterView /> swaps in the page for the current URL (router.js).
-->
<script setup>
import { onMounted } from 'vue';
import { RouterLink, RouterView } from 'vue-router';
import { useLabStore } from './stores/lab';
import ProgressStrip from './components/ProgressStrip.vue';

const lab = useLabStore();
onMounted(() => lab.load()); // fetch levels + progress once, for every page
</script>

<template>
    <header class="sticky top-0 z-10 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-5xl items-center gap-4 px-4 py-3">
            <RouterLink to="/" class="font-bold text-emerald-700">Laravel Vue Lab</RouterLink>
            <div class="ml-auto flex items-center gap-3 text-sm">
                <span class="hidden text-slate-500 sm:inline" data-test="header-progress">{{ lab.done.length }} / 100 levels</span>
                <ProgressStrip height="h-2" class="w-28" />
                <a href="/element-flow" target="_blank" class="text-slate-500 hover:text-emerald-700">Flow Tracer</a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-6">
        <p v-if="lab.error" class="mb-4 rounded-lg bg-red-50 p-3 text-red-700">{{ lab.error }}</p>
        <RouterView />
    </main>

    <footer class="mx-auto max-w-5xl px-4 pb-8 text-xs text-slate-400">
        Tip: hold <kbd class="rounded border px-1">Alt</kbd> and click any button to see its full flow in Flow Tracer.
    </footer>
</template>

