/*
 * composables/useTheme.js — Light / Dark / System theme switch (level 33).
 * Flow: header ThemeToggle.vue → setTheme('dark') → saved in localStorage + class "dark" on <html>
 *       → every `dark:` class and every semantic colour (bg-surface, text-ink…) in app.css switches.
 * The very first paint is handled by the small script in app.blade.php, so there is no white flash.
 */
import { ref, watchEffect } from 'vue';
import { usePreferredDark } from '@vueuse/core';

// Module-level state = ONE shared theme for the whole app (every component gets the same ref).
const theme = ref(localStorage.getItem('lab-theme') || 'system'); // 'light' | 'dark' | 'system'
const systemDark = usePreferredDark(); // follows the computer's setting live (VueUse, level 9)

watchEffect(() => {
    const dark = theme.value === 'dark' || (theme.value === 'system' && systemDark.value);
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem('lab-theme', theme.value);
});

// After the first paint, allow smooth colour transitions (see "theme-ready" in app.css)
requestAnimationFrame(() => document.documentElement.classList.add('theme-ready'));

export function useTheme() {
    function setTheme(value) {
        theme.value = value;
    }
    return { theme, setTheme };
}
