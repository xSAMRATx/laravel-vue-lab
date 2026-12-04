/*
 * composables/useUrlState.js — list options that live in the URL (?search=bang&sort=price&page=2) — level 59 (and 60).
 * Flow: read  → route.query.sort (or the default when it's missing)
 *       write → router.push / router.replace with the new query → URL changes → route.query changes
 *             → the level's watch(route.query) loads the list again.
 * Why: reload, Back/Forward and a shared link all show the SAME list. The URL is the only copy of the state.
 *
 * Usage: const state = useUrlState({ search: '', sort: 'departs_on', page: 1 });
 *        state.sort.value          → read
 *        state.sort.value = 'price' → write (page goes back to 1)
 */
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';

export function useUrlState(defaults) {
    const route = useRoute();
    const router = useRouter();

    function write(key, value) {
        // Same value as now? Do nothing (otherwise "page" would be reset to 1 for no reason).
        if (String(route.query[key] ?? defaults[key]) === String(value ?? '')) return;

        const query = { ...route.query, [key]: value };
        if (key !== 'page') delete query.page; // a new filter starts again on page 1

        // Leave defaults and empty values out of the URL: /levels/59?sort=price instead of ?search=&city=&sort=price…
        for (const [name, fallback] of Object.entries(defaults)) {
            if (query[name] === '' || query[name] == null || String(query[name]) === String(fallback)) delete query[name];
        }

        // push = a new Back-button step (changing pages). replace = no new step (typing, so Back isn't 7 keystrokes).
        const method = key === 'page' ? 'push' : 'replace';
        router[method]({ query });
    }

    // One computed ref per option, with get + set, so v-model works on it directly.
    const state = {};
    for (const [key, fallback] of Object.entries(defaults)) {
        state[key] = computed({
            get: () => {
                const value = route.query[key] ?? fallback;
                return typeof fallback === 'number' ? Number(value) || fallback : String(value); // ?page=2 is the text "2"
            },
            set: (value) => write(key, value),
        });
    }
    return state;
}
