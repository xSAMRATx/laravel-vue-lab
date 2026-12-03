<!--
  components/HowItWorks.vue — the "How this works" box: the files a level runs through, in order.
  Data comes from levels.json; Laravel (app/Support/Levels.php) already found the real line number + code for each file.
-->
<script setup>
import CodeBlock from './CodeBlock.vue';

const { files } = defineProps({
    files: { type: Array, required: true },
});
</script>

<template>
    <!-- The thin line on the left joins the steps: before:* draws it without an extra <div> -->
    <ol class="relative space-y-5 before:absolute before:top-2 before:bottom-2 before:left-3 before:w-px before:bg-line">
        <li v-for="(file, i) in files" :key="i" class="relative flex gap-4">
            <span class="z-10 grid size-6 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-800 ring-4 ring-surface dark:bg-brand-500/20 dark:text-brand-200">
                {{ i + 1 }}
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm">
                    <!-- Ctrl/Cmd + click opens that exact line in VS Code -->
                    <a :href="file.url" class="link font-mono break-all" title="Open in VS Code">
                        {{ file.file }}<span v-if="file.line">:{{ file.line }}</span>
                    </a>
                    <span v-if="!file.exists" class="ml-2 text-danger">(file missing)</span>
                </p>
                <p class="mt-0.5 text-sm text-muted">{{ file.note }}</p>
                <CodeBlock v-if="file.code" :code="file.code" :start-line="file.line" class="mt-2" />
            </div>
        </li>
    </ol>
</template>
