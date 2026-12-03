/*
 * bootstrap.js — sets up axios (the library Vue uses to call Laravel).
 * Flow: app.js imports this first → every axios call after that uses these settings.
 */
import axios from 'axios';

// Tells Laravel "this is an AJAX call" → errors come back as JSON instead of an HTML error page.
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';

// Sanctum SPA login (level 45):
// - withCredentials: send and receive cookies (the session cookie that keeps you logged in).
// - withXSRFToken: copy the XSRF-TOKEN cookie into the X-XSRF-TOKEN header on every POST/PUT/DELETE,
//   so Laravel's CSRF check passes. (Same-origin apps get this automatically; this makes it explicit.)
axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;

window.axios = axios;
