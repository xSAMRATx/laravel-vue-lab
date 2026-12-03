/*
 * stores/lab.js — Pinia store for the lab itself: the level list and your progress.
 * Flow: Home / LevelPage call load() → GET /api/levels + GET /api/progress → saved here → every page reads it.
 * "Mark done" → markDone(n) → POST /api/progress/n → LevelProgress row in the database.
 */
import { defineStore } from 'pinia';
import axios from 'axios';

export const useLabStore = defineStore('lab', {
    state: () => ({
        modules: [],
        levels: [],
        done: [],      // numbers of finished levels, e.g. [1, 2, 5]
        loaded: false,
        error: '',
    }),

    getters: {
        builtLevels: (state) => state.levels.filter((level) => level.built),
        isDone: (state) => (number) => state.done.includes(number),
        level: (state) => (number) => state.levels.find((level) => level.number === number),
    },

    actions: {
        async load() {
            if (this.loaded) return; // already have it → no second request
            try {
                // Two requests at the same time, wait for both
                const [levels, progress] = await Promise.all([axios.get('/api/levels'), axios.get('/api/progress')]);
                this.modules = levels.data.modules;
                this.levels = levels.data.levels;
                this.done = progress.data.done;
                this.loaded = true;
            } catch (e) {
                this.error = 'Could not reach Laravel. Is `php artisan serve` running?';
            }
        },

        async markDone(number) {
            const { data } = await axios.post(`/api/progress/${number}`);
            this.done = data.done;
        },

        async undo(number) {
            const { data } = await axios.delete(`/api/progress/${number}`);
            this.done = data.done;
        },
    },
});
