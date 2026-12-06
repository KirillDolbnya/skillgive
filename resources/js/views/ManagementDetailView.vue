<script setup>
import { computed, onMounted, onScopeDispose, ref } from 'vue';
import ManagementHeader from '../components/ManagementHeader.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { deleteService, deleteSubmission, getMyService, getSubmission } from '../services/management.js';
import editIcon from '../../images/icons/management/edit.svg';
import editPriceIcon from '../../images/icons/management/edit-price.svg';
import infoIcon from '../../images/icons/management/info.svg';
import trashIcon from '../../images/icons/management/trash.svg';
import { formatSubmissionDate } from '../lib/date.js';

const props = defineProps({
    id: { type: String, required: true },
    kind: { type: String, required: true },
});

const record = ref(null);
const loading = ref(true);
const loadError = ref('');
const deleteError = ref('');
const deleting = ref(false);
const confirmDelete = ref(false);
const activePhoto = ref(0);
const controller = new AbortController();
const money = new Intl.NumberFormat('ru-RU');
const statuses = { pending: 'На модерации', denied: 'Отклонена', approved: 'Одобрена' };

const isService = props.kind === 'service';
const listHref = isService ? '#/my-services' : '#/submissions';
const itemHref = `${listHref}/${props.id}`;
const isPending = computed(() => record.value?.status === 'pending');
const isDenied = computed(() => record.value?.status === 'denied');
const isRevision = computed(() => Boolean(record.value?.service)
    && !record.value.submission_title?.toLowerCase().includes('создание'));
const canEdit = computed(() => isService ? !record.value?.is_locked : isPending.value || isDenied.value);
const canDelete = computed(() => isService ? !record.value?.is_locked : isPending.value);
const screenTitle = computed(() => {
    if (isService) return 'Моя услуга';
    if (!record.value) return 'Заявка';
    return isRevision.value ? 'Заявка на изменение' : 'Заявка на создание';
});
const headerDescription = computed(() => {
    if (isService || !record.value?.created_at) return '';
    const date = formatSubmissionDate(record.value.created_at, 'long');
    return date ? `Отправлена ${date}` : '';
});
const photos = computed(() => (record.value?.images ?? []).filter((image) => image.url));

function formatPrice(value) {
    return `${money.format(value)} ₽`;
}

async function load() {
    loading.value = true;
    loadError.value = '';
    try {
        const getDetail = isService ? getMyService : getSubmission;
        record.value = await getDetail(props.id, { signal: controller.signal });
    } catch (error) {
        if (!controller.signal.aborted) loadError.value = error.message || 'Не удалось загрузить данные.';
    } finally {
        loading.value = false;
    }
}

async function remove() {
    if (deleting.value || !canDelete.value) return;
    deleting.value = true;
    deleteError.value = '';
    try {
        const deleteRecord = isService ? deleteService : deleteSubmission;
        await deleteRecord(props.id, { signal: controller.signal });
        window.location.replace(listHref);
    } catch (error) {
        if (!controller.signal.aborted) deleteError.value = error.message || 'Не удалось удалить запись.';
    } finally {
        deleting.value = false;
        confirmDelete.value = false;
    }
}

onMounted(load);
onScopeDispose(() => controller.abort());
</script>

