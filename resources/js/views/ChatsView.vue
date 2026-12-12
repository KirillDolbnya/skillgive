<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useEcho } from '@laravel/echo-vue';
import ChatListItem from '../components/ChatListItem.vue';
import { isBrowserPreviewMode } from '../lib/browserPreview.js';
import { listChats } from '../services/chats.js';
import { isAppEchoConfigured } from '../services/echo.js';

const props = defineProps({ user: { type: Object, default: null } });

const chats = ref([]);
const loading = ref(true);
const error = ref('');
let controller = null;

function sortChats() {
    chats.value.sort((a, b) => new Date(b.last_message?.created_at || 0) - new Date(a.last_message?.created_at || 0));
}

function onChatCreated(event) {
    if (!Number.isSafeInteger(event?.id) || !Number.isSafeInteger(event?.companion?.id)
        || !Number.isSafeInteger(event?.service?.id)) return;
    const existing = chats.value.findIndex((chat) => chat.id === event.id);
    const chat = {
        id: event.id,
        companion: { id: event.companion.id, name: event.companion.name || 'Пользователь' },
        service: { id: event.service.id, title: event.service.title || 'Услуга' },
        last_message: event.last_message || null,
        unread_count: Number.isSafeInteger(event.unread_count) ? event.unread_count : 0,
    };
    if (existing === -1) chats.value.unshift(chat);
    else chats.value[existing] = { ...chats.value[existing], ...chat };
    sortChats();
}

function onMessage(chatId, message) {
    const index = chats.value.findIndex((chat) => chat.id === chatId);
    if (index === -1) return;
    const current = chats.value[index];
    const wasSame = current.last_message?.id === message.id;
    current.last_message = message;
    if (!wasSame && message.user_id !== props.user?.id) current.unread_count += 1;
    sortChats();
}

async function loadChats() {
    controller?.abort();
    controller = new AbortController();
    loading.value = true;
    error.value = '';
    try {
        chats.value = await listChats({ signal: controller.signal });
    } catch (cause) {
        if (cause?.name !== 'AbortError') error.value = cause?.message || 'Не удалось загрузить чаты.';
    } finally {
        if (!controller.signal.aborted) loading.value = false;
    }
}

if (props.user?.id && !isBrowserPreviewMode() && isAppEchoConfigured()) {
    useEcho(`User.${props.user.id}`, '.chat.created', onChatCreated);
}

onMounted(loadChats);
onBeforeUnmount(() => controller?.abort());
</script>

<template>
    <section class="chat-list-page">
        <header class="management-header chat-list-header">
            <h1 tabindex="-1">Чаты</h1>
            <p>Переписки по услугам</p>
        </header>

        <div v-if="loading" class="chat-list-loading" role="status">
            <span class="loading-indicator" aria-hidden="true"></span>
            <span>Загружаем чаты…</span>
        </div>
        <div v-else-if="error" class="chat-list-error" role="alert">
            <p>{{ error }}</p>
            <button type="button" class="management-button" @click="loadChats">Попробовать снова</button>
        </div>
        <div v-else-if="chats.length" class="chat-list" aria-label="Список чатов">
            <ChatListItem
                v-for="chat in chats"
                :key="chat.id"
                :chat="chat"
                :current-user-id="user?.id || 0"
                @message="onMessage(chat.id, $event)"
            />
        </div>
        <div v-else class="chat-list-empty">
            <h2>Пока нет переписок</h2>
            <p>Когда ты откликнешься на услугу, здесь появится чат с исполнителем.</p>
            <a href="#/catalog" class="management-button management-button--primary">Перейти в каталог</a>
        </div>
    </section>
</template>
