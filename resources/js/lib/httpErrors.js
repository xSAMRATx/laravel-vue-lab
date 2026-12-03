/*
 * lib/httpErrors.js — ONE place that reacts to 401 / 403 / 419 / 429 from ANY axios call (level 54).
 * Flow: a request fails → this "response interceptor" runs before your own catch()
 *       → 401: clear the user + go to /login if the page needs a login
 *       → 403 / 419 / 429: show a toast
 *       → then the error goes on to your own code as usual.
 * Pass { quiet: true } in an axios call when you handle the error yourself (no toast, no redirect).
 */
import axios from 'axios';
import { useAuthStore } from '../stores/auth';
import { useToastStore } from '../stores/toast';

export function setupHttpErrors(router) {
    axios.interceptors.response.use(
        (response) => response, // success → nothing to do
        (error) => {
            const status = error.response?.status;
            const quiet = error.config?.quiet === true;

            if (!quiet) {
                const toast = useToastStore();

                if (status === 401) {
                    useAuthStore().setUser(null); // the session is gone (logged out, or it expired)
                    toast.show('Please log in to do that.', 'warning');
                    const route = router.currentRoute.value;
                    if (route.meta.requiresAuth) router.push({ name: 'login', query: { redirect: route.fullPath } });
                } else if (status === 403) {
                    toast.show(error.response.data?.message || "You don't have permission to do that.", 'danger');
                } else if (status === 419) {
                    toast.show('This page expired (CSRF). Refresh the page and try again.', 'warning');
                } else if (status === 429) {
                    toast.show('Too many tries — wait a moment and try again.', 'warning');
                }
            }

            return Promise.reject(error); // let the caller's own catch() run too
        },
    );
}
