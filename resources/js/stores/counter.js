/*
 * stores/counter.js — a Pinia "setup" store (levels 28 and 29).
 * Written like <script setup>: ref() = state, computed() = getters, function = actions.
 * (The older "options" style was defineStore('counter', { state, getters, actions }) with `this` — see level 44.)
 * Any component that calls useCounterStore() gets the SAME store — that's how they share data.
 */
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

export const useCounterStore = defineStore('counter', () => {
    // state
    const count = ref(0);
    const history = ref([]); // every change, newest first

    // getters = computed values from the state
    const double = computed(() => count.value * 2);
    const isBig = computed(() => count.value >= 10);

    // actions = functions that change the state
    function add(amount = 1) {
        count.value += amount;
        history.value.unshift(`${amount > 0 ? '+' : ''}${amount} → ${count.value}`);
    }
    function reset() {
        count.value = 0;
        history.value = [];
    }

    // Everything you return is public: state, getters and actions
    return { count, history, double, isBig, add, reset };
});
