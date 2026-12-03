<!--
  pages/NotFound.vue — shown for any URL that no route matches (the catch-all route in router.js, level 27).
-->
<script setup>
import { useRoute } from 'vue-router';
import BaseButton from '../components/base/BaseButton.vue';

const route = useRoute();
</script>

<template>
    <div class="card animate-fade-in p-10 text-center">
        <p class="text-gradient text-6xl font-black tracking-tight">404</p>
        <h1 class="mt-3 text-xl font-semibold break-words">No page at {{ route.fullPath }}</h1>
        <p class="mt-1 text-muted">Vue Router's catch-all route sent you here (level 27).</p>
        <BaseButton :to="{ name: 'home' }" variant="secondary" class="mt-6">Back to all levels</BaseButton>
    </div>
</template>
