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
const modalThumbnailStrip = ref(null);
const modalThumbnailButtons = ref([]);
const photoViewer = ref(null);
const photoViewerCloseButton = ref(null);
const photoViewerOpen = ref(false);
const modalPhotoFailed = ref(false);
const money = new Intl.NumberFormat('ru-RU');
let controller = null;
let sequence = 0;
let disposed = false;
let touchStartX = null;
let responseIntent = null;
let previousPhotoFocus = null;
let previousBodyOverflow = null;
let previousRootOverflow = null;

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

function scrollThumbnailStrip(strip, buttons, index) {
    const element = strip.value;
    const button = buttons.value[index];
    if (!element || !button) return;
    element.scrollTo({
        left: button.offsetLeft - (element.clientWidth - button.clientWidth) / 2,
        behavior: 'smooth',
    });
}

function selectPhoto(index) {
    if (index < 0 || index >= photos.value.length || index === activePhoto.value) return;
    activePhoto.value = index;
    nextTick(() => {
        scrollThumbnailStrip(thumbnailStrip, thumbnailButtons, index);
        scrollThumbnailStrip(modalThumbnailStrip, modalThumbnailButtons, index);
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

function onPhotoViewerKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        closePhotoViewer();
        return;
    }
    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        showPreviousPhoto();
        return;
    }
    if (event.key === 'ArrowRight') {
        event.preventDefault();
        showNextPhoto();
        return;
    }
    if (event.key !== 'Tab' || !photoViewer.value) return;

    const controls = Array.from(photoViewer.value.querySelectorAll('button:not([disabled])'))
        .filter((element) => element.getClientRects().length > 0);
    const first = controls[0];
    const last = controls[controls.length - 1];
    if (!first) return;
    const focused = document.activeElement;
    if (event.shiftKey && (focused === first || !controls.includes(focused))) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && (focused === last || !controls.includes(focused))) {
        event.preventDefault();
        first.focus();
    }
}

async function openPhotoViewer() {
    if (!selectedPhoto.value || photoFailed.value || photoViewerOpen.value) return;
    previousPhotoFocus = document.activeElement;
    previousBodyOverflow = document.body.style.overflow;
    previousRootOverflow = document.documentElement.style.overflow;
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overflow = 'hidden';
    photoViewerOpen.value = true;
    modalPhotoFailed.value = false;
    document.addEventListener('keydown', onPhotoViewerKeydown, true);
    await nextTick();
    photoViewerCloseButton.value?.focus({ preventScroll: true });
}

