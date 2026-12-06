<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { getService, respondToService } from '../services/catalog.js';
import { createIdempotencyKey } from '../lib/idempotency.js';
import backIcon from '../../images/icons/catalog/back.svg';

const props = defineProps({
    id: { type: String, required: true },
    user: { type: Object, default: null },
});

const service = ref(null);
const loading = ref(true);
const loadError = ref('');
const activePhoto = ref(0);
const photoFailed = ref(false);
const responding = ref(false);
const responseError = ref('');
const thumbnailStrip = ref(null);
const thumbnailButtons = ref([]);
const money = new Intl.NumberFormat('ru-RU');
let controller = null;
let sequence = 0;
let disposed = false;
let touchStartX = null;
let responseIntent = null;

const photos = computed(() => (Array.isArray(service.value?.images) ? service.value.images : [])
    .filter(image => typeof image?.url === 'string' && image.url.trim())
    .slice()
    .sort((left, right) => (Number(left.sort_order) || 0) - (Number(right.sort_order) || 0)));
const selectedPhoto = computed(() => photos.value[activePhoto.value] || photos.value[0] || null);
const performer = computed(() => {
    const detailUser = service.value?.user_id;
    if (detailUser && typeof detailUser === 'object') return detailUser;
    const user = service.value?.user;
    return user && typeof user === 'object' ? user : null;
});
const performerName = computed(() => {
    if (typeof performer.value?.name === 'string' && performer.value.name.trim()) return performer.value.name.trim();
    const id = performer.value?.id ?? (typeof service.value?.user_id === 'number' ? service.value.user_id : null);
    return id ? `Пользователь #${id}` : 'Исполнитель';
});
const performerInitial = computed(() => {
    const name = typeof performer.value?.name === 'string' ? performer.value.name.trim() : '';
    return name ? Array.from(name)[0].toLocaleUpperCase('ru-RU') : '?';
});
const isOwnService = computed(() => {
    const viewerId = Number(props.user?.id);
    const ownerId = Number(performer.value?.id);
    return Number.isSafeInteger(viewerId) && viewerId > 0
        && Number.isSafeInteger(ownerId) && ownerId > 0 && viewerId === ownerId;
});
const isResponded = computed(() => service.value?.is_responded === true
    || (Number.isSafeInteger(service.value?.response_id) && service.value.response_id > 0));
const price = computed(() => {
    const value = Number(service.value?.price);
    return Number.isFinite(value) ? `${money.format(value)} ₽` : 'Цена не указана';
});

function selectPhoto(index) {
    if (index < 0 || index >= photos.value.length || index === activePhoto.value) return;
    activePhoto.value = index;
    nextTick(() => {
        const strip = thumbnailStrip.value;
        const button = thumbnailButtons.value[index];
        if (!strip || !button) return;
        strip.scrollTo({
            left: button.offsetLeft - (strip.clientWidth - button.clientWidth) / 2,
            behavior: 'smooth',
        });
    });
}

function showPreviousPhoto() {
    selectPhoto(activePhoto.value - 1);
}

function showNextPhoto() {
    selectPhoto(activePhoto.value + 1);
}

function onGalleryTouchStart(event) {
    touchStartX = event.changedTouches?.[0]?.clientX ?? null;
}

function onGalleryTouchEnd(event) {
    const endX = event.changedTouches?.[0]?.clientX;
    if (touchStartX === null || typeof endX !== 'number') return;
    const delta = endX - touchStartX;
    touchStartX = null;
    if (Math.abs(delta) < 36) return;
    if (delta < 0) showNextPhoto();
    else showPreviousPhoto();
}

