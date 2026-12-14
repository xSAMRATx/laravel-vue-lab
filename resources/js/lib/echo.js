/*
 * lib/echo.js (levels 80-82) - one place that creates the Laravel Echo client.
 * Echo is the browser half of broadcasting: it keeps a WebSocket open to the
 * Reverb server and turns pushed events into .listen(...) callbacks in Vue.
 * It needs pusher-js underneath because Reverb speaks the Pusher protocol.
 * Returns null when the VITE_REVERB_* values are missing, so pages can show
 * setup help + the polling fallback instead of breaking (like Socialite, 55).
 */
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import axios from 'axios';

window.Pusher = Pusher; // Echo's reverb driver expects Pusher to be global

export function createLabEcho(onState) {
    const key = import.meta.env.VITE_REVERB_APP_KEY;
    if (!key) return null; // no .env values yet -> caller shows the setup steps

    const port = Number(import.meta.env.VITE_REVERB_PORT ?? 8080);
    const echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: import.meta.env.VITE_REVERB_HOST ?? 'localhost',
        wsPort: port,
        wssPort: port,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
        enabledTransports: ['ws', 'wss'],
        // Private/presence channels (level 82): pusher-js asks Laravel "may this
        // user join?" via POST /broadcasting/auth. Using axios means our session
        // cookie + XSRF header (bootstrap.js) ride along automatically.
        authorizer: (channel) => ({
            authorize(socketId, callback) {
                axios
                    .post('/broadcasting/auth', { socket_id: socketId, channel_name: channel.name }, { quiet: true })
                    .then((response) => callback(false, response.data))
                    .catch((error) => callback(true, error));
            },
        }),
    });

    // connecting / connected / unavailable / failed / disconnected
    echo.connector.pusher.connection.bind('state_change', ({ current }) => onState?.(current));
    return echo;
}
