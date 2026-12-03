/*
 * stores/toast.js — small pop-up messages at the bottom of the screen (level 54).
 * Flow: anything calls toast.show('…', 'danger') → the message is added here → ToastHost.vue shows it
 *       → it disappears by itself after 5 seconds.
 */
import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useToastStore = defineStore('toast', () => {
    const items = ref([]); // [{ id, text, tone }]
    let nextId = 1;

    function show(text, tone = 'info') {
        const id = nextId++;
        items.value.push({ id, text, tone });
        setTimeout(() => close(id), 5000);
    }

    function close(id) {
        items.value = items.value.filter((item) => item.id !== id);
    }

    return { items, show, close };
});
