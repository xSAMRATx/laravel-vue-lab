/*
 * stores/counter.js — a Pinia "options" store (levels 28 and 29).
 * state = the data, getters = computed values from it, actions = functions that change it.
 * Any component that calls useCounterStore() gets the SAME store — that's how they share data.
 */
import { defineStore } from 'pinia';

export const useCounterStore = defineStore('counter', {
    state: () => ({
        count: 0,
        history: [], // every change, newest first
    }),

    getters: {
        double: (state) => state.count * 2,
        isBig: (state) => state.count >= 10,
    },

    actions: {
        add(amount = 1) {
            this.count += amount;
            this.history.unshift(`${amount > 0 ? '+' : ''}${amount} → ${this.count}`);
        },
        reset() {
            this.count = 0;
            this.history = [];
        },
    },
});
