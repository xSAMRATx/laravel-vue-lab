/*
 * vitest.config.js — unit tests for Vue components and Pinia stores (levels 97-98).
 * Run: npm run test:unit
 * Separate from vite.config.js on purpose: the Laravel plugin is for building
 * the app; tests only need the Vue plugin (to understand .vue files) and a
 * fake browser DOM (jsdom) to mount components in. No Laravel, no server —
 * these tests run in about a second.
 */
import { defineConfig } from 'vitest/config';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [vue()],
    test: {
        environment: 'jsdom', // a pretend browser: document, localStorage, clicks
        include: ['tests/unit/**/*.spec.js'],
    },
});
