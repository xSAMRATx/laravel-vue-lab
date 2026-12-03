<!--
  pages/NotFound.vue — shown for any URL that no route matches (the catch-all route in router.js, level 27).
-->
<script setup>
import { RouterLink, useRoute } from 'vue-router';

const route = useRoute();
</script>

<template>
    <div class="rounded-2xl bg-white p-8 text-center shadow-sm">
        <p class="text-5xl font-bold text-slate-300">404</p>
        <h1 class="mt-2 text-xl font-semibold">No page at {{ route.fullPath }}</h1>
        <p class="mt-1 text-slate-500">Vue Router's catch-all route sent you here (level 27).</p>
        <RouterLink to="/" class="mt-4 inline-block text-emerald-700 underline">Back to all levels</RouterLink>
    </div>
</template>
