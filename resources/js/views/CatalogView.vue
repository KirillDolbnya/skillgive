<script>
const emptyFilters = () => ({ category_id: null, min_price: '', max_price: '', search: '' });
const cached = {
    filters: emptyFilters(), services: [], meta: null, loaded: false,
    categories: [], categoriesLoaded: false,
};
</script>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import CatalogFilterSheet from '../components/CatalogFilterSheet.vue';
import { listCategories } from '../services/management.js';
import { listServices, respondToService, withKnownServiceResponse } from '../services/catalog.js';
import { createIdempotencyKey } from '../lib/idempotency.js';
import filterIcon from '../../images/icons/catalog/filter.svg';
import rightIcon from '../../images/icons/catalog/right.svg';

const filters = ref({ ...cached.filters });
const searchDraft = ref(cached.filters.search || '');
const services = ref(cached.services.map(withKnownServiceResponse));
const meta = ref(cached.meta);
const loading = ref(!cached.loaded);
const loadingMore = ref(false);
const listError = ref('');
const moreError = ref('');
const filterOpen = ref(false);
const categories = ref([...cached.categories]);
const categoriesLoading = ref(false);
const categoriesError = ref('');
const money = new Intl.NumberFormat('ru-RU');
const plurals = new Intl.PluralRules('ru-RU');
const props = defineProps({ user: { type: Object, default: null } });
let listController;
let categoryController;
let requestId = 0;
let searchTimer;
const respondingIds = ref(new Set());
const responseErrors = ref({});
const responseIntents = new Map();

const countLabel = computed(() => {
    if (!meta.value) return loading.value ? 'Загрузка…' : '0 услуг';
    const forms = { one: 'услуга', few: 'услуги', many: 'услуг', other: 'услуги' };
    return `${meta.value.total} ${forms[plurals.select(meta.value.total)]}`;
});
const categoryName = computed(() => categories.value.find((category) => category.id === filters.value.category_id)?.name);
const appliedLabel = computed(() => [
    categoryName.value,
    filters.value.min_price !== '' ? `от ${money.format(Number(filters.value.min_price))} ₽` : '',
    filters.value.max_price !== '' ? `до ${money.format(Number(filters.value.max_price))} ₽` : '',
    filters.value.search ? `Поиск: ${filters.value.search}` : '',
].filter(Boolean).join(' · '));

function applySearch(value) {
    const search = String(value ?? '').trim();
    searchDraft.value = search;
    if (search === filters.value.search) return;

    filters.value = { ...filters.value, search };
    services.value = [];
    meta.value = null;
    cached.filters = { ...filters.value };
    cached.services = [];
    cached.meta = null;
    cached.loaded = false;
    void loadFirst();
}

function commitSearch() {
    clearTimeout(searchTimer);
    applySearch(searchDraft.value);
}

watch(searchDraft, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applySearch(value), 350);
});

function formatPrice(value) {
    return `${money.format(value)} ₽`;
}

function uniqueServices(items) {
    return [...new Map(items.map((service) => [service.id, service])).values()];
}

function isOwnService(service) {
    const viewerId = Number(props.user?.id);
    const ownerId = Number(service?.user?.id);
    return Number.isSafeInteger(viewerId) && viewerId > 0
        && Number.isSafeInteger(ownerId) && ownerId > 0 && viewerId === ownerId;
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
    if (isOwnService(service)) return 'Ваша услуга';
    if (isResponded(service)) return 'Отклик отправлен';
    return isResponding(service.id) ? 'Отправляем…' : 'Откликнуться';
}

async function respond(service) {
    if (!service || isResponded(service) || isOwnService(service) || isResponding(service.id)) return;
    const serviceId = String(service.id);
    const nextErrors = { ...responseErrors.value };
    delete nextErrors[serviceId];
    responseErrors.value = nextErrors;
    setResponding(serviceId, true);

    try {
        const intent = responseIntents.get(serviceId) || { key: createIdempotencyKey() };
        responseIntents.set(serviceId, intent);
        const result = await respondToService(service.id, { idempotencyKey: intent.key });
        service.is_responded = true;
        service.response_id = result.id;
        responseIntents.delete(serviceId);
        cached.services = services.value.map(withKnownServiceResponse);
    } catch (error) {
        responseErrors.value = {
            ...responseErrors.value,
            [serviceId]: error?.message || 'Не удалось отправить отклик. Попробуй ещё раз.',
        };
    } finally {
        setResponding(serviceId, false);
    }
}

