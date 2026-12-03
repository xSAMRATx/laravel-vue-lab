<!--
  components/demo/QtyStepper.vue — a − 2 + number picker with v-model (level 42).
    <QtyStepper v-model="travellers" :min="1" :max="9" />
  defineModel() replaces the old pair:
    props: ['modelValue']  +  emit('update:modelValue', value)
  Now `qty` is a ref: read qty.value, set qty.value = 3, and the parent's v-model updates.
-->
<script setup>
const qty = defineModel({ type: Number, default: 1 });

const { min = 0, max = 10, label = 'Quantity' } = defineProps({
    min: Number,
    max: Number,
    label: String,
});

function change(by) {
    qty.value = Math.min(max, Math.max(min, qty.value + by)); // stay between min and max
}
</script>

<template>
    <div class="inline-flex items-center rounded-xl bg-surface ring-1 ring-line" role="group" :aria-label="label">
        <button type="button" class="btn btn-ghost tap-40 rounded-r-none" :disabled="qty <= min" aria-label="Less" @click="change(-1)">−</button>
        <span class="w-10 text-center font-semibold tabular-nums" data-test="qty">{{ qty }}</span>
        <button type="button" class="btn btn-ghost tap-40 rounded-l-none" :disabled="qty >= max" aria-label="More" @click="change(1)">+</button>
    </div>
</template>