<template>
    <article class="management-detail">
        <ManagementHeader :title="screenTitle" :description="headerDescription" :back-href="listHref" :back-label="isService ? 'Мои услуги' : 'Заявки'" />
        <p v-if="loading" class="management-empty" role="status">Загрузка…</p>
        <div v-else-if="loadError" class="record-load-error">
            <p class="management-error" role="alert">{{ loadError }}</p>
            <button type="button" class="management-button" @click="load">Повторить</button>
        </div>

        <template v-else-if="record && isService">
            <div v-if="photos.length" class="record-gallery">
                <img class="record-photo" :src="photos[activePhoto].url" :alt="`Фото услуги ${activePhoto + 1}`" />
                <div v-if="photos.length > 1" class="record-thumbnails" aria-label="Фотографии услуги">
                    <button v-for="(photo, index) in photos" :key="photo.id" type="button" :aria-label="`Фото ${index + 1}`" :aria-pressed="index === activePhoto" @click="activePhoto = index">
                        <img :src="photo.url" alt="" />
                    </button>
                </div>
            </div>

            <div class="record-badges">
                <StatusBadge tone="published">Опубликована</StatusBadge>
                <StatusBadge v-if="record.category?.name">{{ record.category.name }}</StatusBadge>
            </div>
            <h2 class="record-title">{{ record.title }}</h2>
            <div class="record-price-row">
                <strong>{{ formatPrice(record.price) }}</strong>
                <a v-if="!record.is_locked" :href="`${itemHref}/price`">
                    <img :src="editPriceIcon" width="14" height="14" alt="" />
                    Изменить цену
                </a>
            </div>
            <section class="record-description" aria-labelledby="service-description-title">
                <h3 id="service-description-title">Об услуге</h3>
                <p>{{ record.description }}</p>
            </section>
            <p v-if="record.is_locked" class="management-note record-note">
                <img :src="infoIcon" width="15" height="15" alt="" />
                Изменения услуги на модерации. Редактирование и удаление станут доступны после проверки.
            </p>
        </template>

        <template v-else-if="record">
            <div v-if="statuses[record.status]" class="record-badges">
                <StatusBadge :tone="record.status">{{ statuses[record.status] }}</StatusBadge>
            </div>
            <h2 class="record-title">{{ record.service_title }}</h2>

            <section v-if="isDenied && record.rejection_reason" class="record-rejection" aria-labelledby="rejection-title">
                <h3 id="rejection-title">Причина отказа</h3>
                <p>{{ record.rejection_reason }}</p>
            </section>
            <p v-if="isRevision && (isDenied || isPending)" class="management-note record-note">
                <img :src="infoIcon" width="15" height="15" alt="" />
                В каталоге по-прежнему видна прежняя версия услуги.
            </p>

            <section class="management-card record-fields" aria-labelledby="submission-fields-title">
                <h3 id="submission-fields-title">{{ isRevision ? 'Предложенные изменения' : 'Данные услуги' }}</h3>
                <dl>
                    <template v-if="record.description && (!isRevision || record.status === 'approved' || record.description !== record.service.description)">
                        <dt>Описание</dt>
                        <dd>{{ record.description }}</dd>
                    </template>
                    <template v-if="record.price != null && (!isRevision || record.status === 'approved' || record.price !== record.service.price)">
                        <dt>Цена</dt>
                        <dd>{{ formatPrice(record.price) }}</dd>
                    </template>
                    <template v-if="record.category?.name && (!isRevision || record.category.id !== record.service.category?.id)">
                        <dt>Категория</dt>
                        <dd>{{ record.category.name }}</dd>
                    </template>
                    <template v-if="isRevision && record.service_title !== record.service.title">
                        <dt>Название</dt>
                        <dd>{{ record.service_title }}</dd>
                    </template>
                    <template v-if="photos.length">
                        <dt>Фотографии</dt>
                        <dd class="record-thumbnails">
                            <a v-for="photo in photos" :key="photo.id" :href="photo.url" target="_blank" rel="noopener" aria-label="Открыть фотографию">
                                <img :src="photo.url" alt="" loading="lazy" />
                            </a>
                        </dd>
                    </template>
                </dl>
            </section>
        </template>

        <footer v-if="record && (canEdit || canDelete || (record.status === 'approved' && record.service))" class="management-actions" :class="{ 'management-actions--border': !isService }">
            <template v-if="confirmDelete">
                <p class="record-confirmation" role="status">{{ isService ? 'Удалить услугу и связанные с ней заявки?' : 'Удалить эту заявку?' }}</p>
                <button class="management-button management-button--danger" type="button" :disabled="deleting" @click="remove">{{ deleting ? 'Удаляем…' : 'Да, удалить' }}</button>
                <button class="management-button" type="button" :disabled="deleting" @click="confirmDelete = false">Отмена</button>
            </template>
            <template v-else>
                <p v-if="deleteError" class="management-error" role="alert">{{ deleteError }}</p>
                <a v-if="canEdit" :href="`${itemHref}/edit`" class="management-button management-button--primary">
                    <img :src="editIcon" width="17" height="17" alt="" />
                    {{ isService ? 'Редактировать услугу' : isDenied ? 'Исправить и отправить' : 'Редактировать заявку' }}
                </a>
                <p v-if="isDenied" class="management-note">
                    <img :src="infoIcon" width="15" height="15" alt="" />
                    После исправления можно отправить новую заявку на проверку.
                </p>
                <a v-if="record.status === 'approved' && record.service" :href="`#/my-services/${record.service.id}`" class="management-button management-button--primary">Открыть услугу</a>
                <button v-if="canDelete" class="management-button management-button--danger" type="button" @click="confirmDelete = true">
                    <img v-if="isService" :src="trashIcon" width="17" height="17" alt="" />
                    {{ isService ? 'Удалить услугу' : 'Удалить заявку' }}
                </button>
            </template>
        </footer>
    </article>
