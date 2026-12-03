<!--
  Level 42 — Vue 3.5: defineModel() and useId() for form components
  Flow: parent ref → v-model="title" → BaseInput's defineModel() → <input v-model="model">
        → you type → model.value changes → the parent's ref changes. One line instead of a prop + emit pair.
  useId() (Vue 3.5) gives each BaseInput its own id, so the <label for> always matches — even with 3 inputs on a page.
-->
<script setup>
import { computed, ref } from 'vue';
import BaseInput from '../components/base/BaseInput.vue';
import QtyStepper from '../components/demo/QtyStepper.vue';

const title = ref('Dhaka → Bangkok');
const email = ref('');
const travellers = ref(2);

const emailError = computed(() => (email.value && !email.value.includes('@') ? 'An email needs an @.' : ''));
</script>

<template>
    <div class="grid gap-6 sm:grid-cols-2">
        <div class="space-y-4">
            <BaseInput v-model="title" label="Deal title" data-test="title" />
            <BaseInput v-model="email" label="Your email" type="email" placeholder="you@example.com" hint="We never share it." :error="emailError" data-test="email" />
            <div>
                <p class="label">Travellers</p>
                <QtyStepper v-model="travellers" :min="1" :max="9" label="Travellers" class="mt-1" />
            </div>
        </div>

        <!-- The parent's refs, live: they change because v-model goes both ways -->
        <div class="panel text-sm" data-test="model-preview">
            <p class="font-semibold">Parent refs</p>
            <p class="mt-2">title: {{ title }}</p>
            <p>email: {{ email || '—' }}</p>
            <p>travellers: {{ travellers }}</p>
            <p class="mt-3 text-xs text-muted">Inspect the inputs: each has its own id from useId(), like "v-0-1".</p>
        </div>
    </div>
</template>
