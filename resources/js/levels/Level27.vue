<!--
  Level 27 — Lazy pages and the 404 catch-all route
  Lazy: component: () => import('...') → the page's code downloads only when needed (smaller first load).
  404: { path: '/:pathMatch(.*)*' } at the END of router.js catches every URL nothing else matched.
-->
<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
    <div class="flex flex-wrap gap-3">
        <RouterLink to="/demo/lazy" class="btn btn-primary" data-test="lazy-link">Open a lazy page</RouterLink>
        <RouterLink to="/this/page/does/not/exist" class="btn btn-secondary" data-test="missing-link">Open a page that doesn't exist</RouterLink>
    </div>
    <p class="mt-3 text-sm text-muted">
        Note: Laravel also had to agree — routes/web.php sends app.blade.php for every URL, so Vue Router can show its own 404.
    </p>
</template>
