<!--
  Level 41 — Extract or keep the utilities? A checklist
  Long class lists are FINE — they are easy to read and change in one place.
  Extract only when the same thing repeats, and choose the right tool.
-->
<script setup>
import { ref } from 'vue';
import BaseBadge from '../components/base/BaseBadge.vue';

const rules = [
    { when: 'Used once', do: 'Keep the utilities in the template', tone: 'slate' },
    { when: 'Repeats in ONE file (a v-for)', do: 'Keep it — the loop already avoids repeating it', tone: 'slate' },
    { when: 'Repeats in many files, markup + logic', do: 'Vue component (BaseButton, BaseCard…)', tone: 'brand' },
    { when: 'Repeats in Vue AND Blade/plain HTML', do: '@layer components class (.btn, .card)', tone: 'sky' },
    { when: 'One CSS job you want with hover:/md:', do: '@utility (glass, text-gradient)', tone: 'amber' },
    { when: 'Same colour/size again and again', do: '@theme token (brand-500, rounded-card)', tone: 'red' },
];

// ⚠ Dynamic class names: Tailwind reads your files as TEXT, it never runs your code.
// `bg-${tone}-500` is never written out in full, so that CSS would not exist. Map to full names instead:
const toneClasses = {
    brand: 'bg-brand-500',
    sky: 'bg-sky-500',
    amber: 'bg-amber-500',
};
const tone = ref('brand');
</script>

<template>
    <ul class="divide-y divide-line overflow-hidden rounded-xl ring-1 ring-line">
        <li v-for="rule in rules" :key="rule.when" class="flex flex-col gap-1 bg-surface p-3 sm:flex-row sm:items-center sm:gap-4">
            <span class="text-sm font-medium sm:w-72 sm:shrink-0">{{ rule.when }}</span>
            <BaseBadge :tone="rule.tone" class="self-start sm:self-center">{{ rule.do }}</BaseBadge>
        </li>
    </ul>

    <div class="mt-5 panel">
        <p class="text-xs font-semibold text-muted uppercase">Dynamic classes the safe way</p>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <button v-for="(cls, name) in toneClasses" :key="name" type="button" class="btn btn-secondary btn-sm" @click="tone = name">{{ name }}</button>
            <span class="ml-2 size-8 rounded-full transition-colors" :class="toneClasses[tone]" data-test="tone-dot"></span>
            <code class="font-mono text-xs text-muted">toneClasses['{{ tone }}'] = '{{ toneClasses[tone] }}'</code>
        </div>
    </div>
</template>
