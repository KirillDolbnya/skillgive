const viewerId = 1001;

const users = new Map([
    [viewerId, { id: viewerId, name: 'Саша Орлова', description: 'Студентка, люблю учиться и делиться тем, что умею.' }],
    [2001, { id: 2001, name: 'Лера', description: 'Помогаю оформить учебные проекты и презентации.' }],
    [2002, { id: 2002, name: 'Анна', description: 'Помогу разговориться на английском и увереннее говорить.' }],
    [2003, { id: 2003, name: 'Максим', description: '' }],
    [2004, { id: 2004, name: 'Илья', description: '' }],
]);

const services = [
    {
        id: 4201,
        title: 'Лендинг для учебного проекта',
        description: 'Помогу собрать структуру и оформить страницу для твоего проекта. Подготовлю макет в Figma для компьютера и телефона.',
        price: 1500,
        category: { id: 2, name: 'Дизайн' },
        user: { id: 2001, name: 'Лера' },
        images: [],
        is_responded: false,
        response_id: null,
    },
    {
        id: 4202,
        title: 'Презентация для учебного проекта',
        description: 'Оформлю до 10 слайдов из твоего текста. Подберу цвета и шрифты, приведу графики и таблицы к одному стилю.',
        price: 900,
        category: { id: 2, name: 'Дизайн' },
        user: { id: 2001, name: 'Лера' },
        images: [],
        is_responded: false,
        response_id: null,
    },
    {
        id: 4203,
        title: 'Разговорный английский',
        description: 'Потренируем разговор на интересные тебе темы. Разберём ошибки и подберём упражнения, чтобы увереннее говорить.',
        price: 800,
        category: { id: 1, name: 'Учёба' },
        user: { id: 2002, name: 'Анна' },
        images: [],
        is_responded: false,
        response_id: null,
    },
];

const previewToday = new Date();
const previewTime = (hour, minute) => {
    const date = new Date(previewToday);
    date.setHours(hour, minute, 0, 0);
    return date.toISOString();
};
const chatMessages = [
    { id: 501, user_id: viewerId, message: 'Привет! Нужен лендинг для студенческого клуба. Сможешь помочь?', created_at: previewTime(14, 21), read_at: previewTime(14, 22), reply_to: null },
    { id: 502, user_id: 2001, message: 'Привет! Да, смогу. Когда нужен макет?', created_at: previewTime(14, 23), read_at: previewTime(14, 24), reply_to: null },
    { id: 503, user_id: viewerId, message: 'К пятнице. Могу сегодня прислать текст и примеры.', created_at: previewTime(14, 24), read_at: previewTime(14, 25), reply_to: null },
    { id: 504, user_id: 2001, message: 'Давай. Начну со структуры, потом покажу первый вариант.', created_at: previewTime(14, 25), read_at: previewTime(14, 26), reply_to: null },
    { id: 505, user_id: viewerId, message: 'Хорошо, пришлю всё вечером.', created_at: previewTime(14, 26), read_at: null, reply_to: null },
];
const previewChats = new Map([
    [1, {
        id: 1,
        companion: { id: 2001, name: 'Лера' },
        service: { id: 4201, title: 'Лендинг для учебного проекта' },
        last_message: chatMessages.at(-1),
        unread_count: 0,
        messages: chatMessages,
        is_blocked_by_me: false,
        is_blocked_by_companion: false,
    }],
    [2, {
        id: 2,
        companion: { id: 2003, name: 'Максим' },
        service: { id: 4204, title: 'Помогу с задачей по Python' },
        last_message: { id: 506, user_id: 2003, message: 'Да, могу сегодня после пары.', created_at: previewTime(14, 31), read_at: null },
        unread_count: 1,
        messages: [
            { id: 507, user_id: viewerId, message: 'Привет! Поможешь с задачей по Python?', created_at: previewTime(14, 29), read_at: null, reply_to: null },
            { id: 506, user_id: 2003, message: 'Да, могу сегодня после пары.', created_at: previewTime(14, 31), read_at: null, reply_to: null },
        ],
        is_blocked_by_me: false,
        is_blocked_by_companion: false,
    }],
    [3, {
        id: 3,
        companion: { id: 2002, name: 'Анна' },
        service: { id: 4203, title: 'Разговорный английский' },
        last_message: { id: 508, user_id: 2002, message: 'Тогда до встречи в четверг!', created_at: previewTime(11, 0), read_at: previewTime(11, 2) },
        unread_count: 0,
        messages: [{ id: 508, user_id: 2002, message: 'Тогда до встречи в четверг!', created_at: previewTime(11, 0), read_at: previewTime(11, 2), reply_to: null }],
        is_blocked_by_me: false,
        is_blocked_by_companion: false,
    }],
    [4, {
        id: 4,
        companion: { id: 2004, name: 'Илья' },
        service: { id: 4205, title: 'Монтаж короткого видео' },
        last_message: { id: 509, user_id: viewerId, message: 'Спасибо за быстрый ответ!', created_at: previewTime(10, 0), read_at: previewTime(10, 5) },
        unread_count: 0,
        messages: [{ id: 509, user_id: viewerId, message: 'Спасибо за быстрый ответ!', created_at: previewTime(10, 0), read_at: previewTime(10, 5), reply_to: null }],
        is_blocked_by_me: false,
        is_blocked_by_companion: false,
    }],
]);

