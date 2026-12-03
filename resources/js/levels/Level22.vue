<!--
  Level 22 — RouterLink and RouterView: pages without reloading
  <RouterLink> changes the URL without asking Laravel for a new page. <RouterView> (in App.vue) shows the matching page.
  Flow: click → Vue Router reads router.js → swaps the component inside <RouterView /> — no full page reload.
-->
<script setup>
import { RouterLink, useRoute } from 'vue-router';

const route = useRoute(); // information about the CURRENT URL
const loadedAt = new Date().toLocaleTimeString(); // if the page reloaded, this time would change
</script>

<template>
    <div class="flex flex-wrap gap-3">
        <RouterLink to="/" class="rounded bg-slate-200 px-3 py-1">Home</RouterLink>
        <RouterLink to="/levels/1" class="rounded bg-slate-200 px-3 py-1">Level 1</RouterLink>
        <!-- named route + params: safer than typing the URL -->
        <RouterLink :to="{ name: 'level', params: { number: 23 } }" class="rounded bg-slate-200 px-3 py-1">Level 23</RouterLink>
        <!-- a normal <a> DOES reload the whole page — compare! -->
        <a href="/levels/1" class="rounded bg-amber-100 px-3 py-1">Level 1 with a normal &lt;a&gt; (full reload)</a>
    </div>

    <table class="mt-4 text-sm">
        <tbody>
            <tr><td class="pr-4 text-slate-500">route.path</td><td class="font-mono" data-test="route-path">{{ route.path }}</td></tr>
            <tr><td class="pr-4 text-slate-500">route.name</td><td class="font-mono">{{ route.name }}</td></tr>
            <tr><td class="pr-4 text-slate-500">route.params</td><td class="font-mono">{{ route.params }}</td></tr>
            <tr><td class="pr-4 text-slate-500">This component loaded at</td><td class="font-mono">{{ loadedAt }}</td></tr>
        </tbody>
    </table>
</template>
