import { api, ApiError } from './api.js';
import { createIdempotencyKey, idempotencyHeaders } from '../lib/idempotency.js';
import { isBrowserPreviewMode, previewCategories } from '../lib/browserPreview.js';

export { createIdempotencyKey };

const SUBMISSION_FIELDS = ['title', 'description', 'price', 'category_id', 'images'];

function resourceId(value) {
    if (!/^\d+$/.test(String(value)) || !Number.isSafeInteger(Number(value)) || Number(value) < 1) {
        throw new ApiError('Объект не найден. Вернись к списку и выбери его снова.', {
            code: 'invalid_id',
            status: 404,
        });
    }
    return String(Number(value));
}

function submissionFields(payload, includeService = false) {
    const fields = includeService ? [...SUBMISSION_FIELDS, 'service_id'] : SUBMISSION_FIELDS;
    return Object.fromEntries(fields.filter((key) => payload?.[key] !== undefined).map((key) => [key, payload[key]]));
}

function arrayResponse(value) {
    if (!Array.isArray(value)) {
        throw new ApiError('Сервер вернул некорректный список. Попробуй обновить страницу.', {
            code: 'invalid_response',
        });
    }
    return value;
}

/** Bindings preserve Laravel field names and status values; list methods unwrap only `data`. */
export function createManagementApi(client = api) {
    async function listCategories({ signal } = {}) {
        if (isBrowserPreviewMode()) return previewCategories.map((category) => ({ ...category }));
        const response = await client.request('/categories', { signal });
        return arrayResponse(response?.data);
    }

    async function listMyServices({ signal } = {}) {
        const response = await client.request('/users/me/services', { signal });
        return arrayResponse(response?.data);
    }

    function getMyService(id, { signal } = {}) {
        return client.request(`/users/me/services/${resourceId(id)}`, { signal });
    }

    async function listSubmissions({ signal } = {}) {
        const response = await client.request('/service-submissions', { signal });
        return arrayResponse(response?.data);
    }

    function getSubmission(id, { signal } = {}) {
        return client.request(`/service-submissions/${resourceId(id)}`, { signal });
    }

    function createSubmission(payload, { idempotencyKey, signal } = {}) {
        return client.request('/service-submissions', {
            method: 'POST',
            headers: idempotencyHeaders(idempotencyKey),
            body: submissionFields(payload, true),
            signal,
        });
    }

    function updateSubmission(id, payload, { signal } = {}) {
        return client.request(`/service-submissions/${resourceId(id)}`, {
            method: 'PATCH',
            body: submissionFields(payload),
            signal,
        });
    }

    // Published services have no direct PATCH endpoint, including for a price-only change.
    function createServiceEditSubmission(serviceId, payload, options) {
        return createSubmission({ ...payload, service_id: Number(resourceId(serviceId)) }, options);
    }

    function deleteSubmission(id, { signal } = {}) {
        return client.request(`/service-submissions/${resourceId(id)}`, { method: 'DELETE', signal });
    }

    function deleteService(id, { signal } = {}) {
        return client.request(`/services/${resourceId(id)}`, { method: 'DELETE', signal });
    }

    async function uploadImages(files, { idempotencyKey, signal } = {}) {
        const images = Array.from(files || []);
        if (images.length < 1 || images.length > 10) {
            throw new ApiError('Выбери от 1 до 10 изображений.', {
                code: 'validation',
                fieldErrors: { images: ['Выбери от 1 до 10 изображений.'] },
            });
        }
        const body = new FormData();
        for (const file of images) body.append('images[]', file);
        const response = await client.request('/media', {
            method: 'POST',
            headers: idempotencyHeaders(idempotencyKey),
            body,
            signal,
            timeoutMs: 60_000,
        });
        return arrayResponse(response?.data?.images);
    }

    return {
        listCategories,
        listMyServices,
        getMyService,
        listSubmissions,
        getSubmission,
        createSubmission,
        updateSubmission,
        createServiceEditSubmission,
        deleteSubmission,
        deleteService,
        uploadImages,
    };
}

export const managementApi = createManagementApi();
export const {
    listCategories,
    listMyServices,
    getMyService,
    listSubmissions,
    getSubmission,
    createSubmission,
    updateSubmission,
    createServiceEditSubmission,
    deleteSubmission,
    deleteService,
    uploadImages,
} = managementApi;
