import { getCurrentScope, onScopeDispose, readonly, shallowRef } from 'vue';
import { api } from '../services/api.js';
import { getPreviewViewer } from '../lib/browserPreview.js';

/** Does not trust initDataUnsafe: user data is read only from the backend response. */
export function createTelegramAuth({ initData = '', client = api, previewMode = false } = {}) {
    const preview = previewMode && !initData;
    const status = shallowRef(initData ? 'loading' : preview ? 'authenticated' : 'unauthenticated');
    const user = shallowRef(preview ? getPreviewViewer() : null);
    const error = shallowRef('');
    let pending = null;
    let controller = null;
    let disposed = false;

    function authenticate() {
        if (disposed || (!initData && !preview)) return Promise.resolve(null);
        if (preview) return Promise.resolve(user.value);
        if (pending) return pending;
        if (status.value === 'authenticated') return Promise.resolve(user.value);

        status.value = 'loading';
        error.value = '';
        client.clearToken();
        controller = new AbortController();

        pending = Promise.resolve()
            .then(() => disposed ? null : client.authenticate(initData, { signal: controller.signal }))
            .then((data) => {
                if (disposed) return null;
                client.setToken(data.token);
                user.value = { id: data.id, telegram_id: data.telegram_id, name: data.name };
                status.value = 'authenticated';
                return user.value;
            })
            .catch((cause) => {
                if (disposed) return null;
                status.value = 'error';
                error.value = cause?.name === 'ApiError'
                    ? cause.message
                    : 'Не удалось войти через Telegram. Проверьте соединение и попробуйте ещё раз.';
                return null;
            })
            .finally(() => {
                pending = null;
                controller = null;
            });

        return pending;
    }

    function dispose() {
        disposed = true;
        controller?.abort();
        client.clearToken();
    }

    function updateUser(profile) {
        if (!user.value || !profile || typeof profile !== 'object') return;
        user.value = { ...user.value, ...profile };
    }

    return {
        status: readonly(status),
        user: readonly(user),
        error: readonly(error),
        authenticate,
        retry: authenticate,
        updateUser,
        dispose,
    };
}

export function useTelegramAuth(options = {}) {
    const auth = createTelegramAuth(options);
    if (getCurrentScope()) onScopeDispose(auth.dispose);
    void auth.authenticate();
    return auth;
}
