<!--
  components/base/BaseCard.vue — a white (or dark) rounded box with a soft shadow (level 36).
  Optional title + subtitle, and an optional #actions slot on the right of the title.
    <BaseCard title="Live demo"> … </BaseCard>
-->
<script setup>
// Reactive props destructure (Vue 3.5) with defaults
const { title = '', subtitle = '', padded = true, tone = 'default' } = defineProps({
    title: String,
    subtitle: String,
    padded: Boolean,
    tone: { type: String, validator: (v) => ['default', 'brand'].includes(v) }, // brand = green top border
});
</script>

<template>
    <section class="card" :class="[padded && 'p-5 sm:p-6', tone === 'brand' && 'border-t-4 border-brand-500']">
        <header v-if="title || $slots.actions" class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-wide text-ink uppercase">{{ title }}</h2>
                <p v-if="subtitle" class="mt-0.5 text-sm text-muted">{{ subtitle }}</p>
            </div>
            <slot name="actions" />
        </header>
        <slot />
    </section>
</template>
