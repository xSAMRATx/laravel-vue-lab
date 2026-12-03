<!--
  Level 26 — Navigation guards: block a page until a condition is met
  router.beforeEach in router.js runs before EVERY page change. Pages with meta: { needsKey: true } need the key.
  Real apps use the same idea for "logged in only" pages (module 6, level 49).
-->
<script setup>
import { ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';

const route = useRoute();
const hasKey = ref(localStorage.getItem('lab-key') === 'yes');

function toggleKey() {
    hasKey.value = !hasKey.value;
    hasKey.value ? localStorage.setItem('lab-key', 'yes') : localStorage.removeItem('lab-key');
}
</script>

<template>
    <!-- The guard sent you back here with ?blocked=1 -->
    <p v-if="route.query.blocked" class="mb-3 rounded bg-red-50 dark:bg-red-500/10 p-2 text-danger" data-test="blocked">
        The guard stopped you: you don't have the key yet.
    </p>

    <p>Key: <strong data-test="key-state">{{ hasKey ? 'you have it' : 'no key' }}</strong></p>
    <div class="mt-3 flex gap-3">
        <button type="button" class="btn btn-secondary" data-test="toggle-key" @click="toggleKey">
            {{ hasKey ? 'Give the key back' : 'Take the key' }}
        </button>
        <RouterLink to="/demo/secret" class="btn btn-primary" data-test="secret-link">Open the secret page</RouterLink>
    </div>
</template>
