<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useEcho, usePresenceChannel } from '@laravel/echo-vue';
import { isBrowserPreviewMode } from '../lib/browserPreview.js';
import { createIdempotencyKey } from '../lib/idempotency.js';
import { blockUser, getChat, markAsRead, sendMessage, unblockUser } from '../services/chats.js';
import { getService } from '../services/catalog.js';
import { isAppEchoConfigured } from '../services/echo.js';

const props = defineProps({
    id: { type: String, required: true },
    user: { type: Object, default: null },
});

const chat = ref(null);
const serviceDetail = ref(null);
const messages = ref([]);
const loading = ref(true);
const loadError = ref('');
const actionError = ref('');
const sending = ref(false);
const blocking = ref(false);
const draft = ref('');
const sendError = ref('');
const actionsOpen = ref(false);
const composerTextarea = ref(null);
const composerScrollbarTrack = ref(null);
const composerScroll = ref({ visible: false, thumbHeight: 0, thumbOffset: 0 });
const peerOnline = ref(false);
const presenceReady = ref(false);
const peerTyping = ref(false);
const photoFailed = ref(false);
const messageScroller = ref(null);
let controller = null;
let presence = null;
let typingTimeout = null;
let stopTypingTimeout = null;
let lastTypingSentAt = 0;
let retryIntent = null;

const currentUserId = computed(() => Number(props.user?.id));
const companionId = computed(() => Number(chat.value?.companion?.id));
const isBlocked = computed(() => chat.value?.is_blocked_by_me || chat.value?.is_blocked_by_companion);
const statusText = computed(() => {
    if (peerTyping.value) return 'печатает…';
    if (!presenceReady.value) return '';
    return peerOnline.value ? 'в сети' : 'не в сети';
});
const servicePhoto = computed(() => {
    const images = Array.isArray(serviceDetail.value?.images) ? serviceDetail.value.images : [];
    return images
        .filter((image) => typeof image?.url === 'string' && image.url.trim())
        .sort((a, b) => (Number(a.sort_order) || 0) - (Number(b.sort_order) || 0))[0]?.url || '';
});
const formattedPrice = computed(() => {
    const price = Number(serviceDetail.value?.price);
    return Number.isFinite(price) ? `${new Intl.NumberFormat('ru-RU').format(price)} ₽` : '';
});
const ownBlock = computed(() => chat.value?.is_blocked_by_me === true);
const companionName = computed(() => chat.value?.companion?.name || 'Пользователь');
const companionInitial = computed(() => Array.from(companionName.value.trim())[0]?.toLocaleUpperCase('ru-RU') || '?');

const echoReady = !isBrowserPreviewMode() && isAppEchoConfigured();
const chatChannel = echoReady ? usePresenceChannel(`Chat.${props.id}`) : null;
const userChannel = echoReady && currentUserId.value
    ? useEcho(`User.${currentUserId.value}`, ['.user.block', '.user.unblock'], onUserBlockChange)
    : null;

function safeTime(value) {
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? ''
        : new Intl.DateTimeFormat('ru-RU', { hour: '2-digit', minute: '2-digit' }).format(date);
}

