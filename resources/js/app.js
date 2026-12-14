/*
 * app.js — the starting point of the whole frontend.
 * Flow: app.blade.php (@vite) → this file → creates the Vue app → adds Router + Pinia → mounts on <div id="app">.
 */
import './bootstrap';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import { VueQueryPlugin } from '@tanstack/vue-query';
import App from './App.vue';
import router from './router';
import { setupHttpErrors } from './lib/httpErrors';
import { i18n } from './lib/i18n'; // level 90: English/বাংলা (demo panel only)

const app = createApp(App); // App.vue is the root component (header + <RouterView />)

app.use(createPinia()); // shared state (stores/*.js), module 4
app.use(router);        // which page to show for which URL (router.js), module 3
app.use(VueQueryPlugin); // TanStack Query: API caching (level 32)
app.use(i18n);           // vue-i18n translations (level 90)

setupHttpErrors(router); // one place for 401 / 403 / 419 / 429 from any axios call (level 54)

app.mount('#app');      // Vue takes over <div id="app"> in app.blade.php
