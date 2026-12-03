<!--
  components/CodeBlock.vue — shows code in a dark box. Used by the level page.
  Props: code (text), startLine (number shown next to the first line).
  Long lines WRAP instead of scrolling, so the box never becomes a small scroll area inside the page:
  you always read the whole code by scrolling the page itself.
-->
<script setup>
import { computed } from 'vue';

const { code, startLine = 1 } = defineProps({
    code: { type: String, required: true },
    startLine: Number,
});

// Windows saves files with \r\n line endings: turn them into plain \n first.
const lines = computed(() => code.replace(/\r\n?/g, '\n').split('\n'));
</script>

<template>
    <pre class="rounded-xl bg-code p-4 font-mono text-[0.8rem] leading-6 whitespace-pre-wrap break-words text-slate-100 ring-1 ring-white/10" data-test="code-block"><code><span
        v-for="(line, i) in lines"
        :key="i"
        class="flex"
    ><span class="mr-4 w-8 shrink-0 text-right text-slate-500 select-none">{{ startLine + i }}</span><span class="min-w-0 flex-1">{{ line }}</span></span></code></pre>
</template>
