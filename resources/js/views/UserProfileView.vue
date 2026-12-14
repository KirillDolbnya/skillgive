<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { getUserProfile } from '../services/users.js';
import { respondToService } from '../services/catalog.js';
import { createIdempotencyKey } from '../lib/idempotency.js';
import backIcon from '../../images/icons/catalog/back.svg';
import rightIcon from '../../images/icons/catalog/right.svg';

const props = defineProps({
    id: { type: String, required: true },
    viewer: { type: Object, default: null },
});

const profile = ref(null);
const loading = ref(true);
const loadError = ref('');
const respondingIds = ref(new Set());
const responseErrors = ref({});
const money = new Intl.NumberFormat('ru-RU');
const plurals = new Intl.PluralRules('ru-RU');
let controller = null;
let sequence = 0;
let disposed = false;
const responseIntents = new Map();

const name = computed(() => profile.value?.name?.trim() || 'Пользователь');
const initial = computed(() => Array.from(name.value)[0].toLocaleUpperCase('ru-RU'));
const services = computed(() => Array.isArray(profile.value?.services) ? profile.value.services : []);
const serviceCount = computed(() => {
    const forms = { one: 'услуга', few: 'услуги', many: 'услуг', other: 'услуги' };
    return `${services.value.length} ${forms[plurals.select(services.value.length)]}`;
});
const isOwnProfile = computed(() => Number(profile.value?.id) === Number(props.viewer?.id));

function formatPrice(value) {
    const price = Number(value);
    return Number.isFinite(price) ? `${money.format(price)} ₽` : 'Цена не указана';
}

function isResponded(service) {
    return service?.is_responded === true || (Number.isSafeInteger(service?.response_id) && service.response_id > 0);
}

function isResponding(serviceId) {
    return respondingIds.value.has(String(serviceId));
}

function setResponding(serviceId, value) {
    const next = new Set(respondingIds.value);
    if (value) next.add(String(serviceId));
    else next.delete(String(serviceId));
    respondingIds.value = next;
}

function responseLabel(service) {
    if (isOwnProfile.value) return 'Ваша услуга';
    if (isResponded(service)) return 'Отклик отправлен';
    return isResponding(service.id) ? 'Отправляем…' : 'Откликнуться';
}

async function respond(service) {
    if (isOwnProfile.value || isResponded(service) || isResponding(service.id)) return;
    const serviceId = String(service.id);
    const errors = { ...responseErrors.value };
    delete errors[serviceId];
    responseErrors.value = errors;
    setResponding(serviceId, true);

    try {
        const intent = responseIntents.get(serviceId) || { key: createIdempotencyKey() };
        responseIntents.set(serviceId, intent);
        const response = await respondToService(service.id, { idempotencyKey: intent.key });
        service.is_responded = true;
        service.response_id = response.id;
        responseIntents.delete(serviceId);
    } catch (error) {
        responseErrors.value = {
            ...responseErrors.value,
            [serviceId]: error?.message || 'Не удалось отправить отклик. Попробуй ещё раз.',
        };
    } finally {
        setResponding(serviceId, false);
    }
}

async function load() {
    const current = ++sequence;
    controller?.abort();
    controller = new AbortController();
    loading.value = true;
    loadError.value = '';
    profile.value = null;

    try {
        const result = await getUserProfile(props.id, { signal: controller.signal });
        if (disposed || current !== sequence) return;
        if (!result || !Array.isArray(result.services)) throw new Error('Сервер вернул некорректный профиль пользователя.');
        profile.value = result;
    } catch (error) {
        if (!disposed && current === sequence && error?.name !== 'AbortError') {
            loadError.value = error?.message || 'Не удалось загрузить профиль. Попробуй ещё раз.';
        }
    } finally {
        if (!disposed && current === sequence) loading.value = false;
    }
}

watch(() => props.id, load, { immediate: true });
onBeforeUnmount(() => {
    disposed = true;
    controller?.abort();
});
</script>