async function loadFirst() {
    listController?.abort();
    listController = new AbortController();
    const current = ++requestId;
    loading.value = true;
    loadingMore.value = false;
    listError.value = '';
    moreError.value = '';
    try {
        const response = await listServices({ ...filters.value, page: 1 }, { signal: listController.signal });
        if (current !== requestId) return;
        services.value = uniqueServices(response.data.map(withKnownServiceResponse));
        meta.value = response.meta;
        Object.assign(cached, {
            filters: { ...filters.value }, services: [...services.value], meta: response.meta, loaded: true,
        });
    } catch (error) {
        if (current !== requestId || error?.name === 'AbortError') return;
        listError.value = error?.message || 'Не удалось загрузить каталог. Попробуй ещё раз.';
    } finally {
        if (current === requestId) loading.value = false;
    }
}

async function loadMore() {
    if (loading.value || loadingMore.value || !meta.value?.has_more_pages) return;
    listController?.abort();
    listController = new AbortController();
    const current = ++requestId;
    loadingMore.value = true;
    moreError.value = '';
    try {
        const response = await listServices({ ...filters.value, page: meta.value.current_page + 1 }, { signal: listController.signal });
        if (current !== requestId) return;
        services.value = uniqueServices([...services.value, ...response.data.map(withKnownServiceResponse)]);
        meta.value = response.meta;
        Object.assign(cached, { services: [...services.value], meta: response.meta, loaded: true });
    } catch (error) {
        if (current !== requestId || error?.name === 'AbortError') return;
        moreError.value = error?.message || 'Не удалось загрузить следующую страницу.';
    } finally {
        if (current === requestId) loadingMore.value = false;
    }
}

async function loadCategories() {
    if (cached.categoriesLoaded || categoriesLoading.value) return;
    categoryController?.abort();
    categoryController = new AbortController();
    categoriesLoading.value = true;
    categoriesError.value = '';
    try {
        categories.value = await listCategories({ signal: categoryController.signal });
        cached.categories = [...categories.value];
        cached.categoriesLoaded = true;
    } catch (error) {
        if (error?.name !== 'AbortError') categoriesError.value = error?.message || 'Не удалось загрузить категории.';
    } finally {
        categoriesLoading.value = false;
    }
}

function openFilters() {
    filterOpen.value = true;
    void loadCategories();
}

function applyFilters(value) {
    filterOpen.value = false;
    const next = {
        category_id: value?.category_id == null || value.category_id === '' ? null : Number(value.category_id),
        min_price: value?.min_price == null ? '' : String(value.min_price),
        max_price: value?.max_price == null ? '' : String(value.max_price),
        search: filters.value.search,
    };
    if (JSON.stringify(filters.value) === JSON.stringify(next)) return;
    filters.value = next;
    services.value = [];
    meta.value = null;
    cached.filters = { ...next };
    cached.services = [];
    cached.meta = null;
    cached.loaded = false;
    void loadFirst();
}

