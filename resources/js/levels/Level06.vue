<!--
  Level 6 — computed(): values worked out from other values
  A computed value recalculates by itself when anything it uses changes, and is cached otherwise.
-->
<script setup>
import { computed, ref } from 'vue';

const price = ref(32000);
const travellers = ref(2);
const promo = ref('');

const subtotal = computed(() => price.value * travellers.value);

// 10% off with the code "CSN10" — try it!
const discount = computed(() => (promo.value.trim().toUpperCase() === 'CSN10' ? Math.round(subtotal.value * 0.1) : 0));

const total = computed(() => subtotal.value - discount.value);

// Show numbers as "32,000"
const taka = (amount) => 'BDT ' + amount.toLocaleString('en-US');
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-3">
        <label class="block text-sm">Price per person
            <input v-model.number="price" type="number" min="0" class="mt-1 block w-full rounded border px-2 py-1" />
        </label>
        <label class="block text-sm">Travellers
            <input v-model.number="travellers" type="number" min="1" class="mt-1 block w-full rounded border px-2 py-1" />
        </label>
        <label class="block text-sm">Promo code
            <input v-model="promo" data-test="promo" placeholder="CSN10" class="mt-1 block w-full rounded border px-2 py-1" />
        </label>
    </div>

    <dl class="mt-4 space-y-1 text-sm">
        <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ taka(subtotal) }}</dd></div>
        <div class="flex justify-between text-emerald-700"><dt>Discount</dt><dd>− {{ taka(discount) }}</dd></div>
        <div class="flex justify-between border-t pt-1 text-base font-bold"><dt>Total</dt><dd data-test="total">{{ taka(total) }}</dd></div>
    </dl>
</template>
