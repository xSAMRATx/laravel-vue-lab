<!--
  components/HowItWorks.vue — the "How this works" box: the files a level runs through, in order.
  Data comes from levels.json; Laravel (app/Support/Levels.php) already found the real line number + code for each file.
-->
<script setup>
import CodeBlock from './CodeBlock.vue';

defineProps({
    files: { type: Array, required: true },
});
</script>

<template>
    <ol class="space-y-4">
        <li v-for="(file, i) in files" :key="i" class="flex gap-3">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">
                {{ i + 1 }}
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm">
                    <!-- Ctrl/Cmd + click opens that exact line in VS Code -->
                    <a :href="file.url" class="break-all font-mono text-emerald-700 hover:underline" :title="'Open in VS Code'">
                        {{ file.file }}<span v-if="file.line">:{{ file.line }}</span>
                    </a>
                    <span v-if="!file.exists" class="ml-2 text-red-600">(file missing)</span>
                </p>
                <p class="text-sm text-slate-600">{{ file.note }}</p>
                <CodeBlock v-if="file.code" :code="file.code" :start-line="file.line" class="mt-2" />
            </div>
        </li>
    </ol>
</template>