<template>
    <section class="user-profile-page" :aria-busy="loading">
        <div class="user-profile-back-row">
            <a class="user-profile-back" href="#/catalog">
                <img :src="backIcon" width="17" height="17" alt="" />
                К каталогу
            </a>
        </div>

        <p v-if="loading" class="user-profile-state" role="status">Загружаем профиль…</p>
        <div v-else-if="loadError" class="user-profile-error">
            <p role="alert">{{ loadError }}</p>
            <button type="button" class="management-button" @click="load">Попробовать снова</button>
        </div>

        <template v-else-if="profile">
            <div class="user-profile-identity">
                <span class="user-profile-avatar" aria-hidden="true">{{ initial }}</span>
                <div class="user-profile-identity-copy">
                    <h1 tabindex="-1">{{ name }}</h1>
                    <p>Исполнитель</p>
                </div>
            </div>

            <section v-if="profile.description" class="user-profile-about" aria-labelledby="user-profile-about-title">
                <h2 id="user-profile-about-title">О себе</h2>
                <p>{{ profile.description }}</p>
            </section>

            <section class="user-profile-services" aria-labelledby="user-services-title">
                <div class="user-profile-services-heading">
                    <h2 id="user-services-title">Услуги {{ name }}</h2>
                    <span>{{ serviceCount }}</span>
                </div>

                <div v-if="services.length" class="user-profile-service-list">
                    <article v-for="service in services" :key="service.id" class="user-profile-service-card">
                        <a class="user-profile-service-body" :href="`#/catalog/${service.id}`" :aria-label="`Подробнее об услуге «${service.title}»`">
                            <span class="user-profile-service-title-row">
                                <span class="user-profile-service-title">{{ service.title }}</span>
                                <img :src="rightIcon" alt="" />
                            </span>
                            <strong class="user-profile-service-price">{{ formatPrice(service.price) }}</strong>
                            <span class="user-profile-service-byline">
                                <span class="user-profile-service-author">{{ name }}</span>
                                <span aria-hidden="true">·</span>
                                <span>{{ service.category?.name }}</span>
                            </span>
                            <span class="user-profile-service-description">{{ service.description }}</span>
                        </a>
                        <button
                            type="button"
                            class="user-profile-respond"
                            :disabled="isOwnProfile || isResponded(service) || isResponding(service.id)"
                            @click="respond(service)"
                        >{{ responseLabel(service) }}</button>
                        <p v-if="responseErrors[String(service.id)]" class="user-profile-response-note user-profile-response-note--error" role="alert">
                            {{ responseErrors[String(service.id)] }}
                        </p>
                        <p v-else-if="isResponded(service)" class="user-profile-response-note" role="status">
                            Исполнитель получит уведомление в Telegram.
                        </p>
                    </article>
                </div>
                <p v-else class="user-profile-empty">У пользователя пока нет опубликованных услуг.</p>
            </section>
        </template>
    </section>
</template>

<style scoped>
.user-profile-page { min-width: 0; }
.user-profile-back-row { min-height: 44px; margin-top: -4px; }
.user-profile-back { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; color: var(--color-ink); font-size: 13px; font-weight: 700; }
.user-profile-back img { flex: 0 0 auto; }
.user-profile-identity { display: flex; align-items: center; gap: 13px; margin-top: 16px; }
.user-profile-avatar { display: grid; flex: 0 0 54px; width: 54px; height: 54px; place-items: center; border-radius: 50%; background: #b3c6e7; color: var(--color-ink); font-size: 21px; line-height: 26px; font-weight: 800; }
.user-profile-identity-copy h1 { font-size: 23px; line-height: 29px; letter-spacing: -.6px; font-weight: 800; overflow-wrap: anywhere; }
.user-profile-identity-copy p { margin-top: 1px; color: var(--color-muted); font-size: 12px; line-height: 17px; font-weight: 500; }
.user-profile-about { margin-top: 16px; padding: 13px 14px; border: 1px solid #d9e3f1; border-radius: 14px; background: #f7f9fd; }
.user-profile-about h2 { color: var(--color-ink); font-size: 12px; line-height: 17px; font-weight: 750; }
.user-profile-about p { margin-top: 5px; color: var(--color-muted); font-size: 13px; line-height: 20px; font-weight: 500; white-space: pre-wrap; overflow-wrap: anywhere; }
.user-profile-services { margin-top: 45px; }
.user-profile-about + .user-profile-services { margin-top: 24px; }
.user-profile-services-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 15px; }
.user-profile-services-heading h2 { font-size: 17px; line-height: 23px; letter-spacing: -.35px; font-weight: 800; overflow-wrap: anywhere; }
.user-profile-services-heading > span { flex: 0 0 auto; color: var(--color-muted); font-size: 10px; line-height: 15px; font-weight: 500; }
.user-profile-service-list { display: flex; flex-direction: column; gap: 10px; }
.user-profile-service-card { display: flex; flex-direction: column; gap: 9px; padding: 13px; border: 1px solid #d9e3f1; border-radius: 15px; background: #fff; }
.user-profile-service-body { display: flex; flex-direction: column; gap: 8px; min-width: 0; color: inherit; }
.user-profile-service-title-row { display: flex; align-items: flex-start; gap: 8px; }
.user-profile-service-title { flex: 1; min-width: 0; overflow-wrap: anywhere; color: var(--color-ink); font-size: 15px; line-height: 20px; font-weight: 750; }
.user-profile-service-title-row img { flex: 0 0 auto; }
.user-profile-service-price { color: var(--color-ink); font-size: 19px; line-height: 24px; font-weight: 800; }
.user-profile-service-byline { display: flex; flex-wrap: wrap; gap: 5px; color: var(--color-muted); font-size: 11px; line-height: 16px; font-weight: 500; }
.user-profile-service-author { color: var(--color-ink); text-decoration: underline; text-underline-offset: 2px; }
.user-profile-service-description { display: -webkit-box; min-height: 63px; overflow: hidden; color: var(--color-muted); font-size: 13px; line-height: 21px; font-weight: 400; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow-wrap: anywhere; }
.user-profile-respond { min-height: 44px; width: 100%; padding: 10px; border: 0; border-radius: 11px; background: var(--color-yellow); color: var(--color-ink); font-size: 13px; line-height: 18px; font-weight: 700; }
.user-profile-respond:disabled { opacity: .68; cursor: default; }
.user-profile-response-note { color: var(--color-muted); font-size: 11px; line-height: 16px; text-align: center; }
.user-profile-response-note--error { color: #8d3540; }
.user-profile-empty, .user-profile-state, .user-profile-error { margin-top: 18px; color: var(--color-muted); font-size: 13px; line-height: 20px; font-weight: 500; }
.user-profile-error { display: grid; gap: 12px; color: #8d3540; }
</style>
