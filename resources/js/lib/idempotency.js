import { ApiError } from '../services/api.js';

export function idempotencyHeaders(value) {
    if (typeof value !== 'string' || !value.trim() || value.length > 255) {
        throw new ApiError('Не удалось подготовить отправку. Обнови страницу и попробуй снова.', {
            code: 'missing_idempotency_key',
        });
    }
    return { 'X-Idempotency-Key': value };
}

export function createIdempotencyKey() {
    if (globalThis.crypto?.randomUUID) return globalThis.crypto.randomUUID();
    if (!globalThis.crypto?.getRandomValues) {
        throw new ApiError('Браузер не поддерживает безопасную отправку. Открой приложение через Telegram.', {
            code: 'unsupported_browser',
        });
    }
    const bytes = globalThis.crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    return Array.from(bytes, (byte, index) => `${[4, 6, 8, 10].includes(index) ? '-' : ''}${byte.toString(16).padStart(2, '0')}`).join('');
}
