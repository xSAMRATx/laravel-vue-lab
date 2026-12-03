/*
 * vite.config.js — tells Vite how to build the frontend.
 * Flow: `npm run dev` / `npm run build` → Vite reads this → bundles resources/js/app.js (and every .vue file it imports).
 */
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        // Connects Vite with Laravel: the @vite(...) line in app.blade.php loads these entry files.
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
        // Lets Vite understand .vue files (<template>, <script setup>, <style>).
        vue({
            template: {
                transformAssetUrls: { base: null, includeAbsolute: false },
            },
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**', '**/storage/element-flow/**'],
        },
    },
});
