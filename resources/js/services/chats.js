import { api, ApiError } from './api.js';
import { createIdempotencyKey, idempotencyHeaders } from '../lib/idempotency.js';
import {
    getPreviewChat,
    getPreviewChats,
    isBrowserPreviewMode,
    markPreviewChatMessagesRead,
    sendPreviewChatMessage,
    setPreviewUserBlocked,
} from '../lib/browserPreview.js';

function resourceId(value) {
    const text = String(value ?? '');
    const id = Number(text);
    if (!/^[1-9]\d*$/.test(text) || !Number.isSafeInteger(id) || id < 1) {
        throw new ApiError('Чат не найден. Вернись к списку и открой переписку снова.', {
            code: 'invalid_id',
            status: 404,
        });
    }
    return id;
}

function invalidResponse(message) {
    return new ApiError(message, { code: 'invalid_response' });
}

function validateChatList(data) {
    if (!Array.isArray(data)) throw invalidResponse('Сервер вернул некорректный список чатов.');
    return data.filter((chat) => Number.isSafeInteger(chat?.id) && chat.id > 0
        && Number.isSafeInteger(chat?.companion?.id)
        && (typeof chat?.companion?.name === 'string' || chat?.companion?.name === null)
        && Number.isSafeInteger(chat?.service?.id) && typeof chat?.service?.title === 'string');
}

function validateChat(chat, expectedId) {
    if (!chat || chat.id !== expectedId
        || !Number.isSafeInteger(chat.companion?.id)
        || !(typeof chat.companion?.name === 'string' || chat.companion?.name === null)
        || !Number.isSafeInteger(chat.service?.id) || typeof chat.service?.title !== 'string'
        || !Array.isArray(chat.messages)
        || typeof chat.is_blocked_by_me !== 'boolean'
        || typeof chat.is_blocked_by_companion !== 'boolean') {
        throw invalidResponse('Сервер вернул некорректную переписку.');
    }

    return {
        ...chat,
        messages: [...chat.messages].sort((a, b) => (
            new Date(a.created_at).getTime() - new Date(b.created_at).getTime()
        )),
    };
}

export function createChatsApi(client = api) {
    async function listChats({ signal } = {}) {
        if (isBrowserPreviewMode()) return getPreviewChats();
        const response = await client.request('/users/me/chats', { signal });
        return validateChatList(response?.data);
    }

    async function getChat(id, { signal } = {}) {
        const chatId = resourceId(id);
        if (isBrowserPreviewMode()) {
            const chat = getPreviewChat(chatId);
            if (!chat) throw new ApiError('Чат не найден.', { status: 404, code: 'not_found' });
            return validateChat(chat, chatId);
        }
        return validateChat(await client.request(`/chats/${chatId}`, { signal }), chatId);
    }

    async function sendMessage(id, message, { idempotencyKey = createIdempotencyKey(), signal } = {}) {
        const chatId = resourceId(id);
        const text = String(message ?? '').trim();
        if (!text || [...text].length > 1000) {
            throw new ApiError('Сообщение должно содержать от 1 до 1000 символов.', {
                code: 'validation',
                fieldErrors: { message: ['Проверь текст сообщения.'] },
            });
        }
        if (isBrowserPreviewMode()) {
            const result = sendPreviewChatMessage(chatId, text);
            if (!result) throw new ApiError('Сейчас нельзя отправить сообщение в этот чат.', { code: 'chat_read_only', status: 403 });
            return result;
        }

        const response = await client.request(`/chats/${chatId}/message`, {
            method: 'POST',
            headers: idempotencyHeaders(idempotencyKey),
            body: { message: text },
            signal,
        });

        if (response?.id !== chatId || !Number.isSafeInteger(response.message_id)
            || typeof response.message !== 'string' || typeof response.created_at !== 'string') {
            throw invalidResponse('Сервер вернул некорректное отправленное сообщение.');
        }
        return {
            id: response.message_id,
            message: response.message,
            reply_to: response.reply_to ?? null,
            user_id: response.user_id,
            read_at: response.read_at ?? null,
            created_at: response.created_at,
        };
    }

    async function markAsRead(id, messageIds, { signal } = {}) {
        const chatId = resourceId(id);
        const ids = [...new Set((Array.isArray(messageIds) ? messageIds : [])
            .filter((messageId) => Number.isSafeInteger(messageId) && messageId > 0))];
        if (!ids.length) return [];
        if (isBrowserPreviewMode()) return markPreviewChatMessagesRead(chatId, ids);

        const updated = [];
        for (let index = 0; index < ids.length; index += 10) {
            const messageIdsBatch = ids.slice(index, index + 10);
            const response = await client.request(`/chats/${chatId}/read`, {
                method: 'POST',
                headers: idempotencyHeaders(createIdempotencyKey()),
                body: { message_ids: messageIdsBatch },
                signal,
            });
            if (response?.chat_id !== chatId || !Array.isArray(response.message_ids)
                || typeof response.read_at !== 'string') {
                throw invalidResponse('Сервер вернул некорректный статус прочтения.');
            }
            updated.push(...response.message_ids.map((messageId) => ({
                id: messageId,
                read_at: response.read_at,
            })));
        }
        return updated;
    }

    async function blockUser(id, { signal } = {}) {
        const userId = resourceId(id);
        if (isBrowserPreviewMode()) return setPreviewUserBlocked(userId, true);
        return client.request(`/users/${userId}/block`, { method: 'POST', signal });
    }

    async function unblockUser(id, { signal } = {}) {
        const userId = resourceId(id);
        if (isBrowserPreviewMode()) return setPreviewUserBlocked(userId, false);
        return client.request(`/users/${userId}/block`, { method: 'DELETE', signal });
    }

    return { listChats, getChat, sendMessage, markAsRead, blockUser, unblockUser };
}

export const chatsApi = createChatsApi();
export const { listChats, getChat, sendMessage, markAsRead, blockUser, unblockUser } = chatsApi;
