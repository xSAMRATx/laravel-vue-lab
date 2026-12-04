<!--
  components/lists/EmptyTripsHint.vue — shown when the trips table is empty (the module 7 sample data isn't seeded yet).
  Flow: a level loads /api/trips → total is 0 with no filters → this tells you the one command to run.
-->
<script setup>
import BaseAlert from '../base/BaseAlert.vue';
</script>

<template>
    <BaseAlert tone="warning" title="No sample trips yet" data-test="seed-hint">
        Run <code class="kbd">php artisan db:seed --class=ListLabSeeder</code> once (safe to run again; it never touches your progress), then reload.
    </BaseAlert>
</template>
