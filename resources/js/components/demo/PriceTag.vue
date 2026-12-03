<!--
  components/demo/PriceTag.vue — shows a price, used by level 43 to show "reactive props destructure".
  Vue 3.5: `const { price } = defineProps(...)` stays reactive. Before 3.5 this LOST reactivity,
  so you had to write props.price or toRefs(props).
-->
<script setup>
import { computed, watch } from 'vue';

const { price, currency = 'BDT' } = defineProps({
    price: { type: Number, required: true },
    currency: String,
});

const label = computed(() => `${currency} ${price.toLocaleString('en-US')}`);

const emit = defineEmits({ changed: (value) => typeof value === 'number' });

// To WATCH a destructured prop, pass a getter: () => price (not price itself)
watch(() => price, (value) => emit('changed', value));
</script>

<template>
    <span class="badge badge-brand text-sm" data-test="price-tag">{{ label }}</span>
</template>
