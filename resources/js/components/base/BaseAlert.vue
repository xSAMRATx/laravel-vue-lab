<!--
  components/base/BaseAlert.vue — a coloured message box: info, success, warning or danger (level 36).
    <BaseAlert tone="danger" title="Could not save">Check the form.</BaseAlert>
  Every tone has a light AND a dark version written with dark: — read them below.
-->
<script setup>
import { computed } from 'vue';

const { tone = 'info', title = '' } = defineProps({
    tone: { type: String, validator: (v) => ['info', 'success', 'warning', 'danger'].includes(v) },
    title: String,
});

const tones = {
    info: 'bg-sky-50 text-sky-900 ring-sky-200 dark:bg-sky-500/10 dark:text-sky-100 dark:ring-sky-400/20',
    success: 'bg-brand-50 text-brand-900 ring-brand-200 dark:bg-brand-500/10 dark:text-brand-100 dark:ring-brand-400/20',
    warning: 'bg-amber-50 text-amber-900 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-100 dark:ring-amber-400/20',
    danger: 'bg-red-50 text-red-900 ring-red-200 dark:bg-red-500/10 dark:text-red-100 dark:ring-red-400/20',
};
const toneClass = computed(() => tones[tone]);
</script>

<template>
    <div class="rounded-xl p-4 ring-1 ring-inset" :class="toneClass" :role="tone === 'danger' ? 'alert' : 'status'">
        <p v-if="title" class="font-semibold">{{ title }}</p>
        <div class="text-sm" :class="title && 'mt-1 opacity-90'"><slot /></div>
    </div>
</template>
