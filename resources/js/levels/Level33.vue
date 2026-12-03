<!--
  Level 33 — Dark mode with @custom-variant and a Light / Dark / System switch
  Flow: ThemeToggle → useTheme().setTheme() → class "dark" on <html> → every dark: class switches.
  Two ways to colour things for dark mode, side by side:
    A) explicit dark: variants      →  bg-white dark:bg-slate-900
    B) semantic tokens from @theme  →  bg-surface (one class, app.css swaps the colour)
-->
<script setup>
import { computed } from 'vue';
import ThemeToggle from '../components/ThemeToggle.vue';
import { useTheme } from '../composables/useTheme';

const { theme } = useTheme();
// What <html> really has right now (re-checked whenever the theme changes)
const htmlIsDark = computed(() => theme.value && document.documentElement.classList.contains('dark'));
</script>

<template>
    <div class="flex flex-wrap items-center gap-3">
        <ThemeToggle />
        <p class="text-sm text-muted">
            Saved choice: <strong class="text-ink" data-test="theme-choice">{{ theme }}</strong> ·
            &lt;html class="dark"&gt;: <strong class="text-ink" data-test="html-dark">{{ htmlIsDark ? 'yes' : 'no' }}</strong>
        </p>
    </div>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <!-- A) explicit dark: variants — you write both colours yourself -->
        <div class="rounded-xl border border-slate-200 bg-white p-4 text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase dark:text-slate-400">A · dark: variants</p>
            <p class="mt-2 font-mono text-xs break-words">bg-white dark:bg-slate-900</p>
        </div>

        <!-- B) semantic tokens — the dark colour lives in ONE place (app.css, .dark { … }) -->
        <div class="rounded-xl border border-line bg-surface p-4 text-ink">
            <p class="text-xs font-semibold tracking-wide text-muted uppercase">B · semantic tokens</p>
            <p class="mt-2 font-mono text-xs break-words">bg-surface text-ink border-line</p>
        </div>
    </div>

    <p class="mt-4 text-sm text-muted">
        Use A for one-off colours (a red badge), B for the colours the whole app shares (backgrounds, text, borders).
    </p>
</template>
