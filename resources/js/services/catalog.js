import { api, ApiError } from './api.js';

const empty = (value) => value === undefined || value === null
    || (typeof value === 'string' && value.trim() === '');

function invalidFilter(field, message) {
    return new ApiError(message, { code: 'validation', fieldErrors: { [field]: [message] } });
}

function integer(value, minimum, field, message) {
    const text = typeof value === 'string' ? value.trim() : String(value);
    const number = Number(text);
    if (!['string', 'number'].includes(typeof value) || !/^\d+$/.test(text)
        || !Number.isSafeInteger(number) || number < minimum) {
        throw invalidFilter(field, message);
    }
    return number;
}

function resourceId(value) {
    return integer(value, 1, 'id', 'Выбери существующую услугу или исполнителя.');
}

function catalogQuery(filters) {
    const query = new URLSearchParams();
    const values = filters || {};
    const numbers = {};
    for (const [field, minimum, message] of [
        ['category_id', 1, 'Выбери категорию из списка.'],
        ['min_price', 0, 'Минимальная цена должна быть целым неотрицательным числом.'],
        ['max_price', 0, 'Максимальная цена должна быть целым неотрицательным числом.'],
    ]) {
        if (empty(values[field])) continue;
        numbers[field] = integer(values[field], minimum, field, message);
        query.set(field, String(numbers[field]));
    }
    if (numbers.min_price !== undefined && numbers.max_price !== undefined
        && numbers.max_price < numbers.min_price) {
        throw invalidFilter('max_price', 'Максимальная цена не может быть меньше минимальной.');
    }
    if (!empty(values.search)) {
        if (typeof values.search !== 'string' || [...values.search.trim()].length > 255) {
            throw invalidFilter('search', 'Введи поисковый запрос длиной до 255 символов.');
        }
        query.set('search', values.search.trim());
    }
    if (!empty(values.page)) {
        query.set('page', String(integer(values.page, 1, 'page', 'Номер страницы должен быть положительным целым числом.')));
    }
    return query.toString();
}

function validPagination(meta) {
    return meta && ['current_page', 'last_page', 'per_page'].every((field) => (
        Number.isSafeInteger(meta[field]) && meta[field] >= 1
    )) && Number.isSafeInteger(meta.total) && meta.total >= 0
        && typeof meta.has_more_pages === 'boolean';
}

/** Catalog responses keep Laravel's data/meta and field names, without extra detail requests. */
export function createCatalogApi(client = api) {
    async function listServices(filters = {}, { signal } = {}) {
        const query = catalogQuery(filters);
        const response = await client.request(`/services${query ? `?${query}` : ''}`, { signal });
        if (!Array.isArray(response?.data) || !validPagination(response?.meta)) {
            throw new ApiError('Сервер вернул некорректный каталог. Попробуй обновить страницу.', {
                code: 'invalid_response',
            });
        }
        return response;
    }

    function getService(id, { signal } = {}) {
        return client.request(`/services/${resourceId(id)}`, { signal });
    }

    function getPerformer(userId, { signal } = {}) {
        return client.request(`/users/${resourceId(userId)}`, { signal });
    }

    return { listServices, getService, getPerformer };
}

export const catalogApi = createCatalogApi();
export const { listServices, getService, getPerformer } = catalogApi;
