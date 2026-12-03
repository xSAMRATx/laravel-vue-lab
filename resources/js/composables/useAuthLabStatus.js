/*
 * composables/useAuthLabStatus.js — "what is set up on this PC?" for the auth levels.
 * Flow: a level calls useAuthLabStatus() → GET /api/auth-lab/status (only the first time)
 *       → { demoUsers: true/false, social: { github, google } } shared by every level.
 */
import { ref } from 'vue';
import axios from 'axios';

const status = ref(null); // outside the function = ONE shared copy for the whole app
let request = null;

export function useAuthLabStatus() {
    request ??= axios.get('/api/auth-lab/status').then(({ data }) => (status.value = data));
    return status;
}