function closePhotoViewer(restoreFocus = true) {
    if (!photoViewerOpen.value) return;
    photoViewerOpen.value = false;
    document.removeEventListener('keydown', onPhotoViewerKeydown, true);
    document.body.style.overflow = previousBodyOverflow ?? '';
    document.documentElement.style.overflow = previousRootOverflow ?? '';
    const focusTarget = previousPhotoFocus;
    previousPhotoFocus = null;
    if (restoreFocus && focusTarget instanceof HTMLElement && focusTarget.isConnected) {
        nextTick(() => focusTarget.focus({ preventScroll: true }));
    }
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

watch(selectedPhoto, () => {
    photoFailed.value = false;
    modalPhotoFailed.value = false;
});
watch(() => props.id, load, { immediate: true });
onBeforeUnmount(() => {
    disposed = true;
    controller?.abort();
    closePhotoViewer(false);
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
                    <button
                        v-if="selectedPhoto && !photoFailed"
                        type="button"
                        class="catalog-detail-open-photo"
                        :aria-label="`Открыть фото ${activePhoto + 1} из ${photos.length} на весь экран`"
                        @click="openPhotoViewer"
                    >
                        <img
                            class="catalog-detail-hero"
                            :src="selectedPhoto.url"
                            :alt="`${service.title} — фото ${activePhoto + 1} из ${photos.length}`"
                            @error="photoFailed = true"
                        />
                        <span class="catalog-detail-open-photo-hint" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M8 4H4v4m0-4 6 6m6-6h4v4m0-4-6 6M4 16v4h4m-4 0 6-6m10 2v4h-4m4 0-6-6" /></svg>
                        </span>
                    </button>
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

                <a class="catalog-detail-performer" :href="`#/users/${performer?.id}`" :aria-label="`Открыть профиль пользователя ${performerName}`">
                    <span class="catalog-detail-avatar" aria-hidden="true">{{ performerInitial }}</span>
                    <div class="catalog-detail-performer-copy">
                        <p class="catalog-detail-performer-name">{{ performerName }}</p>
                        <p class="catalog-detail-performer-label">Исполнитель</p>
                    </div>
                    <svg class="catalog-detail-performer-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" /></svg>
                </a>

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

    <Teleport to="body">
        <div v-if="photoViewerOpen" class="catalog-photo-viewer-backdrop" @click.self="closePhotoViewer">
            <section
                ref="photoViewer"
                class="catalog-photo-viewer"
                role="dialog"
                aria-modal="true"
                :aria-label="`Фотографии услуги «${service?.title || ''}»`"
                tabindex="-1"
                @click.self="closePhotoViewer"
                @touchstart.passive="onGalleryTouchStart"
                @touchend.passive="onGalleryTouchEnd"
            >
                <header class="catalog-photo-viewer-header">
                    <span class="catalog-photo-viewer-count" aria-live="polite">{{ activePhoto + 1 }} / {{ photos.length }}</span>
                    <button ref="photoViewerCloseButton" class="catalog-photo-viewer-close" type="button" aria-label="Закрыть просмотр фото" @click="closePhotoViewer">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
                    </button>
                </header>

                <div class="catalog-photo-viewer-stage" role="group" :aria-label="`Фото ${activePhoto + 1} из ${photos.length}`" @click.self="closePhotoViewer">
                    <img
                        v-if="selectedPhoto && !modalPhotoFailed"
                        class="catalog-photo-viewer-image"
                        :src="selectedPhoto.url"
                        :alt="`${service?.title || 'Услуга'} — фото ${activePhoto + 1} из ${photos.length}`"
                        @error="modalPhotoFailed = true"
                    />
                    <p v-else class="catalog-photo-viewer-failed" role="status">Не удалось загрузить фотографию.</p>
                    <template v-if="photos.length > 1">
                        <button
                            type="button"
                            class="catalog-photo-viewer-arrow catalog-photo-viewer-arrow--previous"
                            aria-label="Предыдущее фото"
                            :disabled="activePhoto === 0"
                            @click="showPreviousPhoto"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 5-7 7 7 7" /></svg>
                        </button>
                        <button
                            type="button"
                            class="catalog-photo-viewer-arrow catalog-photo-viewer-arrow--next"
                            aria-label="Следующее фото"
                            :disabled="activePhoto === photos.length - 1"
                            @click="showNextPhoto"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 5 7 7-7 7" /></svg>
                        </button>
                    </template>
                </div>

                <div v-if="photos.length > 1" ref="modalThumbnailStrip" class="catalog-photo-viewer-thumbnails" role="group" aria-label="Миниатюры фотографий услуги">
                    <button
                        v-for="(photo, index) in photos"
                        ref="modalThumbnailButtons"
                        :key="photo.id ?? photo.url"
                        type="button"
                        :aria-label="`Показать фото ${index + 1} из ${photos.length}`"
                        :aria-pressed="index === activePhoto"
                        @click="selectPhoto(index)"
                    >
                        <img :src="photo.url" alt="" loading="lazy" />
                    </button>
                </div>
            </section>
        </div>
    </Teleport>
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
.catalog-detail-stage { position: relative; aspect-ratio: 16 / 10; overflow: hidden; border-radius: 15px; background: #f3f6fc; touch-action: pan-y; }
.catalog-detail-open-photo { position: absolute; z-index: 1; inset: 0; display: block; width: 100%; height: 100%; padding: 0; overflow: hidden; border: 0; border-radius: inherit; background: transparent; }
.catalog-detail-hero, .catalog-detail-photo-placeholder { width: 100%; height: 100%; background: #f3f6fc; }
.catalog-detail-hero { object-fit: cover; }
.catalog-detail-open-photo-hint { position: absolute; right: 9px; bottom: 9px; display: grid; width: 34px; height: 34px; place-items: center; border: 1px solid rgb(217 227 241 / 70%); border-radius: 50%; background: rgb(255 255 255 / 90%); color: var(--color-ink); }
.catalog-detail-open-photo-hint svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
.catalog-detail-photo-placeholder { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; padding: 18px; color: var(--color-muted); font-size: 13px; line-height: 20px; font-weight: 500; text-align: center; }
.catalog-detail-slide-control { position: absolute; z-index: 2; top: 50%; display: grid; width: 36px; height: 36px; place-items: center; padding: 0; transform: translateY(-50%); border: 1px solid rgb(217 227 241 / 88%); border-radius: 50%; background: rgb(255 255 255 / 92%); color: var(--color-ink); }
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
.catalog-detail-performer { display: flex; align-items: center; gap: 10px; margin-top: 13px; padding-block: 10px; border-top: 1px solid var(--color-divider); border-bottom: 1px solid var(--color-divider); color: inherit; text-decoration: none; }
.catalog-detail-performer-arrow { flex: 0 0 18px; width: 18px; height: 18px; margin-left: auto; fill: none; stroke: var(--color-muted); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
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
.catalog-photo-viewer-backdrop { position: fixed; z-index: 200; inset: 0; display: flex; background: rgb(8 15 27 / 96%); color: #fff; }
.catalog-photo-viewer { display: flex; flex: 1; min-width: 0; min-height: 0; flex-direction: column; padding: calc(10px + var(--content-top)) max(16px, var(--content-right)) calc(12px + var(--content-bottom)) max(16px, var(--content-left)); outline: none; touch-action: pan-y; }
.catalog-photo-viewer-header { display: flex; flex: 0 0 48px; align-items: center; justify-content: space-between; gap: 14px; }
.catalog-photo-viewer-count { color: rgb(255 255 255 / 82%); font-size: 13px; line-height: 18px; font-weight: 650; }
.catalog-photo-viewer-close { display: grid; flex: 0 0 42px; width: 42px; height: 42px; place-items: center; padding: 0; border: 1px solid rgb(255 255 255 / 25%); border-radius: 50%; background: rgb(255 255 255 / 12%); color: #fff; }
.catalog-photo-viewer-close svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; }
.catalog-photo-viewer-stage { position: relative; display: flex; flex: 1; min-height: 0; align-items: center; justify-content: center; overflow: hidden; touch-action: pan-y; }
.catalog-photo-viewer-image { display: block; max-width: 100%; max-height: 100%; border-radius: 8px; object-fit: contain; }
.catalog-photo-viewer-failed { color: rgb(255 255 255 / 75%); font-size: 13px; line-height: 20px; text-align: center; }
.catalog-photo-viewer-arrow { position: absolute; top: 50%; display: grid; width: 44px; height: 44px; place-items: center; padding: 0; transform: translateY(-50%); border: 1px solid rgb(255 255 255 / 28%); border-radius: 50%; background: rgb(255 255 255 / 15%); color: #fff; }
.catalog-photo-viewer-arrow--previous { left: 3px; }
.catalog-photo-viewer-arrow--next { right: 3px; }
.catalog-photo-viewer-arrow svg { width: 23px; height: 23px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.catalog-photo-viewer-arrow:disabled { opacity: .35; cursor: default; }
.catalog-photo-viewer-thumbnails { display: flex; flex: 0 0 auto; justify-content: center; gap: 8px; max-width: 100%; margin-top: 12px; padding: 2px 0; overflow-x: auto; overscroll-behavior-inline: contain; scroll-snap-type: x mandatory; scrollbar-width: none; }
.catalog-photo-viewer-thumbnails::-webkit-scrollbar { display: none; }
.catalog-photo-viewer-thumbnails button { flex: 0 0 auto; padding: 2px; border: 1px solid rgb(255 255 255 / 30%); border-radius: 8px; background: rgb(255 255 255 / 10%); scroll-snap-align: center; }
.catalog-photo-viewer-thumbnails button[aria-pressed="true"] { border-color: #fff; }
.catalog-photo-viewer-thumbnails button:focus-visible { outline: 2px solid #fff; outline-offset: 3px; }
.catalog-photo-viewer-thumbnails img { display: block; width: 56px; height: 42px; border-radius: 5px; object-fit: cover; }
</style>
