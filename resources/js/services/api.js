const DEFAULT_TIMEOUT = 15_000;

export class ApiError extends Error {
    constructor(message, { status = 0, code = 'request_failed', fieldErrors = {} } = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.code = code;
        this.fieldErrors = fieldErrors;
        this.errors = fieldErrors;
    }
}

const DOMAIN_ERRORS = new Map([
    ['Данная услуга находится на модерации', ['service_locked', 'Услуга сейчас на модерации. Дождись решения или отмени заявку на изменение.']],
    ['Нельзя удалить одобренную или отклоненную заявку', ['submission_closed', 'Удалить можно только заявку, которая ещё находится на модерации.']],
    ['Нельзя редактировать заявку, которая уже прошла модерацию.', ['submission_closed', 'Эта заявка уже рассмотрена. Для новых изменений создай новую заявку.']],
    ['У услуги не может быть больше 10 изображений.', ['image_limit', 'У услуги может быть не больше 10 изображений.']],
    ['Заявка была изменена автором. Обновите страницу, чтобы увидеть актуальную версию.', ['conflict', 'Заявка изменилась. Обнови страницу и попробуй снова.']],
    ['Ключ идемпотентности X-Idempotency-Key уже был использован.', ['idempotency_conflict', 'Этот запрос уже отправлялся с другими данными. Обнови страницу и попробуй снова.']],
]);

// Only known form fields and fixed UI messages are exposed; server diagnostics stay private.
function validationErrors(errors) {
    if (!errors || typeof errors !== 'object' || Array.isArray(errors)) return {};
    const messages = {
        title: 'Укажи название услуги длиной до 255 символов.',
        description: 'Добавь описание услуги длиной до 3000 символов.',
        price: 'Укажи целую положительную цену в рублях.',
        category_id: 'Выбери категорию из списка.',
        service_id: 'Проверь выбранную услугу и укажи изменения.',
        images: 'Можно добавить от 1 до 10 изображений.',
        name: 'Имя должно содержать от 3 до 255 символов.',
        description: 'Описание должно содержать от 3 до 1000 символов.',
        payload: 'Измени хотя бы одно поле перед отправкой.',
        initData: 'Открой мини-приложение заново через Telegram.',
    };
    const result = {};

    for (const [field, values] of Object.entries(errors)) {
        if (!Array.isArray(values) || !values.some((value) => typeof value === 'string')) continue;
        const key = /^images\.\d+$/.test(field) ? 'image' : field;
        let message = key === 'image'
            ? 'Проверь изображение: нужен JPG или PNG размером до 5 МБ.'
            : Object.hasOwn(messages, key) ? messages[key] : undefined;
        if (key === 'price' && values.some((value) => typeof value === 'string' && /(?:at least|не менее|минимум)\s+100\b/i.test(value))) {
            message = 'Цена должна быть не меньше 100 ₽.';
        }
        if (message) result[field] = [message];
    }

    return result;
}

function responseError(status, payload, isAuthentication) {
    if (status === 401) {
        return new ApiError('Не удалось подтвердить вход через Telegram. Закройте мини-приложение и откройте его снова.', {
            status,
            code: 'unauthorized',
        });
    }

    const domain = status < 500 && DOMAIN_ERRORS.get(payload?.message);
    if (domain) return new ApiError(domain[1], { status, code: domain[0] });

    if (status === 422) {
        return new ApiError(isAuthentication
            ? 'Данные авторизации Telegram некорректны. Открой мини-приложение заново.'
            : 'Проверь поля формы и попробуй отправить её снова.', {
            status,
            code: 'validation',
            fieldErrors: validationErrors(payload?.errors),
        });
    }

    if (status === 403) {
        return new ApiError('Это действие недоступно для твоего аккаунта.', { status, code: 'forbidden' });
    }

    if (status === 404) {
        return new ApiError('Объект не найден. Возможно, он был удалён.', { status, code: 'not_found' });
    }

    if (status === 409) {
        return new ApiError('Данные изменились. Обнови страницу и попробуй снова.', { status, code: 'conflict' });
    }

    if (status === 413) {
        return new ApiError('Файлы слишком большие. Выбери изображения размером до 5 МБ.', { status, code: 'file_too_large' });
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

/** JSON / multipart API client. The access token lives only in this instance's memory. */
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

        try {
            const multipart = typeof FormData !== 'undefined' && body instanceof FormData;
            const headers = new Headers(customHeaders);
            headers.set('Accept', 'application/json');
            if (multipart) headers.delete('Content-Type');
            else if (body !== undefined) headers.set('Content-Type', 'application/json');
            if (authenticated && token) headers.set('Authorization', `Bearer ${token}`);

            const response = await fetchImpl(`${base}/${path.replace(/^\/+/, '')}`, {
                method,
                headers,
                credentials: 'same-origin',
                signal: controller.signal,
                ...(body === undefined ? {} : { body: multipart ? body : JSON.stringify(body) }),
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => null);
                throw responseError(response.status, payload, !authenticated);
            }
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
        getToken() { return token; },
        setToken(value) { token = value || null; },
        clearToken() { token = null; },
    };
}

export const api = createApiClient();
