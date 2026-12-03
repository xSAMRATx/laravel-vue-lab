<!--
  Level 31 — A real-world store: a travel cart that survives reloads
  Deals come from the deals store (level 30); the cart lives in stores/cart.js and saves itself to localStorage.
-->
<script setup>
import { onMounted } from 'vue';
import { useDealsStore } from '../stores/deals';
import { useCartStore } from '../stores/cart';

const dealsStore = useDealsStore();
const cart = useCartStore();
onMounted(() => dealsStore.fetch());

const taka = (amount) => 'BDT ' + amount.toLocaleString('en-US');
</script>

<template>
    <div class="grid gap-4 md:grid-cols-2">
        <ul class="divide-y">
            <li v-for="deal in dealsStore.activeDeals" :key="deal.id" class="flex items-center justify-between py-2">
                <span>{{ deal.title }} <span class="text-sm text-slate-500">{{ deal.price_label }}</span></span>
                <button type="button" class="rounded bg-emerald-600 px-2 py-0.5 text-sm text-white" data-test="add-to-cart" @click="cart.add(deal)">Add</button>
            </li>
        </ul>

        <div class="rounded bg-slate-50 p-3">
            <p class="font-semibold">Cart · <span data-test="cart-count">{{ cart.count }}</span> item(s)</p>
            <ul class="mt-2 space-y-1 text-sm">
                <li v-for="item in cart.items" :key="item.id" class="flex justify-between gap-2">
                    <span>{{ item.qty }} × {{ item.title }}</span>
                    <button type="button" class="text-red-600" @click="cart.remove(item.id)">remove</button>
                </li>
            </ul>
            <p class="mt-2 border-t pt-2 font-bold">Total: <span data-test="cart-total">{{ taka(cart.total) }}</span></p>
            <button v-if="cart.count" type="button" class="mt-2 text-sm text-slate-500 underline" @click="cart.clear">Empty cart</button>
        </div>
    </div>
    <p class="mt-3 text-sm text-slate-500">Press F5: the cart is still there (localStorage key "lab-cart").</p>
</template>
