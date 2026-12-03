<!--
  Level 35 — Your own utilities with @utility
  Flow: app.css @utility glass { … } → you can write class="glass", and also hover:glass, md:glass, dark:glass.
  Utilities = one job each. If it needs many classes together, that's a component (level 36).
-->
<script setup>
import { ref } from 'vue';

const big = ref(false);
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <!-- glass: see-through surface + blur (the sticky header uses it too) -->
        <div class="relative overflow-hidden rounded-xl p-6">
            <div class="absolute inset-0 bg-linear-to-br from-brand-400 to-partner-500"></div>
            <div class="glass relative rounded-lg p-4 text-sm ring-1 ring-white/30">class="glass"</div>
        </div>

        <!-- text-gradient: brand → partner colour -->
        <div class="grid place-items-center rounded-xl p-6 ring-1 ring-line">
            <p class="text-gradient text-3xl font-black tracking-tight">text-gradient</p>
        </div>

        <!-- bg-dots: a dotted grid -->
        <div class="bg-dots grid h-28 place-items-center rounded-xl ring-1 ring-line">
            <span class="rounded bg-surface px-2 py-1 font-mono text-xs">bg-dots</span>
        </div>

        <!-- tap-*: a utility with a VALUE, made with --value(integer) in app.css -->
        <div class="flex items-center justify-center gap-3 rounded-xl p-6 ring-1 ring-line">
            <button type="button" class="tap-32 rounded-lg bg-subtle text-xs" data-test="tap-small">32</button>
            <button
                type="button"
                class="rounded-lg bg-brand-700 text-xs text-white transition-all"
                :class="big ? 'tap-64' : 'tap-44'"
                data-test="tap-toggle"
                @click="big = !big"
            >
                {{ big ? 'tap-64' : 'tap-44' }}
            </button>
        </div>
    </div>
</template>
