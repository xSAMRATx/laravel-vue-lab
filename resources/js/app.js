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

const app = createApp(App); // App.vue is the root component (header + <RouterView />)

app.use(createPinia()); // shared state (stores/*.js), module 4
app.use(router);        // which page to show for which URL (router.js), module 3
app.use(VueQueryPlugin); // TanStack Query: API caching (level 32)

app.mount('#app');      // Vue takes over <div id="app"> in app.blade.php
