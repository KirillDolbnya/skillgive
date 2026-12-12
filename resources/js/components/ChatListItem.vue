<script setup>
import { computed } from 'vue';
import { useEchoPresence } from '@laravel/echo-vue';
import { isBrowserPreviewMode } from '../lib/browserPreview.js';
import { isAppEchoConfigured } from '../services/echo.js';

const props = defineProps({
    chat: { type: Object, required: true },
    currentUserId: { type: Number, required: true },
});
const emit = defineEmits(['message']);

const palette = ['#b3c6e7', '#ffecac', '#daede8', '#e8e7f5'];
const avatarStyle = computed(() => ({ backgroundColor: palette[props.chat.companion.id % palette.length] }));
const initial = computed(() => (props.chat.companion.name || '?').trim().charAt(0).toLocaleUpperCase('ru-RU'));
const lastMessage = computed(() => props.chat.last_message);
const preview = computed(() => {
    const message = lastMessage.value;
    if (!message) return 'Начните переписку';
    return `${message.user_id === props.currentUserId ? 'Вы: ' : ''}${message.message}`;
});
const timeLabel = computed(() => formatListTime(lastMessage.value?.created_at));

function formatListTime(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    const now = new Date();
    const today = date.toDateString() === now.toDateString();
    const yesterday = new Date(now);
    yesterday.setDate(now.getDate() - 1);
    if (today) return new Intl.DateTimeFormat('ru-RU', { hour: '2-digit', minute: '2-digit' }).format(date);
    if (date.toDateString() === yesterday.toDateString()) return 'Вчера';
    return new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'short' }).format(date);
}

function onMessage(event) {
    if (Number(event?.chat_id) !== props.chat.id || !Number.isSafeInteger(event?.message_id)
        || typeof event?.message !== 'string' || !Number.isSafeInteger(event?.user_id)) return;
    emit('message', {
        id: event.message_id,
        message: event.message,
        user_id: event.user_id,
        read_at: event.read_at ?? null,
        created_at: event.created_at,
        reply_to: event.reply_to ?? null,
    });
}

if (!isBrowserPreviewMode() && isAppEchoConfigured()) {
    useEchoPresence(`Chat.${props.chat.id}`, '.message.send', onMessage);
}
</script>

<template>
    <a class="chat-list-item" :class="{ 'chat-list-item--unread': chat.unread_count > 0 }" :href="`#/chats/${chat.id}`">
        <span class="chat-list-avatar" :style="avatarStyle" aria-hidden="true">{{ initial }}</span>
        <span class="chat-list-copy">
            <strong class="chat-list-name">{{ chat.companion.name || 'Пользователь' }}</strong>
            <span class="chat-list-service">{{ chat.service.title }}</span>
            <span class="chat-list-preview">{{ preview }}</span>
        </span>
        <span class="chat-list-meta">
            <time v-if="timeLabel" class="chat-list-time">{{ timeLabel }}</time>
            <span v-if="chat.unread_count > 0" class="chat-list-unread" aria-label="Есть непрочитанные сообщения"></span>
        </span>
    </a>
</template>
