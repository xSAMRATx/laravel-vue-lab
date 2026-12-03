/*
 * stores/cart.js — a "setup" store (level 31): the same as an options store, written like <script setup>.
 * ref() = state, computed() = getters, function = actions. It also SAVES itself to localStorage,
 * so the cart survives a page reload.
 */
import { defineStore } from 'pinia';
import { computed, ref, watch } from 'vue';

export const useCartStore = defineStore('cart', () => {
    // Start from what was saved last time (or an empty cart)
    const items = ref(JSON.parse(localStorage.getItem('lab-cart') ?? '[]'));

    const count = computed(() => items.value.reduce((sum, item) => sum + item.qty, 0));
    const total = computed(() => items.value.reduce((sum, item) => sum + item.qty * item.price, 0));

    function add(deal) {
        const line = items.value.find((item) => item.id === deal.id);
        line ? line.qty++ : items.value.push({ id: deal.id, title: deal.title, price: deal.price, qty: 1 });
    }

    function remove(id) {
        items.value = items.value.filter((item) => item.id !== id);
    }

    function clear() {
        items.value = [];
    }

    // Every change (deep = also changes inside items) → save to localStorage
    watch(items, (value) => localStorage.setItem('lab-cart', JSON.stringify(value)), { deep: true });

    return { items, count, total, add, remove, clear };
});
