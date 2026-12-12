import { configureEcho, echoIsConfigured } from '@laravel/echo-vue';
import { api } from './api.js';

let configuredToken = null;

function echoConfig() {
    const env = import.meta.env || {};
    const key = env.VITE_REVERB_APP_KEY;
    const wsHost = env.VITE_REVERB_HOST;

    if (typeof key !== 'string' || !key || typeof wsHost !== 'string' || !wsHost) return null;

    const apiBase = String(env.VITE_API_BASE_URL || '/api').replace(/\/+$/, '');
    const port = Number(env.VITE_REVERB_PORT);
    const scheme = env.VITE_REVERB_SCHEME || 'https';

    return {
        broadcaster: 'reverb',
        key,
        wsHost,
        wsPort: Number.isInteger(port) && port > 0 ? port : 80,
        wssPort: Number.isInteger(port) && port > 0 ? port : 443,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: `${apiBase}/broadcasting/auth`,
        bearerToken: api.getToken(),
        auth: { headers: { Accept: 'application/json' } },
    };
}

/** Configure Echo after Telegram auth has placed the API bearer token in memory. */
export function configureAppEcho() {
    const config = echoConfig();
    if (!config || !config.bearerToken) return false;
    if (configuredToken === config.bearerToken && echoIsConfigured()) return true;

    configureEcho(config);
    configuredToken = config.bearerToken;
    return true;
}

export function isAppEchoConfigured() {
    return Boolean(configuredToken && echoIsConfigured());
}