async function respond() {
    if (!service.value || responding.value || isResponded.value || isOwnService.value) return;
    responseError.value = '';
    responding.value = true;

    try {
        if (!responseIntent || responseIntent.serviceId !== String(service.value.id)) {
            responseIntent = { serviceId: String(service.value.id), key: createIdempotencyKey() };
        }
        const response = await respondToService(service.value.id, { idempotencyKey: responseIntent.key });
        service.value.is_responded = true;
        service.value.response_id = response.id;
        responseIntent = null;
    } catch (error) {
        responseError.value = error?.message || 'Не удалось отправить отклик. Попробуй ещё раз.';
    } finally {
        responding.value = false;
    }
}

async function load() {
    const current = ++sequence;
    controller?.abort();
    const request = new AbortController();
    controller = request;
    loading.value = true;
    loadError.value = '';
    service.value = null;
    activePhoto.value = 0;
    photoFailed.value = false;
    thumbnailButtons.value = [];

    try {
        const detail = await getService(props.id, { signal: request.signal });
        if (disposed || current !== sequence) return;
        if (!detail || typeof detail.title !== 'string') throw new Error('Не удалось получить данные услуги. Попробуй ещё раз.');
        service.value = detail;
        loading.value = false;
    } catch (error) {
        if (!disposed && current === sequence && !request.signal.aborted) {
            loadError.value = error?.message || 'Не удалось загрузить услугу. Попробуй ещё раз.';
        }
    } finally {
        if (!disposed && current === sequence) loading.value = false;
    }
}

watch(selectedPhoto, () => { photoFailed.value = false; });
watch(() => props.id, load, { immediate: true });
onBeforeUnmount(() => {
    disposed = true;
    controller?.abort();
});
</script>

<template>
    <article class="catalog-detail" :aria-busy="loading">
        <div class="catalog-detail-back-row">
            <a class="catalog-detail-back" href="#/catalog">
                <img :src="backIcon" width="17" height="17" alt="" />
                К каталогу
            </a>
        </div>

        <p v-if="loading" class="catalog-detail-state" role="status">Загружаем услугу…</p>
        <div v-else-if="loadError" class="catalog-detail-error">
            <h1 tabindex="-1">Не удалось загрузить услугу</h1>
            <p role="alert">{{ loadError }}</p>
            <button type="button" class="management-button" @click="load">Попробовать снова</button>
        </div>

        <template v-else-if="service">
            <div class="catalog-detail-gallery">
                <div
                    class="catalog-detail-stage"
                    role="group"
                    :aria-label="photos.length > 1 ? `Фото ${activePhoto + 1} из ${photos.length}` : 'Фото услуги'"
                    @touchstart.passive="onGalleryTouchStart"
                    @touchend.passive="onGalleryTouchEnd"
                >
                    <img
                        v-if="selectedPhoto && !photoFailed"
                        class="catalog-detail-hero"
                        :src="selectedPhoto.url"
                        :alt="`${service.title} — фото ${activePhoto + 1} из ${photos.length}`"
                        @error="photoFailed = true"
                    />
                    <div v-else class="catalog-detail-photo-placeholder">
                        {{ selectedPhoto ? 'Не удалось загрузить фотографию' : 'Фотографии не добавлены' }}
                    </div>
                    <template v-if="photos.length > 1">
                        <button
                            type="button"
                            class="catalog-detail-slide-control catalog-detail-slide-control--previous"
                            aria-label="Предыдущее фото"
                            :disabled="activePhoto === 0"
                            @click="showPreviousPhoto"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 5-7 7 7 7" /></svg>
                        </button>
                        <button
                            type="button"
                            class="catalog-detail-slide-control catalog-detail-slide-control--next"
                            aria-label="Следующее фото"
                            :disabled="activePhoto === photos.length - 1"
                            @click="showNextPhoto"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 5 7 7-7 7" /></svg>
                        </button>
                    </template>
                </div>
                <div v-if="photos.length > 1" ref="thumbnailStrip" class="catalog-detail-thumbnails" role="group" aria-label="Миниатюры фотографий услуги">
                    <button
                        v-for="(photo, index) in photos"
                        ref="thumbnailButtons"
                        :key="photo.id ?? photo.url"
                        type="button"
                        :aria-label="`Показать фото ${index + 1} из ${photos.length}`"
                        :aria-pressed="index === activePhoto"
                        @click="selectPhoto(index)"
                    >
                        <img :src="photo.url" alt="" loading="lazy" />
                    </button>
                </div>
            </div>

            <div class="catalog-detail-copy">
                <div v-if="service.category?.name" class="catalog-detail-category-row">
                    <span class="catalog-detail-category">{{ service.category.name }}</span>
                </div>
                <h1 class="catalog-detail-title" tabindex="-1">{{ service.title }}</h1>
                <p class="catalog-detail-price">{{ price }}</p>

                <div class="catalog-detail-performer">
                    <span class="catalog-detail-avatar" aria-hidden="true">{{ performerInitial }}</span>
                    <div class="catalog-detail-performer-copy">
                        <p class="catalog-detail-performer-name">{{ performerName }}</p>
                        <p class="catalog-detail-performer-label">Исполнитель</p>
                    </div>
                </div>

                <section class="catalog-detail-description" aria-labelledby="catalog-service-description">
                    <h2 id="catalog-service-description">Об услуге</h2>
                    <p>{{ service.description }}</p>
                </section>
            </div>

            <footer class="catalog-detail-footer">
                <button
                    class="catalog-detail-respond"
                    type="button"
                    :disabled="responding || isResponded || isOwnService"
                    @click="respond"
                >{{ isOwnService ? 'Ваша услуга' : isResponded ? 'Отклик отправлен' : responding ? 'Отправляем…' : 'Откликнуться' }}</button>
                <p v-if="responseError" class="catalog-detail-response-message catalog-detail-response-message--error" role="alert">
                    {{ responseError }}
                </p>
                <p v-else-if="isOwnService" class="catalog-detail-response-message">
                    На свою услугу нельзя откликнуться.
                </p>
                <p v-else-if="isResponded" class="catalog-detail-response-message" role="status">
                    Исполнитель получит уведомление в Telegram.
                </p>
            </footer>
        </template>
    </article>