/** Local mock data is enabled only on localhost with the explicit ?preview=1 flag. */
export function isBrowserPreviewMode() {
    const windowRef = globalThis.window;
    const localHosts = new Set(['localhost', '127.0.0.1', '::1', '[::1]']);
    const isLocalHost = localHosts.has(windowRef?.location?.hostname);
    const previewRequested = new URLSearchParams(windowRef?.location?.search || '').get('preview') === '1';
    return Boolean(!windowRef?.Telegram?.WebApp?.initData && isLocalHost && previewRequested);
}

export function getPreviewViewer() {
    return { ...users.get(viewerId) };
}

export function updatePreviewViewer(data) {
    const updated = { ...users.get(viewerId), ...data, id: viewerId };
    users.set(viewerId, updated);
    return { ...updated };
}

export function getPreviewServices(filters = {}) {
    const query = String(filters.search || '').trim().toLocaleLowerCase('ru-RU');
    const filtered = services.filter((service) => {
        if (filters.category_id && service.category.id !== Number(filters.category_id)) return false;
        if (filters.min_price !== '' && filters.min_price != null && service.price < Number(filters.min_price)) return false;
        if (filters.max_price !== '' && filters.max_price != null && service.price > Number(filters.max_price)) return false;
        return !query || `${service.title} ${service.description}`.toLocaleLowerCase('ru-RU').includes(query);
    });
    const page = Math.max(1, Number(filters.page) || 1);
    const perPage = 15;
    const data = filtered.slice((page - 1) * perPage, page * perPage).map((service) => ({
        ...service,
        category: { ...service.category },
        user: { ...service.user },
    }));
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));

    return {
        data,
        meta: {
            current_page: page,
            last_page: lastPage,
            per_page: perPage,
            total: filtered.length,
            has_more_pages: page < lastPage,
        },
    };
}

export function getPreviewService(serviceId) {
    const service = services.find((item) => item.id === Number(serviceId));
    if (!service) return null;
    return {
        ...service,
        category: { ...service.category },
        user_id: { ...service.user },
        user: { ...service.user },
        images: [...service.images],
    };
}

export function getPreviewUser(userId) {
    const user = users.get(Number(userId));
    if (!user) return null;
    return {
        ...user,
        services: services.filter((service) => service.user.id === user.id).map((service) => ({
            id: service.id,
            title: service.title,
            description: service.description,
            price: service.price,
            category: { ...service.category },
            is_responded: service.is_responded,
            response_id: service.response_id,
        })),
    };
}

export function respondToPreviewService(serviceId) {
    const service = services.find((item) => item.id === Number(serviceId));
    if (!service) return null;
    if (service.user.id === viewerId) return null;
    if (!service.is_responded) {
        service.is_responded = true;
        service.response_id = 9000 + service.id;
    }
    return { id: service.response_id, service_id: service.id };
}

function copyPreviewChat(chat) {
    return {
        ...chat,
        companion: { ...chat.companion },
        service: { ...chat.service },
        last_message: chat.last_message ? { ...chat.last_message } : null,
        messages: chat.messages.map((message) => ({
            ...message,
            reply_to: message.reply_to ? { ...message.reply_to } : null,
        })),
    };
}

export function getPreviewChats() {
    return [...previewChats.values()]
        .sort((a, b) => new Date(b.last_message?.created_at || 0) - new Date(a.last_message?.created_at || 0))
        .map((chat) => ({
            id: chat.id,
            companion: { ...chat.companion },
            service: { ...chat.service },
            last_message: chat.last_message ? { ...chat.last_message } : null,
            unread_count: chat.unread_count,
        }));
}

export function getPreviewChat(chatId) {
    const chat = previewChats.get(Number(chatId));
    return chat ? copyPreviewChat(chat) : null;
}

export function sendPreviewChatMessage(chatId, text) {
    const chat = previewChats.get(Number(chatId));
    if (!chat || chat.is_blocked_by_me || chat.is_blocked_by_companion) return null;
    const message = {
        id: 90_000 + chat.messages.length,
        user_id: viewerId,
        message: text,
        read_at: null,
        created_at: new Date().toISOString(),
        reply_to: null,
    };
    chat.messages.push(message);
    chat.last_message = message;
    chat.unread_count = 0;
    return { ...message };
}

export function markPreviewChatMessagesRead(chatId, messageIds) {
    const chat = previewChats.get(Number(chatId));
    if (!chat) return [];
    const now = new Date().toISOString();
    const wanted = new Set(messageIds);
    const updated = [];
    chat.messages.forEach((message) => {
        if (wanted.has(message.id) && message.user_id !== viewerId && !message.read_at) {
            message.read_at = now;
            updated.push({ id: message.id, read_at: now });
        }
    });
    chat.unread_count = chat.messages.filter((message) => message.user_id !== viewerId && !message.read_at).length;
    return updated;
}

export function setPreviewUserBlocked(userId, blocked) {
    for (const chat of previewChats.values()) {
        if (chat.companion.id === Number(userId)) chat.is_blocked_by_me = blocked;
    }
    return { blocker_id: viewerId, blocked_id: Number(userId), is_blocked: blocked };
}

export const previewCategories = [
    { id: 1, name: 'Учёба' },
    { id: 2, name: 'Дизайн' },
    { id: 3, name: 'Разработка' },
    { id: 4, name: 'Видео' },
];
