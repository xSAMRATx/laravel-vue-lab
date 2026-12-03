<!--
  components/base/BaseButton.vue — one button for the whole app (level 36).
  The look comes from the .btn classes in resources/css/app.css; this component only picks WHICH ones.
  Use it as a button, or as a link with :to (RouterLink) or href (<a>).
    <BaseButton>Save</BaseButton>
    <BaseButton variant="secondary" size="sm" :to="{ name: 'home' }">Back</BaseButton>
-->
<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';

// Vue 3.5 "reactive props destructure": take props out with = defaults, and they STAY reactive.
// (Old way: const props = defineProps(...) and then props.variant everywhere.)
const {
    variant = 'primary',
    size = 'md',
    to = null,
    href = null,
    type = 'button',
} = defineProps({
    variant: { type: String, validator: (v) => ['primary', 'secondary', 'ghost', 'danger'].includes(v) },
    size: { type: String, validator: (v) => ['sm', 'md', 'lg'].includes(v) },
    to: [String, Object], // a RouterLink target → renders <RouterLink>
    href: String,         // a normal URL      → renders <a>
    type: String,         // button type: button / submit
});

// Which element to render, and ONLY the attributes that element needs.
// (Passing href="undefined" to a RouterLink would wipe out the href it builds itself.)
const tag = computed(() => (to ? RouterLink : href ? 'a' : 'button'));
const attrs = computed(() => (to ? { to } : href ? { href } : { type }));

// .btn (shape) + one colour + an optional size.
// `btn-${variant}` is safe here: .btn-primary etc. are written by hand in app.css, so they always exist.
// (Building UTILITY names like `bg-${colour}-500` is NOT safe — see level 41.)
const classes = computed(() => ['btn', `btn-${variant}`, { 'btn-sm': size === 'sm', 'btn-lg': size === 'lg' }]);
</script>

<template>
    <component :is="tag" v-bind="attrs" :class="classes">
        <slot />
    </component>
</template>
