<!--
  Level 38 — State variants: hover, focus, group, peer, aria and data-*
  A variant = "apply this class only when…". You can stack them: dark:hover:bg-slate-800.
-->
<script setup>
import { ref } from 'vue';

const open = ref(false);
const liked = ref(false);
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <!-- hover: focus-visible: active: on the element itself -->
        <div class="panel">
            <p class="mb-2 text-xs font-semibold text-muted uppercase">hover / focus-visible / active</p>
            <button type="button" class="rounded-lg bg-surface px-3 py-2 text-sm ring-1 ring-line transition hover:bg-brand-50 hover:ring-brand-500 focus-visible:outline-2 focus-visible:outline-brand-500 active:scale-95 dark:hover:bg-brand-500/10">
                Hover, Tab to me, click me
            </button>
        </div>

        <!-- group: the PARENT is hovered → style a CHILD -->
        <a href="#" class="group panel block" @click.prevent>
            <p class="mb-2 text-xs font-semibold text-muted uppercase">group-hover</p>
            <span class="text-sm">Hover this whole box →</span>
            <span class="ml-1 inline-block transition group-hover:translate-x-1 group-hover:text-accent">✈</span>
        </a>

        <!-- peer: a SIBLING's state. The message shows only when the email is invalid. -->
        <label class="panel block">
            <span class="mb-2 block text-xs font-semibold text-muted uppercase">peer-user-invalid (type, then leave the field)</span>
            <input type="email" placeholder="type a wrong email" class="peer input w-full" data-test="peer-email" />
            <span class="mt-1 hidden text-xs text-danger peer-user-invalid:block" data-test="peer-error">
                That's not an email address.
            </span>
        </label>

        <!-- aria-* and data-*: style from the element's own state attributes -->
        <div class="panel">
            <p class="mb-2 text-xs font-semibold text-muted uppercase">aria-pressed / data-[state=open]</p>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    :aria-pressed="liked"
                    class="rounded-lg px-3 py-1.5 text-sm ring-1 ring-line transition aria-pressed:bg-red-50 aria-pressed:text-red-700 aria-pressed:ring-red-300 dark:aria-pressed:bg-red-500/10 dark:aria-pressed:text-red-300"
                    data-test="like"
                    @click="liked = !liked"
                >
                    {{ liked ? '♥ Liked' : '♡ Like' }}
                </button>
                <button
                    type="button"
                    :data-state="open ? 'open' : 'closed'"
                    class="rounded-lg px-3 py-1.5 text-sm ring-1 ring-line data-[state=open]:bg-brand-700 data-[state=open]:text-white"
                    data-test="data-state"
                    @click="open = !open"
                >
                    data-state="{{ open ? 'open' : 'closed' }}"
                </button>
            </div>
        </div>

        <!-- has-*: the parent changes when it CONTAINS something, here a checked checkbox -->
        <label class="panel flex cursor-pointer items-center gap-3 ring-1 ring-transparent has-checked:bg-brand-50 has-checked:ring-brand-500 sm:col-span-2 dark:has-checked:bg-brand-500/10">
            <input type="checkbox" class="size-4 accent-brand-600" data-test="has-check" />
            <span class="text-sm"><span class="font-mono text-xs">has-checked:</span> tick me — the whole row lights up, no JavaScript</span>
        </label>
    </div>
</template>
