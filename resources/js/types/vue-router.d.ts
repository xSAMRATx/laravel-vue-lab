/*
 * types/vue-router.d.ts — "typed router meta".
 * Tells your editor which keys are allowed in a route's meta: { … }, so to.meta.needsKey gets
 * autocompletion and a typo like to.meta.needKey is flagged. Nothing here runs in the browser.
 */
import 'vue-router';

declare module 'vue-router' {
    interface RouteMeta {
        /** The page is only open after level 26's "key" is saved in localStorage. */
        needsKey?: boolean;
        /** Only logged-in users (level 49). Guests are sent to /login?redirect=… */
        requiresAuth?: boolean;
        /** Only guests, e.g. the login page. Logged-in users are sent on. */
        guestOnly?: boolean;
    }
}

export {};
