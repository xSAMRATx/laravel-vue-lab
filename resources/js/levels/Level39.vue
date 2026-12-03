<!--
  Level 39 — Transitions and animations
  - transition + duration-* + hover:… → smooth changes between two states
  - <Transition> with Tailwind classes → fade/slide when Vue adds or removes an element
  - animate-* → keyframe animations (our own ones are in app.css @theme: --animate-pop, --animate-wiggle)
  - motion-reduce: → respects people who turned animations off in their system settings
-->
<script setup>
import { ref } from 'vue';
import BaseModal from '../components/base/BaseModal.vue';
import BaseButton from '../components/base/BaseButton.vue';

const show = ref(true);
const wiggles = ref(0);
const modalOpen = ref(false);
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="panel">
            <p class="mb-2 text-xs font-semibold text-muted uppercase">transition on hover</p>
            <div class="h-16 rounded-lg bg-brand-500 transition-all duration-300 ease-out hover:-translate-y-1 hover:rotate-2 hover:bg-partner-500 hover:shadow-glow motion-reduce:transition-none"></div>
        </div>

        <div class="panel">
            <p class="mb-2 text-xs font-semibold text-muted uppercase">&lt;Transition&gt; + v-if</p>
            <BaseButton size="sm" variant="secondary" data-test="toggle-show" @click="show = !show">{{ show ? 'Hide' : 'Show' }}</BaseButton>
            <!-- Vue adds these classes at the right moments; Tailwind gives them their look -->
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                leave-active-class="transition duration-200 ease-in"
                leave-to-class="opacity-0 translate-y-2"
            >
                <p v-if="show" class="mt-3 rounded-lg bg-surface p-2 text-sm ring-1 ring-line" data-test="fading">I fade and slide.</p>
            </Transition>
        </div>

        <div class="panel">
            <p class="mb-2 text-xs font-semibold text-muted uppercase">animate-* (our keyframes)</p>
            <!-- :key changes → Vue re-creates the element → the animation plays again -->
            <span :key="wiggles" class="inline-block text-3xl" :class="wiggles && 'animate-wiggle'">🔔</span>
            <BaseButton size="sm" variant="secondary" class="ml-3" @click="wiggles++">Ring</BaseButton>
            <span class="ml-3 inline-block size-3 animate-ping rounded-full bg-brand-500 motion-reduce:animate-none"></span>
        </div>

        <div class="panel">
            <p class="mb-2 text-xs font-semibold text-muted uppercase">a modal (fade + pop)</p>
            <BaseButton size="sm" data-test="open-modal" @click="modalOpen = true">Open modal</BaseButton>
        </div>
    </div>

    <BaseModal v-model:open="modalOpen" title="Book this deal?">
        Dhaka → Bangkok for BDT 32,000. Press Esc or click outside to close.
        <template #footer>
            <BaseButton variant="secondary" @click="modalOpen = false">Cancel</BaseButton>
            <BaseButton data-test="modal-ok" @click="modalOpen = false">Book</BaseButton>
        </template>
    </BaseModal>
</template>
