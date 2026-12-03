/*
 * bootstrap.js — sets up axios (the library Vue uses to call Laravel).
 * Flow: app.js imports this first → every axios call after that uses these settings.
 */
import axios from 'axios';

// Tells Laravel "this is an AJAX call" → errors come back as JSON instead of an HTML error page.
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';

window.axios = axios;
