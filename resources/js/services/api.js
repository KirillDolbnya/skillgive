const DEFAULT_TIMEOUT = 15_000;

export class ApiError extends Error {
    constructor(message, { status = 0, code = 'request_failed' } = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.code = code;
    }
}

function responseError(status) {
    if (status === 401) {
        return new ApiError('Не удалось подтвердить вход через Telegram. Закройте мини-приложение и откройте его снова.', {
            status,
            code: 'unauthorized',
        });
    }

    if (status === 422) {
        return new ApiError('Данные авторизации Telegram некорректны. Откройте мини-приложение заново.', {
            status,
            code: 'validation',
        });
    }

    if (status === 429) {
        return new ApiError('Слишком много попыток. Немного подождите и попробуйте снова.', { status });
    }

    return new ApiError(
        status >= 500
            ? 'Сервер временно недоступен. Попробуйте ещё раз чуть позже.'
            : 'Не удалось выполнить запрос. Попробуйте ещё раз.',
        { status },
    );
}

/** JSON API client. The access token lives only in this instance's memory. */
export function createApiClient({
    baseUrl = import.meta.env?.VITE_API_BASE_URL || '/api',
    fetchImpl = globalThis.fetch,
    timeoutMs: defaultTimeout = DEFAULT_TIMEOUT,
} = {}) {
    const base = baseUrl.replace(/\/+$/, '');
    let token = null;

    async function request(path, {
        method = 'GET',
        body,
        headers: customHeaders,
        signal,
        timeoutMs = defaultTimeout,
        authenticated = true,
    } = {}) {
        const controller = new AbortController();
        const abortRequest = () => controller.abort();
        let timedOut = false;
        const timer = setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, timeoutMs);

        signal?.addEventListener('abort', abortRequest, { once: true });
        if (signal?.aborted) controller.abort();

        const headers = new Headers(customHeaders);
        headers.set('Accept', 'application/json');
        if (body !== undefined) headers.set('Content-Type', 'application/json');
        if (authenticated && token) headers.set('Authorization', `Bearer ${token}`);

        try {
            const response = await fetchImpl(`${base}/${path.replace(/^\/+/, '')}`, {
                method,
                headers,
                credentials: 'same-origin',
                signal: controller.signal,
                ...(body === undefined ? {} : { body: JSON.stringify(body) }),
            });

            if (!response.ok) throw responseError(response.status);
            if (response.status === 204) return null;

            try {
                return await response.json();
            } catch {
                throw new ApiError('Сервер вернул некорректный ответ. Попробуйте ещё раз.', {
                    status: response.status,
                    code: 'invalid_response',
                });
            }
        } catch (error) {
            if (signal?.aborted) throw new DOMException('Запрос отменён.', 'AbortError');
            if (timedOut) {
                throw new ApiError('Сервер не ответил вовремя. Попробуйте ещё раз.', { code: 'timeout' });
            }
            if (error instanceof ApiError) throw error;
            throw new ApiError('Не удалось подключиться к серверу. Проверьте интернет и попробуйте ещё раз.', {
                code: 'network',
            });
        } finally {
            clearTimeout(timer);
            signal?.removeEventListener('abort', abortRequest);
        }
    }

    async function authenticate(initData, { signal } = {}) {
        const data = await request('/users/auth', {
            method: 'POST',
            body: { initData },
            signal,
            authenticated: false,
        });

        if (!data || !Number.isInteger(data.id) || !Number.isInteger(data.telegram_id)
            || !(typeof data.name === 'string' || data.name === null)
            || typeof data.token !== 'string' || !data.token) {
            throw new ApiError('Сервер вернул некорректные данные авторизации. Попробуйте ещё раз.', {
                code: 'invalid_response',
            });
        }

        return data;
    }

    return {
        request,
        authenticate,
        setToken(value) { token = value || null; },
        clearToken() { token = null; },
    };
}

export const api = createApiClient();
