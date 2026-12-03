<!--
  components/base/BaseModal.vue — a dialog over the page (levels 39 and 43).
    <BaseModal v-model:open="show" title="Delete deal?"> … </BaseModal>

  How it works:
  - defineModel('open') = a two-way "open" prop (v-model:open) — no prop + emit pair needed.
  - <Teleport to="body"> moves the dialog to the end of <body>, so no parent's overflow or z-index can cut it.
  - <Transition> + Tailwind classes fade the backdrop and "pop" the panel.
  - useTemplateRef('panel') finds the panel element, so we can move keyboard focus into it.
  - Esc or a click on the dark backdrop closes it.
-->
<script setup>
import { nextTick, useId, useTemplateRef, watch } from 'vue';
import { onKeyStroke } from '@vueuse/core';

const open = defineModel('open', { type: Boolean, default: false });
const { title = '' } = defineProps({ title: String });

const titleId = useId();
const panel = useTemplateRef('panel'); // Vue 3.5: replaces this.$refs.panel / a ref with the same name

// When the dialog opens, put keyboard focus inside it (good for keyboard and screen-reader users)
watch(open, async (isOpen) => {
    if (isOpen) {
        await nextTick();
        panel.value?.focus();
    }
});

onKeyStroke('Escape', () => (open.value = false));
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="open = false">
                <div
                    ref="panel"
                    role="dialog"
                    aria-modal="true"
                    :aria-labelledby="titleId"
                    tabindex="-1"
                    class="card w-full max-w-md animate-pop p-6 focus:outline-none"
                    data-test="modal"
                >
                    <h2 :id="titleId" class="text-lg font-semibold">{{ title }}</h2>
                    <div class="mt-2 text-sm text-muted"><slot /></div>
                    <div class="mt-6 flex justify-end gap-2"><slot name="footer" /></div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