function dayKey(value) {
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? ''
        : `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;
}

function dayLabel(value) {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    const today = new Date();
    if (dayKey(date) === dayKey(today)) return 'Сегодня';
    const yesterday = new Date(today);
    yesterday.setDate(today.getDate() - 1);
    if (dayKey(date) === dayKey(yesterday)) return 'Вчера';
    return new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long' }).format(date);
}

function showDateDivider(index) {
    if (index === 0) return true;
    return dayKey(messages.value[index - 1]?.created_at) !== dayKey(messages.value[index]?.created_at);
}

function scrollToLatest() {
    nextTick(() => {
        const element = messageScroller.value;
        if (element) element.scrollTop = element.scrollHeight;
    });
}

function upsertMessage(message) {
    if (!Number.isSafeInteger(message?.id) || typeof message?.message !== 'string'
        || !Number.isSafeInteger(Number(message?.user_id))) return;
    const normalized = {
        ...message,
        user_id: Number(message.user_id),
        reply_to: message.reply_to || null,
    };
    const index = messages.value.findIndex((item) => item.id === normalized.id);
    if (index === -1) messages.value.push(normalized);
    else {
        const existing = messages.value[index];
        messages.value[index] = {
            ...existing,
            ...normalized,
            // A duplicate send event can arrive after the read receipt. Never
            // let its null read_at value revert an already-read message.
            read_at: existing.read_at ?? normalized.read_at ?? null,
        };
    }
    messages.value.sort((a, b) => new Date(a.created_at).getTime() - new Date(b.created_at).getTime());
    if (chat.value) chat.value.last_message = normalized;
    scrollToLatest();
    if (normalized.user_id !== currentUserId.value && !normalized.read_at) {
        void markIncomingMessagesRead([normalized.id]);
    }
}

function applyReadUpdates(updated) {
    const readAt = new Map(updated.map((message) => [message.id, message.read_at]));
    messages.value = messages.value.map((message) => (
        readAt.has(message.id) ? { ...message, read_at: readAt.get(message.id) } : message
    ));
}

async function markIncomingMessagesRead(ids) {
    const incoming = messages.value
        .filter((message) => ids.includes(message.id)
            && message.user_id !== currentUserId.value
            && !message.read_at)
        .map((message) => message.id);
    if (!incoming.length) return;

    try {
        applyReadUpdates(await markAsRead(props.id, incoming));
    } catch {
        // Keep the conversation usable if the optional read receipt fails.
    }
}

function onMessageSend(event) {
    if (Number(event?.chat_id) !== Number(props.id) || !Number.isSafeInteger(event?.message_id)) return;
    upsertMessage({
        id: event.message_id,
        message: event.message,
        reply_to: event.reply_to ?? null,
        user_id: event.user_id,
        read_at: event.read_at ?? null,
        created_at: event.created_at,
    });
}

function onMessageRead(event) {
    if (Number(event?.chat_id) !== Number(props.id) || !Array.isArray(event?.message_ids)) return;
    const readAt = typeof event.read_at === 'string' ? event.read_at : new Date().toISOString();
    applyReadUpdates(event.message_ids
        .filter((id) => Number.isSafeInteger(id))
        .map((id) => ({ id, read_at: readAt })));
}

function onUserBlockChange(event) {
    if (!chat.value || !event || ![Number(event.blocker_id), Number(event.blocked_id)].includes(companionId.value)) return;
    const isBlocked = event.is_blocked === true;
    if (Number(event.blocker_id) === currentUserId.value) chat.value.is_blocked_by_me = isBlocked;
    if (Number(event.blocker_id) === companionId.value) chat.value.is_blocked_by_companion = isBlocked;
}

function onTyping(event) {
    if (Number(event?.user_id) !== companionId.value) return;
    window.clearTimeout(typingTimeout);
    peerTyping.value = event?.is_typing !== false;
    if (peerTyping.value) {
        typingTimeout = window.setTimeout(() => { peerTyping.value = false; }, 2500);
    }
}

function onPresenceHere(members) {
    presenceReady.value = true;
    peerOnline.value = Array.isArray(members) && members.some((member) => Number(member?.id) === companionId.value);
}

function onPresenceJoining(member) {
    if (Number(member?.id) === companionId.value) {
        presenceReady.value = true;
        peerOnline.value = true;
    }
}

function onPresenceLeaving(member) {
    if (Number(member?.id) === companionId.value) {
        peerOnline.value = false;
        peerTyping.value = false;
    }
}

function sendTypingStatus(isTyping) {
    if (!presence || isBlocked.value) return;
    presence.whisper('typing', { user_id: currentUserId.value, is_typing: isTyping });
}

function onDraftInput() {
    sendError.value = '';
    if (retryIntent && retryIntent.message !== draft.value.trim()) retryIntent = null;
    if (!draft.value.trim() || isBlocked.value) {
        window.clearTimeout(stopTypingTimeout);
        sendTypingStatus(false);
        return;
    }
    if (Date.now() - lastTypingSentAt > 900) {
        sendTypingStatus(true);
        lastTypingSentAt = Date.now();
    }
    window.clearTimeout(stopTypingTimeout);
    stopTypingTimeout = window.setTimeout(() => sendTypingStatus(false), 2200);
}

function resizeComposer() {
    const textarea = composerTextarea.value;
    if (!textarea) return;

    textarea.style.height = 'auto';
    const styles = window.getComputedStyle(textarea);
    const maxHeight = Number.parseFloat(styles.maxHeight) || 94;
    const minHeight = Number.parseFloat(styles.minHeight) || 19;
    const contentHeight = textarea.scrollHeight;
    textarea.style.height = `${Math.max(minHeight, Math.min(contentHeight, maxHeight))}px`;
    textarea.style.overflowY = contentHeight > maxHeight ? 'auto' : 'hidden';
    updateComposerScrollbar();
}

function updateComposerScrollbar() {
    const textarea = composerTextarea.value;
    const track = composerScrollbarTrack.value;
    if (!textarea || !track) return;

    const scrollHeight = textarea.scrollHeight;
    const clientHeight = textarea.clientHeight;
    const trackHeight = track.clientHeight;
    const maxScroll = Math.max(0, scrollHeight - clientHeight);
    const thumbHeight = scrollHeight > clientHeight
        ? Math.min(trackHeight, Math.max(14, trackHeight * clientHeight / scrollHeight))
        : 0;
    const thumbOffset = maxScroll > 0 && trackHeight > thumbHeight
        ? (textarea.scrollTop / maxScroll) * (trackHeight - thumbHeight)
        : 0;

    composerScroll.value = {
        visible: scrollHeight > clientHeight + 1,
        thumbHeight,
        thumbOffset,
    };
}

watch(draft, () => nextTick(resizeComposer));

async function loadChat() {
    controller?.abort();
    controller = new AbortController();
    loading.value = true;
    loadError.value = '';
    try {
        chat.value = await getChat(props.id, { signal: controller.signal });
        messages.value = chat.value.messages;
        void markIncomingMessagesRead(messages.value
            .filter((message) => message.user_id !== currentUserId.value && !message.read_at)
            .map((message) => message.id));
        try {
            serviceDetail.value = await getService(chat.value.service.id, { signal: controller.signal });
        } catch (cause) {
            if (cause?.name !== 'AbortError') serviceDetail.value = null;
        }
        scrollToLatest();
    } catch (cause) {
        if (cause?.name !== 'AbortError') loadError.value = cause?.message || 'Не удалось открыть чат.';
    } finally {
        if (!controller.signal.aborted) loading.value = false;
    }
}

async function submitMessage() {
    const text = draft.value.trim();
    if (!text || sending.value || isBlocked.value) return;
    sending.value = true;
    sendError.value = '';
    try {
        if (!retryIntent || retryIntent.message !== text) retryIntent = { message: text, key: createIdempotencyKey() };
        const result = await sendMessage(props.id, text, { idempotencyKey: retryIntent.key });
        upsertMessage({ ...result, user_id: currentUserId.value });
        draft.value = '';
        retryIntent = null;
        window.clearTimeout(stopTypingTimeout);
        sendTypingStatus(false);
    } catch (cause) {
        sendError.value = cause?.message || 'Не удалось отправить сообщение. Попробуй ещё раз.';
    } finally {
        sending.value = false;
    }
}

async function blockCompanion() {
    if (blocking.value || !chat.value) return;
    blocking.value = true;
    actionError.value = '';
    try {
        await blockUser(companionId.value);
        chat.value.is_blocked_by_me = true;
        actionsOpen.value = false;
    } catch (cause) {
        actionError.value = cause?.message || 'Не удалось заблокировать пользователя.';
    } finally {
        blocking.value = false;
    }
}

async function unblockCompanion() {
    if (blocking.value || !chat.value) return;
    blocking.value = true;
    actionError.value = '';
    try {
        await unblockUser(companionId.value);
        chat.value.is_blocked_by_me = false;
    } catch (cause) {
        actionError.value = cause?.message || 'Не удалось разблокировать пользователя.';
    } finally {
        blocking.value = false;
    }
}

onMounted(() => {
    window.addEventListener('resize', resizeComposer);
    if (chatChannel) {
        presence = chatChannel.channel();
        presence.here(onPresenceHere);
        presence.joining(onPresenceJoining);
        presence.leaving(onPresenceLeaving);
        presence.listen('.message.send', onMessageSend);
        presence.listen('.message.read', onMessageRead);
        presence.listenForWhisper('typing', onTyping);
    }
    void loadChat();
});

onBeforeUnmount(() => {
    controller?.abort();
    window.removeEventListener('resize', resizeComposer);
    window.clearTimeout(typingTimeout);
    window.clearTimeout(stopTypingTimeout);
    if (presence) {
        presence.stopListening('.message.send', onMessageSend);
        presence.stopListening('.message.read', onMessageRead);
        presence.stopListeningForWhisper('typing', onTyping);
    }
});
</script>

<template>
    <section class="chat-detail-page" aria-label="Переписка">
        <header class="chat-detail-header">
            <a class="chat-back-button" href="#/chats" aria-label="Назад к чатам">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7" /></svg>
            </a>
            <span class="chat-detail-avatar" aria-hidden="true">{{ companionInitial }}</span>
            <div class="chat-detail-person">
                <strong>{{ companionName }}</strong>
                <span v-if="statusText" class="chat-person-status" :class="{ 'chat-person-status--typing': peerTyping }">{{ statusText }}</span>
            </div>
            <button
                class="chat-menu-button"
                type="button"
                aria-label="Действия в чате"
                @click="actionsOpen = true"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg>
            </button>
        </header>

        <a v-if="chat" class="chat-service-card" :href="`#/catalog/${chat.service.id}`">
            <span class="chat-service-photo">
                <img v-if="servicePhoto && !photoFailed" :src="servicePhoto" :alt="chat.service.title" @error="photoFailed = true" />
                <span v-else class="chat-service-placeholder" aria-hidden="true">У</span>
            </span>
            <span class="chat-service-copy">
                <span class="chat-service-label">Услуга</span>
                <strong>{{ chat.service.title }}</strong>
                <span v-if="formattedPrice" class="chat-service-price">{{ formattedPrice }}</span>
            </span>
            <svg class="chat-service-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
        </a>

        <div v-if="loading" class="chat-detail-loading" role="status">
            <span class="loading-indicator" aria-hidden="true"></span>
            <span>Загружаем переписку…</span>
        </div>
        <div v-else-if="loadError" class="chat-detail-error" role="alert">
            <p>{{ loadError }}</p>
            <button class="management-button" type="button" @click="loadChat">Попробовать снова</button>
        </div>
        <template v-else>
            <div ref="messageScroller" class="chat-message-scroller" role="log" aria-label="Сообщения">
                <template v-for="(message, index) in messages" :key="message.id">
                    <div v-if="showDateDivider(index)" class="chat-day-divider"><span>{{ dayLabel(message.created_at) }}</span></div>
                    <article class="chat-message" :class="message.user_id === currentUserId ? 'chat-message--own' : 'chat-message--incoming'">
                        <div v-if="message.reply_to" class="chat-reply-preview">{{ message.reply_to.message }}</div>
                        <p>{{ message.message }}</p>
                        <div class="chat-message-meta">
                            <time>{{ safeTime(message.created_at) }}</time>
                            <span
                                v-if="message.user_id === currentUserId"
                                class="chat-read-mark"
                                :class="{ 'chat-read-mark--read': message.read_at }"
                                role="img"
                                :aria-label="message.read_at ? 'Прочитано' : 'Доставлено'"
                                :title="message.read_at ? 'Прочитано' : 'Доставлено'"
                            >
                                <svg v-if="message.read_at" viewBox="0 0 18 12" aria-hidden="true"><path d="m1 6 3.2 3.2L11 2.5M7 6l3.2 3.2L17 2.5" /></svg>
                                <svg v-else viewBox="0 0 13 12" aria-hidden="true"><path d="m1.5 6 3.2 3.2L11.5 2.5" /></svg>
                            </span>
                        </div>
                    </article>
                </template>
                <div v-if="!messages.length" class="chat-empty-history">Напиши первое сообщение, чтобы начать переписку.</div>
            </div>

            <div v-if="ownBlock" class="chat-restriction chat-restriction--own">
                <span class="chat-restriction-icon" aria-hidden="true">⌑</span>
                <div class="chat-restriction-copy">
                    <strong>Вы заблокировали {{ companionName }}</strong>
                    <p>История сохранена. Пока действует блокировка, отправка сообщений недоступна.</p>
                    <button class="chat-unblock-button" type="button" :disabled="blocking" @click="unblockCompanion">
                        {{ blocking ? 'Разблокируем…' : 'Разблокировать пользователя' }}
                    </button>
                </div>
            </div>
            <div v-else-if="chat.is_blocked_by_companion" class="chat-restriction">
                <span class="chat-restriction-icon" aria-hidden="true">⌑</span>
                <div class="chat-restriction-copy">
                    <strong>Чат заблокирован</strong>
                    <p>Один из участников заблокировал общение. История доступна только для чтения.</p>
                </div>
            </div>
            <form v-else class="chat-composer" @submit.prevent="submitMessage">
                <div class="chat-composer-field">
                    <textarea
                        ref="composerTextarea"
                        v-model="draft"
                        maxlength="1000"
                        rows="1"
                        placeholder="Сообщение"
                        aria-label="Сообщение"
                        :disabled="sending"
                        @input="onDraftInput"
                        @scroll="updateComposerScrollbar"
                        @keydown.enter.exact.prevent="submitMessage"
                    ></textarea>
                    <span
                        ref="composerScrollbarTrack"
                        class="chat-composer-scrollbar"
                        :class="{ 'chat-composer-scrollbar--visible': composerScroll.visible }"
                        aria-hidden="true"
                    >
                        <span
                            class="chat-composer-scrollbar-thumb"
                            :style="{
                                height: `${composerScroll.thumbHeight}px`,
                                transform: `translateY(${composerScroll.thumbOffset}px)`,
                            }"
                        ></span>
                    </span>
                </div>
                <button class="chat-send-button" type="submit" :disabled="!draft.trim() || sending" aria-label="Отправить сообщение">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 3-7.5 18-3.8-7.7L2 9.5 21 3Z"/><path d="M9.7 13.3 21 3"/></svg>
                </button>
                <p v-if="sendError" class="chat-send-error" role="alert">{{ sendError }}</p>
            </form>
        </template>

        <p v-if="actionError" class="chat-action-error" role="alert">{{ actionError }}</p>

        <div v-if="actionsOpen" class="chat-sheet-backdrop" @click.self="actionsOpen = false">
            <section class="chat-actions-sheet" aria-labelledby="chat-actions-title">
                <span class="chat-sheet-handle" aria-hidden="true"></span>
                <header class="chat-sheet-header">
                    <h2 id="chat-actions-title">Действия в чате</h2>
                    <button type="button" aria-label="Закрыть" @click="actionsOpen = false">×</button>
                </header>
                <button class="chat-block-button" type="button" :disabled="blocking || isBlocked" @click="blockCompanion">
                    <span aria-hidden="true">⊘</span>
                    {{ blocking ? 'Блокируем…' : 'Заблокировать пользователя' }}
                </button>
                <p>Вы не сможете писать друг другу и откликаться на услуги друг друга.</p>
            </section>
        </div>
    </section>
</template>
