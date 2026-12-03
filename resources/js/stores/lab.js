/*
 * stores/lab.js — Pinia setup store for the lab itself: the level list and your progress.
 * Flow: App.vue calls load() → GET /api/levels + GET /api/progress → saved here → every page reads it.
 * "Mark done" → markDone(n) → POST /api/progress/n → LevelProgress row in the database.
 */
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import axios from 'axios';

export const useLabStore = defineStore('lab', () => {
    const modules = ref([]);
    const levels = ref([]);
    const done = ref([]); // numbers of finished levels, e.g. [1, 2, 5]
    const loaded = ref(false);
    const error = ref('');

    const builtLevels = computed(() => levels.value.filter((level) => level.built));

    // Plain functions work like "getters with an argument": lab.isDone(3)
    const isDone = (number) => done.value.includes(number);
    const level = (number) => levels.value.find((item) => item.number === number);

    async function load() {
        if (loaded.value) return; // already have it → no second request
        try {
            // Two requests at the same time, wait for both
            const [levelsRes, progressRes] = await Promise.all([axios.get('/api/levels'), axios.get('/api/progress')]);
            modules.value = levelsRes.data.modules;
            levels.value = levelsRes.data.levels;
            done.value = progressRes.data.done;
            loaded.value = true;
        } catch {
            error.value = 'Could not reach Laravel. Is `php artisan serve` running?';
        }
    }

    async function markDone(number) {
        done.value = (await axios.post(`/api/progress/${number}`)).data.done;
    }

    async function undo(number) {
        done.value = (await axios.delete(`/api/progress/${number}`)).data.done;
    }

    return { modules, levels, done, loaded, error, builtLevels, isDone, level, load, markDone, undo };
});
