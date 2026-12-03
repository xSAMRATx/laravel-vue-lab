/*
 * router.js — maps URLs to Vue pages (Vue Router).
 * Flow: Laravel sends app.blade.php for every URL (routes/web.php) → Vue Router reads the URL → shows the page below.
 * Levels 22–27 explain each part of this file.
 */
import { createRouter, createWebHistory } from 'vue-router';
import Home from './pages/Home.vue';
import LevelPage from './pages/LevelPage.vue';
import NotFound from './pages/NotFound.vue';
import DealDetail from './pages/demo/DealDetail.vue';
import SecretPage from './pages/demo/SecretPage.vue';

const routes = [
    { path: '/', name: 'home', component: Home },

    // :number is a route PARAM — /levels/7 gives route.params.number === '7' (level 23)
    { path: '/levels/:number(\\d+)', name: 'level', component: LevelPage },

    // Demo pages used by the router levels
    { path: '/demo/deals/:id(\\d+)', name: 'demo-deal', component: DealDetail },
    // meta = your own extra info on a route. Its allowed keys are typed in types/vue-router.d.ts
    { path: '/demo/secret', name: 'demo-secret', component: SecretPage, meta: { needsKey: true } },

    // LAZY route: this page's code is downloaded only when you open it (level 27)
    { path: '/demo/lazy', name: 'demo-lazy', component: () => import('./pages/demo/LazyPage.vue') },

    // Catch-all: any other URL shows the 404 page (keep this LAST) (level 27)
    { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFound },
];

const router = createRouter({
    history: createWebHistory(), // clean URLs like /levels/3 (no #)
    routes,
    scrollBehavior: () => ({ top: 0 }), // new page → start at the top
});

// NAVIGATION GUARD: runs before every page change (level 26)
router.beforeEach((to) => {
    if (to.meta.needsKey && localStorage.getItem('lab-key') !== 'yes') {
        // Not allowed → send them back to level 26 with a message in the query string
        return { name: 'level', params: { number: 26 }, query: { blocked: '1' } };
    }
    // returning nothing = "go ahead"
});

export default router;
