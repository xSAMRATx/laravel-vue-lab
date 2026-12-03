<!--
  components/base/BaseInput.vue — a labelled text field with an error message (level 42).
    <BaseInput v-model="title" label="Title" :error="errors.title" />

  Two Vue 3.5 helpers do the work:
  - defineModel() makes v-model work in ONE line.
    It replaces the old way: a `modelValue` prop + emit('update:modelValue', value) on every input.
  - useId() gives a unique id per input, so <label for="..."> always points at the right field
    (also safe with server-side rendering, unlike Math.random()).
-->
<script setup>
import { useId } from 'vue';

// Extra attributes (placeholder, type, data-test, min…) go to the <input>, not the wrapper <div>
defineOptions({ inheritAttrs: false });

const model = defineModel(); // the value from the parent's v-model, readable AND writable

const { label = '', error = '', hint = '' } = defineProps({
    label: String,
    error: String, // e.g. Laravel's 422 message
    hint: String,
});

const id = useId(); // e.g. "v-0-3"
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="label">{{ label }}</label>
        <input
            :id="id"
            v-model="model"
            v-bind="$attrs"
            class="input mt-1 w-full"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error || hint ? `${id}-help` : undefined"
        />
        <p v-if="error || hint" :id="`${id}-help`" class="mt-1 text-xs" :class="error ? 'text-danger' : 'text-muted'">
            {{ error || hint }}
        </p>
    </div>
</template>
