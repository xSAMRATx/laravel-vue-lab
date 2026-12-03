<!--
  pages/demo/SecretPage.vue — only reachable when the guard in router.js lets you in (level 26).
-->
<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-bold" data-test="secret-title">You're in!</h1>
        <p class="mt-1 text-slate-600">router.beforeEach saw meta.needsKey and found the key in localStorage.</p>
        <RouterLink to="/levels/26" class="mt-4 inline-block text-emerald-700 underline">Back to level 26</RouterLink>
    </div>
</template>
