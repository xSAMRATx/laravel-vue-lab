/*
 * stores/auth.js — WHO is logged in, shared by every page (level 50).
 * Flow: App.vue calls fetchUser() once → GET /api/user → 200 = user saved here, 401 = guest (user = null)
 *       → the header, router guard (router.js) and the auth levels all read this one store.
 * The session itself lives in an httpOnly cookie that Laravel controls; this store is only the "who".
 */
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import axios from 'axios';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);     // { id, name, email, roles: [...], permissions: [...] } or null
    const checked = ref(false); // have we asked Laravel at least once?

    const isLoggedIn = computed(() => user.value !== null);

    // "May I?" for the UI (level 53). Only hides/shows buttons — the server still checks every request.
    const can = (permission) => user.value?.permissions.includes(permission) ?? false;
    const hasRole = (role) => user.value?.roles.includes(role) ?? false;

    // Step 0 of every login/register: Laravel puts a fresh XSRF-TOKEN cookie in the browser (level 45)
    const csrf = () => axios.get('/sanctum/csrf-cookie');

    // Ask Laravel who we are. quiet: true = our own axios option: "a 401 here is normal, no toast" (level 54)
    let pending = null; // if two places ask at the same moment, they share ONE request
    function fetchUser() {
        pending ??= axios
            .get('/api/user', { quiet: true })
            .then(({ data }) => (user.value = data.user))
            .catch(() => (user.value = null)) // 401 → nobody is logged in (DevTools shows a red "401" line for guests: normal, not a bug)
            .finally(() => {
                checked.value = true;
                pending = null;
            });
        return pending;
    }

    async function login(form) {
        await pending; // a "who am I?" still on its way must not overwrite the new user afterwards
        await csrf();
        const { data } = await axios.post('/api/login', form, { quiet: true }); // 422/429 → the form shows them
        user.value = data.user;
        return data.user;
    }

    async function register(form) {
        await pending;
        await csrf();
        const { data } = await axios.post('/api/register', form, { quiet: true });
        user.value = data.user;
        return data.user;
    }

    async function logout() {
        await axios.post('/api/logout', null, { quiet: true }).catch(() => {}); // already logged out? fine
        user.value = null;
    }

    // For pages that called the API themselves (levels 46–48): "here is the user, update everyone"
    function setUser(newUser) {
        user.value = newUser;
        checked.value = true;
    }

    return { user, checked, isLoggedIn, can, hasRole, csrf, fetchUser, login, register, logout, setUser };
});
