<!--
  Level 37 — Responsive breakpoints and container queries
  Mobile first: classes WITHOUT a prefix are for phones; sm: md: lg: add rules for bigger SCREENS.
  Container queries: @container on a parent, then @sm: @md: react to the PARENT's width, not the screen.
  That is perfect for cards that live in a sidebar on one page and full width on another.
-->
<script setup>
import { ref } from 'vue';

// Box widths as full class names (no inline styles, no `w-${x}` — Tailwind must see the whole name)
const widths = [
    { label: 'Narrow', cls: 'w-56' },
    { label: 'Medium', cls: 'w-96 max-w-full' },
    { label: 'Wide', cls: 'w-full' },
];
const width = ref(widths[2]);
</script>

<template>
    <p class="text-sm font-medium">1) Screen breakpoints — resize the browser window</p>
    <div class="mt-2 grid grid-cols-1 gap-2 text-center text-xs sm:grid-cols-2 md:grid-cols-4">
        <div v-for="n in 4" :key="n" class="rounded-lg bg-subtle p-3">box {{ n }}</div>
    </div>
    <p class="mt-1 text-xs text-muted">grid-cols-1 sm:grid-cols-2 md:grid-cols-4 · <span class="font-mono"><span class="sm:hidden">phone</span><span class="hidden sm:inline md:hidden">sm (≥ 640px)</span><span class="hidden md:inline">md (≥ 768px)</span></span></p>

    <p class="mt-6 text-sm font-medium">2) Container queries — change the BOX width, not the window</p>
    <div class="mt-2 flex flex-wrap gap-2">
        <button
            v-for="option in widths"
            :key="option.label"
            type="button"
            class="btn btn-sm"
            :class="width === option ? 'btn-primary' : 'btn-secondary'"
            :data-test="`width-${option.label.toLowerCase()}`"
            @click="width = option"
        >
            {{ option.label }}
        </button>
    </div>

    <!-- @container marks the parent; inside, @md:flex-row means "when THIS box is at least 28rem wide" -->
    <div class="@container mt-3 rounded-xl border border-dashed border-line p-2 transition-all" :class="width.cls" data-test="container">
        <article class="flex flex-col gap-3 rounded-lg bg-surface p-3 ring-1 ring-line @md:flex-row @md:items-center">
            <div class="h-20 rounded-md bg-linear-to-br from-brand-400 to-partner-500 @md:h-16 @md:w-24 @md:shrink-0"></div>
            <div class="min-w-0">
                <p class="font-semibold">Dhaka → Bangkok</p>
                <p class="text-sm text-muted">BDT 32,000 · 3 nights</p>
            </div>
            <span class="badge badge-brand self-start @md:ml-auto @md:self-center">
                <span class="@md:hidden" data-test="layout-stacked">stacked</span>
                <span class="hidden @md:inline" data-test="layout-side">side by side</span>
            </span>
        </article>
    </div>
</template>
