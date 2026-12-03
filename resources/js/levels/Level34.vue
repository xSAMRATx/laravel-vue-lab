<!--
  Level 34 — Design tokens with @theme
  Flow: app.css @theme { --color-brand-500: … } → Tailwind creates bg-brand-500, text-brand-500, ring-brand-500…
  Change the token once and every button, badge and ring in the app follows.
-->
<script setup>
// Full class names written out: Tailwind only finds classes that appear COMPLETE in your files.
// (`bg-brand-${n}` would NOT work — see level 41.)
const brand = [
    { name: '50', cls: 'bg-brand-50' },
    { name: '100', cls: 'bg-brand-100' },
    { name: '200', cls: 'bg-brand-200' },
    { name: '300', cls: 'bg-brand-300' },
    { name: '400', cls: 'bg-brand-400' },
    { name: '500', cls: 'bg-brand-500' },
    { name: '600', cls: 'bg-brand-600' },
    { name: '700', cls: 'bg-brand-700' },
    { name: '800', cls: 'bg-brand-800' },
    { name: '900', cls: 'bg-brand-900' },
];

const semantic = [
    { name: 'canvas', cls: 'bg-canvas', use: 'page background' },
    { name: 'surface', cls: 'bg-surface', use: 'cards, inputs' },
    { name: 'subtle', cls: 'bg-subtle', use: 'quiet boxes' },
    { name: 'line', cls: 'bg-line', use: 'borders' },
    { name: 'ink', cls: 'bg-ink', use: 'main text' },
    { name: 'muted', cls: 'bg-muted', use: 'secondary text' },
    { name: 'accent', cls: 'bg-accent', use: 'links' },
    { name: 'code', cls: 'bg-code', use: 'code boxes' },
];
</script>

<template>
    <p class="text-sm font-medium">Brand scale (--color-brand-*)</p>
    <div class="mt-2 grid grid-cols-5 gap-2 sm:grid-cols-10">
        <div v-for="swatch in brand" :key="swatch.name" class="text-center">
            <div class="h-10 rounded-lg ring-1 ring-line" :class="swatch.cls"></div>
            <p class="mt-1 font-mono text-[0.7rem] text-muted">{{ swatch.name }}</p>
        </div>
    </div>

    <p class="mt-6 text-sm font-medium">Semantic tokens (switch with the theme — try the toggle in the header)</p>
    <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4" data-test="semantic-swatches">
        <div v-for="token in semantic" :key="token.name" class="flex items-center gap-2 rounded-lg p-2 ring-1 ring-line">
            <span class="size-8 shrink-0 rounded-md ring-1 ring-line" :class="token.cls"></span>
            <span class="min-w-0 text-xs">
                <span class="block font-mono">{{ token.name }}</span>
                <span class="block text-muted">{{ token.use }}</span>
            </span>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <!-- Tokens also cover radius and shadows: rounded-card, shadow-soft, shadow-glow -->
        <div class="rounded-card bg-surface p-4 text-sm shadow-soft ring-1 ring-line">rounded-card + shadow-soft</div>
        <div class="rounded-card bg-brand-700 p-4 text-sm text-white shadow-glow">shadow-glow</div>
    </div>
</template>
