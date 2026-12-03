<!--
  App.vue — the root component. It is always on screen.
  Flow: app.js mounts this → header stays → <RouterView /> swaps in the page for the current URL (router.js).
-->
<script setup>
import { onMounted } from 'vue';
import { RouterLink, RouterView } from 'vue-router';
import { useLabStore } from './stores/lab';
import ProgressStrip from './components/ProgressStrip.vue';
import ThemeToggle from './components/ThemeToggle.vue';
import BaseAlert from './components/base/BaseAlert.vue';
import UserMenu from './components/auth/UserMenu.vue';
import ToastHost from './components/ToastHost.vue';
import { useAuthStore } from './stores/auth';

const lab = useLabStore();
const auth = useAuthStore();
onMounted(() => {
    lab.load(); // fetch levels + progress once, for every page
    if (!auth.checked) auth.fetchUser(); // who is logged in? (level 50) — the router guard may have asked already
});
</script>

<template>
    <!-- glass = our own @utility in app.css (see-through + blur) -->
    <header class="glass sticky top-0 z-20 border-b border-line">
        <div class="mx-auto flex max-w-5xl items-center gap-3 px-4 py-3">
            <RouterLink to="/" class="group flex items-center gap-2 font-semibold tracking-tight">
                <span class="grid size-8 place-items-center rounded-lg bg-linear-to-br from-brand-500 to-partner-500 text-sm font-bold text-white shadow-glow transition group-hover:rotate-6">
                    LV
                </span>
                <span class="hidden sm:inline">Laravel <span class="text-gradient">Vue Lab</span></span>
            </RouterLink>

            <div class="ml-auto flex items-center gap-3 text-sm">
                <span class="hidden text-muted md:inline" data-test="header-progress">{{ lab.done.length }} / 100 levels</span>
                <ProgressStrip height="h-1.5" class="hidden w-28 md:flex" />
                <a href="/element-flow" target="_blank" class="btn btn-ghost btn-sm hidden sm:inline-flex">Flow Tracer</a>
                <UserMenu />
                <ThemeToggle />
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-6 sm:py-10">
        <BaseAlert v-if="lab.error" tone="danger" class="mb-6">{{ lab.error }}</BaseAlert>
        <RouterView />
    </main>

    <footer class="mx-auto max-w-5xl px-4 pb-10 text-xs text-faint">
        Tip: hold <kbd class="kbd">Alt</kbd> and click any button to see its full flow in Flow Tracer.
    </footer>

    <ToastHost />
</template>
