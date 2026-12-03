<!--
  Level 43 — Vue 3.5: useTemplateRef() and reactive props destructure
  useTemplateRef('search') finds the element with ref="search" — the modern way to touch the DOM
  (focus a field, measure a box). Old way: this.$refs.search, or a ref() with the SAME name as the attribute.
-->
<script setup>
import { onMounted, ref, useTemplateRef } from 'vue';
import { useElementSize } from '@vueuse/core';
import PriceTag from '../components/demo/PriceTag.vue';
import BaseButton from '../components/base/BaseButton.vue';

const search = useTemplateRef('search'); // → the <input ref="search"> element (null until mounted)
const box = useTemplateRef('box');
const { width } = useElementSize(box);    // VueUse measures the box and updates on resize

onMounted(() => search.value?.focus({ preventScroll: true })); // the element exists from onMounted on

const price = ref(32000);
const changes = ref(0);
</script>

<template>
    <div class="grid gap-6 sm:grid-cols-2">
        <div class="space-y-3">
            <p class="label">useTemplateRef → focus</p>
            <input ref="search" class="input w-full" placeholder="I was focused on mount" data-test="search" />
            <div class="flex gap-2">
                <BaseButton size="sm" variant="secondary" data-test="focus" @click="search?.focus()">Focus it again</BaseButton>
                <BaseButton size="sm" variant="ghost" @click="search?.select()">Select the text</BaseButton>
            </div>

            <div ref="box" class="panel resize-x overflow-hidden text-sm" data-test="measured">
                Drag my bottom-right corner — width: <strong>{{ Math.round(width) }}px</strong>
            </div>
        </div>

        <div class="space-y-3">
            <p class="label">Reactive props destructure</p>
            <PriceTag :price="price" @changed="changes++" />
            <div class="flex gap-2">
                <BaseButton size="sm" data-test="price-up" @click="price += 1000">+ 1,000</BaseButton>
                <BaseButton size="sm" variant="secondary" @click="price -= 1000">− 1,000</BaseButton>
            </div>
            <p class="text-sm text-muted">The child's watch(() => price) fired <strong class="text-ink" data-test="changes">{{ changes }}</strong> times.</p>
        </div>
    </div>
</template>