</template>

<style scoped>
.record-load-error .management-button { margin-top: 12px; }
.record-gallery { margin-top: 15px; }
.record-photo { width: 100%; height: auto; aspect-ratio: 342 / 160; border-radius: 14px; object-fit: cover; background: #f3f6fc; }
.record-thumbnails { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
.record-thumbnails :is(button, a) { border: 1px solid var(--color-divider); padding: 2px; border-radius: 8px; background: #fff; }
.record-thumbnails button[aria-pressed="true"] { border-color: var(--color-ink); }
.record-thumbnails img { width: 48px; height: 48px; border-radius: 5px; object-fit: cover; }
.record-badges { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
.record-title { margin-top: 15px; font-size: 25px; line-height: 30px; letter-spacing: -0.95px; font-weight: 800; overflow-wrap: anywhere; }
.record-price-row { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-top: 12px; }
.record-price-row strong { font-size: 23px; line-height: 29px; letter-spacing: -0.92px; font-weight: 800; }
.record-price-row a { display: inline-flex; align-items: center; gap: 4px; padding-block: 10px; font-size: 11px; font-weight: 750; }
.record-description { margin-top: 15px; }
.record-description h3 { margin: 0; font-size: 18px; line-height: 24px; letter-spacing: -0.36px; font-weight: 800; }
.record-description p { margin-top: 4px; color: var(--color-muted); font-size: 12.5px; line-height: 20px; font-weight: 500; white-space: pre-wrap; overflow-wrap: anywhere; }
.record-rejection { margin-top: 16px; border: 1px solid #f1d9df; border-radius: 13px; padding: 13px 14px; background: #fff5f6; color: #623943; }
.record-rejection h3 { margin: 0 0 5px; color: #78343d; font-size: 13px; line-height: 18px; font-weight: 800; }
.record-rejection p { font-size: 12px; line-height: 18px; white-space: pre-wrap; overflow-wrap: anywhere; }
.record-note { margin-top: 11px; }
.record-fields { margin: 16px 0 26px; padding: 13px; border-radius: 13px; }
.record-fields h3 { margin: 0; font-size: 14px; line-height: 18px; font-weight: 800; }
.record-fields dl { margin: 0; }
.record-fields dt { margin-top: 6px; font-size: 11px; line-height: 19px; font-weight: 700; }
.record-fields dd { margin: 0; color: var(--color-muted); font-size: 12px; line-height: 19px; font-weight: 500; white-space: pre-wrap; overflow-wrap: anywhere; }
.record-confirmation { font-size: 13px; line-height: 20px; font-weight: 700; }
.management-actions:not(.management-actions--border) { padding-bottom: 0; }
</style>
