import { configureEcho, echoIsConfigured } from '@laravel/echo-vue';
import { api } from './api.js';

let configuredToken = null;

function echoConfig() {
    const env = import.meta.env || {};
    const key = env.VITE_REVERB_APP_KEY;

    if (typeof key !== 'string' || !key) return null;

    const apiBase = String(env.VITE_API_BASE_URL || '/api').replace(/\/+$/, '');
    const forceTLS = window.location.protocol === 'https:';
    const port = Number(window.location.port) || (forceTLS ? 443 : 80);

    return {
        broadcaster: 'reverb',
        key,
        wsHost: window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS,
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
