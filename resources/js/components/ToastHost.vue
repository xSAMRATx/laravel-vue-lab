<!--
  components/ToastHost.vue — draws the messages from stores/toast.js (level 54).
  Lives once in App.vue. aria-live="polite" makes screen readers read new messages aloud.
-->
<script setup>
import { useToastStore } from '../stores/toast';

const toast = useToastStore();

const tones = {
    info: 'bg-surface text-ink ring-line',
    success: 'bg-brand-600 text-white ring-brand-700',
    danger: 'bg-red-600 text-white ring-red-700 dark:bg-red-500',
    warning: 'bg-amber-400 text-amber-950 ring-amber-500',
};
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6" aria-live="polite">
        <TransitionGroup
            enter-from-class="translate-y-2 opacity-0"
            enter-active-class="transition duration-200 ease-out"
            leave-to-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
        >
            <div
                v-for="item in toast.items"
                :key="item.id"
                class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl px-4 py-3 text-sm shadow-lg ring-1"
                :class="tones[item.tone]"
                role="status"
                data-test="toast"
            >
                <p class="flex-1">{{ item.text }}</p>
                <button type="button" class="opacity-70 hover:opacity-100" aria-label="Close" @click="toast.close(item.id)">✕</button>
            </div>
        </TransitionGroup>
    </div>
</template>
