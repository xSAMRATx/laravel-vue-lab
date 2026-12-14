<!--
  components/demo/TestLesson.vue — the shared shape of module 12's pages.
  Testing happens in a terminal, not in the browser, so each level shows:
  the real test code from this repo, the exact command to run it, and a
  small checklist you tick off as you run it yourself.
  Props: prefix (for data-test), run (command), code (real test code),
         points (checklist strings). The default slot is the intro text.
-->
<script setup>
import { computed, ref } from 'vue';
import CodeBlock from '../CodeBlock.vue';

const { prefix, run, code, points } = defineProps({
    prefix: { type: String, required: true },
    run: { type: String, required: true },
    code: { type: String, required: true },
    points: { type: Array, required: true },
});

// One checkbox per point; the counter proves you actually ran the thing.
const checked = ref(points.map(() => false));
const doneCount = computed(() => checked.value.filter(Boolean).length);
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4 text-sm">
            <slot />
            <p>
                Run it:
                <code class="rounded bg-subtle px-2 py-1 font-mono text-[0.8rem]" :data-test="`${prefix}-run`">{{ run }}</code>
            </p>
        </div>

        <CodeBlock :code="code" :data-test="`${prefix}-code`" />

        <div class="card space-y-2 p-4 text-sm">
            <h3 class="font-semibold">
                Tick these off as you go
                <span class="text-muted" :data-test="`${prefix}-progress`">({{ doneCount }} of {{ points.length }})</span>
            </h3>
            <label v-for="(point, i) in points" :key="point" class="flex items-start gap-2">
                <input v-model="checked[i]" type="checkbox" class="mt-1" :data-test="`${prefix}-check-${i}`" />
                <span :class="{ 'text-muted line-through': checked[i] }">{{ point }}</span>
            </label>
        </div>
    </div>
</template>
