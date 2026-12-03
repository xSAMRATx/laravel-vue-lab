<!--
  components/ThemeToggle.vue — Light / Dark / System buttons in the header (level 33).
  Flow: click → useTheme().setTheme('dark') → class "dark" on <html> + saved in localStorage.
-->
<script setup>
import { useTheme } from '../composables/useTheme';

const { theme, setTheme } = useTheme();

const options = [
    { value: 'light', label: 'Light', icon: '☀' },
    { value: 'dark', label: 'Dark', icon: '☾' },
    { value: 'system', label: 'System', icon: '◐' },
];
</script>

<template>
    <div class="inline-flex rounded-xl bg-subtle p-0.5 ring-1 ring-line" role="group" aria-label="Colour theme" data-test="theme-toggle">
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            class="flex items-center gap-1 rounded-[0.6rem] px-2 py-1 text-xs font-medium text-muted transition hover:text-ink aria-pressed:bg-surface aria-pressed:text-ink aria-pressed:shadow-sm"
            :aria-pressed="theme === option.value"
            :title="`${option.label} theme`"
            :data-test="`theme-${option.value}`"
            @click="setTheme(option.value)"
        >
            <span aria-hidden="true">{{ option.icon }}</span>
            <span class="hidden sm:inline">{{ option.label }}</span>
        </button>
    </div>
</template>
