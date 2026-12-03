<!--
  components/CodeBlock.vue — shows code in a dark box. Used by the level page.
  Props: code (text), startLine (number shown next to the first line).
-->
<script setup>
import { computed } from 'vue';

const props = defineProps({
    code: { type: String, required: true },
    startLine: { type: Number, default: 1 },
});

const lines = computed(() => props.code.split('\n'));
</script>

<template>
    <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs leading-5 text-slate-100"><code><span
        v-for="(line, i) in lines"
        :key="i"
        class="block"
    ><span class="mr-3 inline-block w-8 select-none text-right text-slate-500">{{ startLine + i }}</span>{{ line }}</span></code></pre>
</template>
