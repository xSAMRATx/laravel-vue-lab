<!--
  Level 40 — Arbitrary values and when to use them
  Square brackets let you use ANY value Tailwind doesn't have: w-[137px], bg-[#1877f2], grid-cols-[auto_1fr].
  Spaces become underscores. Use them for one-offs (a brand colour from a logo, an exact size from a design).
  Using the same value 3+ times? Make it a token in @theme instead (level 34).
-->
<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <!-- exact colour + exact size -->
            <span class="rounded-lg bg-[#1877f2] px-3 py-1.5 text-sm font-semibold text-white">bg-[#1877f2] (Facebook blue)</span>
            <span class="grid h-[42px] w-[137px] place-items-center rounded-lg bg-subtle font-mono text-xs">w-[137px]</span>
        </div>

        <!-- a custom grid template -->
        <div class="grid grid-cols-[auto_1fr_auto] items-center gap-3 rounded-xl p-3 ring-1 ring-line">
            <span class="size-8 rounded-full bg-brand-500"></span>
            <span class="text-sm">grid-cols-[auto_1fr_auto]: icon · text that grows · price</span>
            <span class="font-semibold">৳32k</span>
        </div>

        <!-- a CSS function: font size that grows with the screen, but stays between 1.25rem and 2rem -->
        <p class="text-[clamp(1.25rem,4vw,2rem)] font-bold tracking-tight">text-[clamp(1.25rem,4vw,2rem)]</p>

        <!-- arbitrary PROPERTY: any CSS property in brackets -->
        <p class="rounded-xl bg-linear-to-r from-brand-500 to-partner-500 p-4 text-white [text-shadow:0_1px_8px_rgb(0_0_0/0.35)]">
            [text-shadow:…] — a property Tailwind has no class for
        </p>

        <!-- referencing a theme variable inside brackets -->
        <p class="rounded-xl border-l-4 border-[var(--color-brand-500)] bg-subtle p-3 text-sm">border-[var(--color-brand-500)]</p>
    </div>
</template>
