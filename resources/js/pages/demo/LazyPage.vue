<!--
  pages/demo/LazyPage.vue — a LAZY page (level 27). router.js uses () => import('./pages/demo/LazyPage.vue'),
  so Vite puts this file in its own small JS chunk that is downloaded only when you open /demo/lazy.
-->
<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-bold" data-test="lazy-title">I was loaded lazily</h1>
        <p class="mt-1 text-slate-600">Open DevTools → Network: a separate LazyPage-*.js file arrived only now.</p>
        <RouterLink to="/levels/27" class="mt-4 inline-block text-emerald-700 underline">Back to level 27</RouterLink>
    </div>
</template>
