<!--
  Level 36 — Reuse: @layer components classes vs Vue components
  Two ways to stop repeating the same 10 classes:
    1) CSS classes in app.css @layer components → class="btn btn-primary" (works in Blade too!)
    2) Vue components in components/base/        → <BaseButton variant="primary"> (can hold logic + markup)
  Our Base* components are built ON TOP of the CSS classes, so both always look the same.
-->
<script setup>
import BaseButton from '../components/base/BaseButton.vue';
import BaseCard from '../components/base/BaseCard.vue';
import BaseBadge from '../components/base/BaseBadge.vue';
import BaseAlert from '../components/base/BaseAlert.vue';
</script>

<template>
    <p class="text-sm font-medium">1) CSS component classes</p>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        <button type="button" class="btn btn-primary">btn btn-primary</button>
        <button type="button" class="btn btn-secondary">btn-secondary</button>
        <button type="button" class="btn btn-ghost">btn-ghost</button>
        <button type="button" class="btn btn-danger btn-sm">btn-danger btn-sm</button>
        <!-- Utilities still win over components: rounded-full overrides the .btn radius -->
        <button type="button" class="btn btn-primary rounded-full" data-test="override">+ rounded-full</button>
    </div>

    <p class="mt-6 text-sm font-medium">2) Vue base components</p>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        <BaseButton>BaseButton</BaseButton>
        <BaseButton variant="secondary" size="sm">size="sm"</BaseButton>
        <BaseButton variant="ghost" :to="{ name: 'level', params: { number: 33 } }">as a RouterLink</BaseButton>
        <BaseBadge tone="brand">brand</BaseBadge>
        <BaseBadge tone="sky">sky</BaseBadge>
        <BaseBadge tone="amber">amber</BaseBadge>
        <BaseBadge tone="red">red</BaseBadge>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        <BaseAlert tone="success" title="Saved">The deal is live.</BaseAlert>
        <BaseAlert tone="warning" title="Heads up">Only 3 seats left.</BaseAlert>
    </div>

    <BaseCard title="A BaseCard" subtitle="title, subtitle and an #actions slot" class="mt-4">
        <template #actions><BaseButton size="sm" variant="secondary">Action</BaseButton></template>
        <p class="text-sm text-muted">Cards, alerts and badges switch to dark mode by themselves.</p>
    </BaseCard>
</template>
