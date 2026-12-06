<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import ManagementHeader from '../components/ManagementHeader.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { listMyServices } from '../services/management.js';
import chevronIcon from '../../images/icons/management/chevron-right.svg';
import addIcon from '../../images/icons/management/add-service.svg';

const services = ref([]);
const loading = ref(true);
const error = ref('');
let controller;
let requestId = 0;

function formatPrice(price) {
    return `${new Intl.NumberFormat('ru-RU').format(price)} ₽`;
}

function serviceCount(count) {
    const forms = { one: 'услуга', few: 'услуги', many: 'услуг', other: 'услуги' };
    return `${count} ${forms[new Intl.PluralRules('ru').select(count)]}`;
}

async function load() {
    controller?.abort();
    controller = new AbortController();
    const currentRequest = ++requestId;
    loading.value = true;
    error.value = '';
    try {
        const data = await listMyServices({ signal: controller.signal });
        if (currentRequest === requestId) services.value = data;
    } catch (cause) {
        if (currentRequest === requestId && cause?.name !== 'AbortError') {
            error.value = cause?.message || 'Не удалось загрузить услуги. Попробуй ещё раз.';
        }
    } finally {
        if (currentRequest === requestId) loading.value = false;
    }
}

onMounted(load);
onBeforeUnmount(() => { requestId += 1; controller?.abort(); });
</script>

<template>
    <section class="my-services-page">
        <ManagementHeader title="Мои услуги" description="Здесь твои опубликованные услуги." back-href="#/profile" back-label="Профиль" />

        <div v-if="loading" class="service-list-state" role="status">
            <span class="loading-indicator" aria-hidden="true"></span>
            Загружаем услуги…
        </div>
        <div v-else-if="error" class="management-error service-list-state" role="alert">
            <p>{{ error }}</p>
            <button type="button" class="management-button" @click="load">Попробовать снова</button>
        </div>
        <template v-else>
            <div class="published-heading">
                <h2>Опубликованные</h2>
                <span>{{ serviceCount(services.length) }}</span>
            </div>

            <div v-if="services.length" class="published-list">
                <a v-for="service in services" :key="service.id" class="published-service" :href="`#/my-services/${service.id}`">
                    <span class="published-service-copy">
                        <span class="published-service-title">{{ service.title }}</span>
                        <span class="published-service-price">{{ formatPrice(service.price) }}</span>
                        <StatusBadge tone="published">Опубликована</StatusBadge>
                    </span>
                    <img class="published-service-chevron" :src="chevronIcon" alt="" />
                </a>
            </div>
            <div v-else class="management-empty services-empty">
                <p>Пока нет опубликованных услуг.</p>
                <p>Предложи то, что умеешь. После одобрения услуга появится здесь.</p>
            </div>

            <a class="management-button management-button--primary services-create" href="#/offer?from=services">
                <img :src="addIcon" alt="" />
                Предложить услугу
            </a>
        </template>
    </section>
</template>

<style scoped>
.published-heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 23px; }
.published-heading h2 { font-size: 18px; line-height: 24px; font-weight: 800; letter-spacing: -0.4px; }
.published-heading > span { flex-shrink: 0; color: #506582; font-size: 11px; line-height: 15px; font-weight: 500; }
.published-list { display: flex; flex-direction: column; gap: 10px; margin-top: 17px; }
.published-service { display: flex; align-items: center; gap: 11px; min-height: 96px; padding: 12px 13px; border: 1px solid #d5e1f2; border-radius: 15px; background: #ffffff; }
.published-service-copy { display: flex; flex: 1; min-width: 0; flex-direction: column; align-items: flex-start; }
.published-service-title { overflow-wrap: anywhere; font-size: 13px; line-height: 18px; font-weight: 800; letter-spacing: -0.1px; }
.published-service-price { margin-top: 2px; font-size: 13px; line-height: 17px; font-weight: 800; }
.published-service-copy :deep(.management-badge) { margin-top: 4px; }
.published-service-chevron { flex-shrink: 0; margin-left: auto; }
.services-create { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 17px; }
.service-list-state { display: flex; flex-direction: column; align-items: center; gap: 14px; padding: 32px 0; color: #506582; font-size: 13px; line-height: 20px; text-align: center; }
.services-empty { margin-top: 17px; }
.services-empty p + p { margin-top: 8px; }
@media (hover: hover) { .published-service:hover { background: #f3f6fc; } }
</style>
