<!--
  Level 1 — Your first component: {{ }} and :attribute
  A .vue file has <script setup> (JavaScript) and <template> (HTML). Values from the script appear in the template.
-->
<script setup>
// Plain constants are fine when the value never changes.
const name = 'Aziz';
const city = 'Dhaka';
const logo = 'Laravel + Vue';
</script>

<template>
    <!-- {{ }} prints a value (Vue escapes it, so it's safe — like {{ }} in Blade) -->
    <p class="text-lg">Hello, {{ name }} from {{ city }}!</p>

    <!-- Any JavaScript expression works inside {{ }} -->
    <p class="text-muted">Your name in capitals: {{ name.toUpperCase() }} ({{ name.length }} letters)</p>

    <!-- :title is short for v-bind:title — it puts a JS value into an HTML attribute -->
    <p class="mt-2 inline-block rounded bg-brand-100 dark:bg-brand-500/10 px-2 py-1 text-accent" :title="`Made with ${logo}`">
        Hover me to see a :title made from a variable
    </p>
</template>