</template>

<style scoped>
.catalog-detail {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    margin-top: -4px;
    margin-bottom: -24px;
}

.catalog-detail-back-row { min-height: 44px; }
.catalog-detail-back { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; color: var(--color-ink); font-size: 13px; font-weight: 700; }
.catalog-detail-back img { flex: 0 0 auto; }
.catalog-detail-gallery { margin-top: 6px; }
.catalog-detail-stage { position: relative; overflow: hidden; border-radius: 15px; touch-action: pan-y; }
.catalog-detail-hero, .catalog-detail-photo-placeholder { width: 100%; aspect-ratio: 342 / 181; border-radius: 15px; background: #f3f6fc; }
.catalog-detail-hero { height: auto; object-fit: cover; }
.catalog-detail-photo-placeholder { display: flex; align-items: center; justify-content: center; padding: 18px; color: var(--color-muted); font-size: 13px; line-height: 20px; font-weight: 500; text-align: center; }
.catalog-detail-slide-control { position: absolute; top: 50%; display: grid; width: 36px; height: 36px; place-items: center; padding: 0; transform: translateY(-50%); border: 1px solid rgb(217 227 241 / 88%); border-radius: 50%; background: rgb(255 255 255 / 92%); color: var(--color-ink); }
.catalog-detail-slide-control--previous { left: 9px; }
.catalog-detail-slide-control--next { right: 9px; }
.catalog-detail-slide-control svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.catalog-detail-slide-control:disabled { opacity: .48; }
.catalog-detail-thumbnails { display: flex; gap: 8px; width: 100%; margin-top: 8px; overflow-x: auto; overscroll-behavior-inline: contain; scroll-snap-type: x mandatory; scrollbar-width: none; }
.catalog-detail-thumbnails::-webkit-scrollbar { display: none; }
.catalog-detail-thumbnails button { flex: 0 0 auto; padding: 2px; border: 1px solid var(--color-divider); border-radius: 8px; background: #fff; scroll-snap-align: center; }
.catalog-detail-thumbnails button[aria-pressed="true"] { border-color: var(--color-ink); }
.catalog-detail-thumbnails button:focus-visible { outline: 2px solid #b3c6e7; outline-offset: 2px; }
.catalog-detail-thumbnails img { display: block; width: 56px; height: 42px; border-radius: 5px; object-fit: cover; }
.catalog-detail-copy { padding-top: 16px; padding-bottom: 24px; }
.catalog-detail-category-row { display: flex; min-height: 25px; }
.catalog-detail-category { display: inline-flex; align-items: center; min-height: 25px; padding: 3px 9px; border-radius: 7px; background: #e8effa; color: var(--color-ink); font-size: 11px; line-height: 19px; font-weight: 700; overflow-wrap: anywhere; }
.catalog-detail-title { margin-top: 8px; font-size: 28px; line-height: 31.64px; letter-spacing: -1.26px; font-weight: 800; overflow-wrap: anywhere; }
.catalog-detail-price { min-height: 42px; padding-top: 10px; font-size: 26px; line-height: 32px; letter-spacing: -1.04px; font-weight: 800; }
.catalog-detail-performer { display: flex; align-items: center; gap: 10px; margin-top: 13px; padding-block: 10px; border-top: 1px solid var(--color-divider); border-bottom: 1px solid var(--color-divider); }
.catalog-detail-avatar { display: grid; flex: 0 0 37px; place-items: center; width: 37px; height: 37px; border-radius: 50%; background: var(--color-blue); font-size: 14px; font-weight: 800; }
.catalog-detail-performer-copy { min-width: 0; }
.catalog-detail-performer-name { font-size: 13px; line-height: 17px; font-weight: 800; overflow-wrap: anywhere; }
.catalog-detail-performer-label { color: var(--color-muted); font-size: 11px; line-height: 16px; font-weight: 500; }
.catalog-detail-description { padding-top: 13px; }
.catalog-detail-description h2 { font-size: 19px; line-height: 25px; letter-spacing: -0.475px; font-weight: 800; }
.catalog-detail-description > p { padding-top: 5px; color: var(--color-muted); font-size: 13px; line-height: 20px; font-weight: 500; white-space: pre-wrap; overflow-wrap: anywhere; }
.catalog-detail-footer { position: sticky; z-index: 2; bottom: calc(73px + var(--content-bottom)); min-height: 99px; margin: auto calc(-1 * var(--management-right)) 0 calc(-1 * var(--management-left)); padding: 11px var(--management-right) 12px var(--management-left); border-top: 1px solid var(--color-divider); background: #fff; }
.catalog-detail-respond { display: flex; align-items: center; justify-content: center; width: 100%; min-height: 50px; padding: 1px 6px; border: 0; border-radius: 13px; background: var(--color-yellow); color: var(--color-ink); font-size: 14px; line-height: 20px; font-weight: 800; }
.catalog-detail-respond:disabled { opacity: .68; cursor: default; }
.catalog-detail-response-message { padding-top: 6px; color: var(--color-muted); font-size: 11px; line-height: 16px; text-align: center; }
.catalog-detail-response-message--error { color: #8d3540; }
.catalog-detail-respond:active:not(:disabled) { filter: brightness(0.96); }
.catalog-detail-state { padding-top: 22px; color: var(--color-muted); font-size: 13px; line-height: 20px; font-weight: 500; }
.catalog-detail-error { display: grid; gap: 14px; padding-top: 22px; }
.catalog-detail-error h1 { font-size: 24px; line-height: 30px; letter-spacing: -0.8px; font-weight: 800; }
.catalog-detail-error p { color: #8d3540; font-size: 13px; line-height: 20px; font-weight: 500; }
</style>
