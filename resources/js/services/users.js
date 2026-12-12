import { api, ApiError } from './api.js';
import { isBrowserPreviewMode, getPreviewUser, updatePreviewViewer } from '../lib/browserPreview.js';

function resourceId(value) {
    const text = String(value);
    const id = Number(text);
    if (!/^\d+$/.test(text) || !Number.isSafeInteger(id) || id < 1) {
        throw new ApiError('Профиль не найден. Вернись к услуге и открой пользователя снова.', {
            code: 'invalid_id',
            status: 404,
        });
    }
    return id;
}

function isProfile(value) {
    return value && Number.isSafeInteger(value.id) && value.id > 0
        && (typeof value.name === 'string' || value.name === null)
        && (typeof value.description === 'string' || value.description === null)
        && Array.isArray(value.services);
}

export function createUsersApi(client = api) {
    async function getUserProfile(id, { signal } = {}) {
        const userId = resourceId(id);
        if (isBrowserPreviewMode()) {
            const profile = getPreviewUser(userId);
            if (!profile) throw new ApiError('Пользователь не найден.', { status: 404, code: 'not_found' });
            return profile;
        }

        const profile = await client.request(`/users/${userId}`, { signal });
        if (!isProfile(profile)) {
            throw new ApiError('Сервер вернул некорректный профиль пользователя.', { code: 'invalid_response' });
        }
        return profile;
    }

    async function updateMyProfile({ name, description }, { signal } = {}) {
        const payload = {
            name: String(name ?? '').trim(),
            description: String(description ?? '').trim() || null,
        };
        if (isBrowserPreviewMode()) return updatePreviewViewer(payload);

        const profile = await client.request('/users/me', { method: 'PATCH', body: payload, signal });
        if (!profile || !Number.isSafeInteger(profile.id) || profile.id < 1
            || typeof profile.name !== 'string'
            || !(typeof profile.description === 'string' || profile.description === null)) {
            throw new ApiError('Сервер вернул некорректный профиль пользователя.', { code: 'invalid_response' });
        }
        return profile;
    }

    return { getUserProfile, updateMyProfile };
}

export const usersApi = createUsersApi();
export const { getUserProfile, updateMyProfile } = usersApi;
