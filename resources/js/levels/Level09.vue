<!--
  Level 9 — Package: VueUse (@vueuse/core)
  Solves: the small things every app re-writes — saving to localStorage, mouse position, dark mode, debounce, clipboard…
  Install: npm install @vueuse/core
  Each "useXxx" function returns refs, so it works like your own ref()/computed().
-->
<script setup>
import { ref } from 'vue';
import { refDebounced, useClipboard, useLocalStorage, useMouse } from '@vueuse/core';

// 1) A ref that SAVES itself to localStorage — reload the page and it's still there
const note = useLocalStorage('lab-note', 'Dhaka → Bangkok in March');

// 2) Mouse position as reactive x / y refs
const { x, y } = useMouse();

// 3) Debounce in one line (compare with the hand-written timer in level 7)
const search = ref('');
const slowSearch = refDebounced(search, 500);

// 4) Copy to clipboard (copied is true for 1.5 s afterwards)
const { copy, copied, isSupported } = useClipboard();
</script>

<template>
    <div class="space-y-4">
        <label class="block text-sm">useLocalStorage — type, then press F5
            <input v-model="note" data-test="vueuse-note" class="mt-1 block w-full rounded border px-2 py-1" />
        </label>

        <p class="text-sm">useMouse: x = <span class="font-mono">{{ x }}</span>, y = <span class="font-mono">{{ y }}</span></p>

        <label class="block text-sm">refDebounced — shown 0.5 s after you stop typing
            <input v-model="search" data-test="vueuse-search" class="mt-1 block w-full rounded border px-2 py-1" />
            <span class="text-slate-500">Debounced value: <strong data-test="vueuse-debounced">{{ slowSearch }}</strong></span>
        </label>

        <button v-if="isSupported" type="button" class="rounded bg-slate-200 px-3 py-1 text-sm" @click="copy(note)">
            {{ copied ? 'Copied!' : 'Copy the note (useClipboard)' }}
        </button>
    </div>
</template>