onMounted(() => { if (!cached.loaded) void loadFirst(); });
onBeforeUnmount(() => {
    clearTimeout(searchTimer);
    requestId += 1;
    listController?.abort();
    categoryController?.abort();
    if (!/^#\/catalog\/[1-9]\d*$/.test(window.location.hash)) cached.loaded = false;
});
</script>

<template>
    <section class="catalog-page">
        <header class="catalog-header">
            <h1 tabindex="-1">Каталог услуг</h1>
            <p>Выбери предложение от другого студента.</p>
            <label class="catalog-search" for="catalog-search-input">
                <svg class="catalog-search-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="10.8" cy="10.8" r="6.3" />
                    <path d="m15.4 15.4 4.1 4.1" />
                </svg>
                <input
                    id="catalog-search-input"
                    v-model="searchDraft"
                    type="search"
                    inputmode="search"
                    maxlength="255"
                    autocomplete="off"
                    placeholder="Поиск по названию и описанию"
                    aria-label="Поиск услуг по названию и описанию"
                    @keydown.enter.prevent="commitSearch"
                />
                <button v-if="searchDraft" type="button" class="catalog-search-clear" aria-label="Очистить поиск" @click="searchDraft = ''; commitSearch()">
                    <span aria-hidden="true">×</span>
                </button>
            </label>
            <div class="catalog-filter-row">
                <span aria-live="polite">{{ countLabel }}</span>
                <button type="button" class="catalog-filter-button" :aria-expanded="filterOpen" @click="openFilters">
                    <img :src="filterIcon" alt="" />
                    Фильтры
                </button>
            </div>
        </header>

        <section class="catalog-results" aria-labelledby="catalog-results-title">
            <h2 id="catalog-results-title">Предложения</h2>
            <p v-if="appliedLabel" class="catalog-applied-filters">{{ appliedLabel }}</p>

            <div v-if="loading" class="catalog-state" role="status">
                <span class="loading-indicator" aria-hidden="true"></span>
                Загружаем услуги…
            </div>
            <div v-else-if="listError" class="catalog-state catalog-state--error" role="alert">
                <p>{{ listError }}</p>
                <button type="button" class="catalog-secondary-button" @click="loadFirst">Попробовать снова</button>
            </div>
            <div v-else-if="services.length === 0" class="catalog-state">
                <p>Услуги не найдены.</p>
                <p>Попробуй изменить категорию или диапазон цены.</p>
            </div>
            <template v-else>
                <div class="catalog-list">
                    <article v-for="service in services" :key="service.id" class="catalog-card">
                        <a class="catalog-card-body" :href="`#/catalog/${service.id}`" :aria-label="`Подробнее об услуге «${service.title}»`">
                            <span class="catalog-card-title-row">
                                <span class="catalog-card-title">{{ service.title }}</span>
                                <img :src="rightIcon" alt="" />
                            </span>
                            <strong class="catalog-card-price">{{ formatPrice(service.price) }}</strong>
                            <span v-if="service.user?.name || service.category?.name" class="catalog-card-byline">
                                <span v-if="service.user?.name" class="catalog-card-author">{{ service.user.name }}</span>
                                <span v-if="service.user?.name && service.category?.name" aria-hidden="true">·</span>
                                <span v-if="service.category?.name">{{ service.category.name }}</span>
                            </span>
                            <span class="catalog-card-description">{{ service.description }}</span>
                        </a>
                        <button
                            type="button"
                            class="catalog-respond"
                            :disabled="isOwnService(service) || isResponded(service) || isResponding(service.id)"
                            @click="respond(service)"
                        >{{ responseLabel(service) }}</button>
                        <p v-if="responseErrors[String(service.id)]" class="catalog-response-message catalog-response-message--error" role="alert">
                            {{ responseErrors[String(service.id)] }}
                        </p>
                        <p v-else-if="isResponded(service)" class="catalog-response-message" role="status">
                            Исполнитель получит уведомление в Telegram.
                        </p>
                    </article>
                </div>

                <div class="catalog-pagination">
                    <button v-if="meta?.has_more_pages" type="button" class="catalog-secondary-button" :disabled="loadingMore" @click="loadMore">
                        {{ loadingMore ? 'Загружаем…' : 'Загрузить ещё' }}
                    </button>
                    <p v-if="moreError" class="catalog-more-error" role="alert">{{ moreError }}</p>
                    <p class="catalog-shown">Показано {{ services.length }} из {{ meta?.total ?? services.length }}</p>
                </div>
            </template>
        </section>

        <CatalogFilterSheet
            v-if="filterOpen"
            :categories="categories"
            :filters="filters"
            :categories-loading="categoriesLoading"
            :categories-error="categoriesError"
            @close="filterOpen = false"
            @apply="applyFilters"
        />
    </section>
</template>

<style scoped>
.catalog-page { min-width: 0; }
.catalog-header h1 { margin-top: 17px; font-size: 30px; line-height: 35px; letter-spacing: -1.35px; font-weight: 800; }
.catalog-header > p { margin-top: 7px; color: var(--color-muted); font-size: 14px; line-height: 22px; font-weight: 500; }
.catalog-search { display: flex; align-items: center; gap: 10px; height: 46px; margin-top: 13px; padding: 0 13px; border: 1px solid #d9e3f1; border-radius: 12px; background: #f5f8fd; color: var(--color-muted); }
.catalog-search:focus-within { border-color: #b6c8e5; box-shadow: 0 0 0 2px rgb(182 200 229 / 28%); }
.catalog-search-icon { flex: 0 0 18px; width: 18px; height: 18px; fill: none; stroke: var(--color-muted); stroke-width: 1.7; stroke-linecap: round; }
.catalog-search input { width: 100%; min-width: 0; height: 100%; padding: 0; border: 0; outline: 0; background: transparent; color: var(--color-ink); font: inherit; font-size: 13px; font-weight: 500; }
.catalog-search input::placeholder { opacity: 1; color: var(--color-muted); }
.catalog-search input::-webkit-search-cancel-button { display: none; }
.catalog-search-clear { display: grid; flex: 0 0 28px; width: 28px; height: 28px; place-items: center; padding: 0; border: 0; border-radius: 50%; background: #e7effb; color: var(--color-ink); font-size: 21px; line-height: 1; }
.catalog-filter-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 12px; }
.catalog-filter-row > span { color: var(--color-muted); font-size: 12px; line-height: 18px; font-weight: 400; }
.catalog-filter-button { display: flex; align-items: center; justify-content: center; gap: 8px; width: 132px; min-height: 44px; border: 1px solid #d9e3f1; border-radius: 12px; background: #eaf1fc; color: var(--color-ink); font-size: 13px; font-weight: 700; }
.catalog-filter-button img { flex: 0 0 auto; }
.catalog-results { margin-top: 19px; }
.catalog-results h2 { font-size: 19px; line-height: 25px; font-weight: 800; }
.catalog-applied-filters { margin-top: 4px; color: var(--color-muted); font-size: 11px; line-height: 16px; font-weight: 500; }
.catalog-list { display: flex; flex-direction: column; gap: 12px; margin-top: 13px; }
.catalog-card { display: flex; flex-direction: column; gap: 10px; padding: 16px; border: 1px solid #d9e3f1; border-radius: 16px; background: #fff; }
.catalog-card-body { display: flex; flex-direction: column; gap: 10px; min-width: 0; }
.catalog-card-title-row { display: flex; align-items: flex-start; gap: 8px; }
.catalog-card-title { flex: 1; min-width: 0; overflow-wrap: anywhere; font-size: 17px; line-height: 22px; font-weight: 700; }
.catalog-card-title-row img { flex: 0 0 auto; }
.catalog-card-price { font-size: 21px; line-height: 27px; font-weight: 800; }
.catalog-card-byline { display: flex; flex-wrap: wrap; gap: 5px; color: var(--color-muted); font-size: 12px; line-height: 17px; font-weight: 500; overflow-wrap: anywhere; }
.catalog-card-author { color: var(--color-ink); text-decoration: underline; text-underline-offset: 2px; }
.catalog-card-description { display: -webkit-box; min-height: 69px; overflow: hidden; color: var(--color-muted); font-size: 14px; line-height: 23px; font-weight: 400; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow-wrap: anywhere; }
.catalog-respond { min-height: 44px; width: 100%; padding: 10px; border: 0; border-radius: 11px; background: var(--color-yellow); color: var(--color-ink); font-size: 13px; line-height: 18px; font-weight: 700; }
.catalog-respond:disabled { opacity: .68; cursor: default; }
.catalog-response-message { color: var(--color-muted); font-size: 11px; line-height: 16px; text-align: center; }
.catalog-response-message--error { color: #8d3540; }
.catalog-pagination { display: flex; flex-direction: column; gap: 7px; margin-top: 15px; padding-bottom: 18px; }
.catalog-secondary-button { display: flex; align-items: center; justify-content: center; width: 100%; min-height: 46px; padding: 10px 12px; border: 1px solid #d9e3f1; border-radius: 11px; background: #fff; color: var(--color-ink); font-size: 13px; line-height: 18px; font-weight: 700; }
.catalog-secondary-button:disabled { opacity: .6; cursor: default; }
.catalog-shown { color: var(--color-muted); font-size: 11px; line-height: 17px; text-align: center; }
.catalog-more-error { color: #8d3540; font-size: 12px; line-height: 18px; text-align: center; }
.catalog-state { display: flex; flex-direction: column; align-items: center; gap: 9px; margin-top: 13px; padding: 28px 8px; color: var(--color-muted); font-size: 13px; line-height: 20px; text-align: center; }
.catalog-state--error { color: #8d3540; }
.catalog-state .catalog-secondary-button { margin-top: 8px; }
.catalog-respond:active:not(:disabled), .catalog-secondary-button:active:not(:disabled), .catalog-filter-button:active { filter: brightness(.97); }
@media (max-width: 359px) { .catalog-header h1 { font-size: 28px; } .catalog-header > p { font-size: 13px; } }
</style>
