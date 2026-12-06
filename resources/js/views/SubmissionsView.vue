<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import ManagementHeader from '../components/ManagementHeader.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { listSubmissions } from '../services/management.js';
import { formatSubmissionDate } from '../lib/date.js';
import chevronIcon from '../../images/icons/management/chevron-right.svg';
import addIcon from '../../images/icons/management/add-service.svg';

const submissions = ref([]);
const loading = ref(true);
const error = ref('');
const statuses = { pending: 'На модерации', denied: 'Отклонена', approved: 'Одобрена' };
let controller;
let requestId = 0;

function submissionKind(title) {
    if (title?.startsWith('Заявка на создание услуги')) return 'Создание услуги';
    if (title?.startsWith('Заявка на обновление услуги')) return 'Изменение услуги';
    return title || 'Заявка на услугу';
}

async function load() {
    controller?.abort();
    controller = new AbortController();
    const currentRequest = ++requestId;
    loading.value = true;
    error.value = '';
    try {
        const data = await listSubmissions({ signal: controller.signal });
        if (currentRequest === requestId) submissions.value = data;
    } catch (cause) {
        if (currentRequest === requestId && cause?.name !== 'AbortError') {
            error.value = cause?.message || 'Не удалось загрузить заявки. Попробуй ещё раз.';
        }
    } finally {
        if (currentRequest === requestId) loading.value = false;
    }
}

onMounted(load);
onBeforeUnmount(() => { requestId += 1; controller?.abort(); });
</script>

<template>
    <section class="submissions-page">
        <ManagementHeader title="Заявки" description="Проверка новых услуг и изменений." back-href="#/profile" back-label="Профиль" />

        <div v-if="loading" class="submission-list-state" role="status">
            <span class="loading-indicator" aria-hidden="true"></span>
            Загружаем заявки…
        </div>
        <div v-else-if="error" class="management-error submission-list-state" role="alert">
            <p>{{ error }}</p>
            <button type="button" class="management-button" @click="load">Попробовать снова</button>
        </div>
        <div v-else-if="submissions.length" class="submission-list">
            <a v-for="submission in submissions" :key="submission.id" class="submission-card" :href="`#/submissions/${submission.id}`">
                <span class="submission-meta">
                    <span>{{ submissionKind(submission.submission_title) }}</span>
                    <time v-if="submission.created_at" class="submission-date" :datetime="submission.created_at">
                        {{ formatSubmissionDate(submission.created_at) }}
                    </time>
                </span>
                <span class="submission-title">{{ submission.service_title }}</span>
                <span class="submission-card-bottom">
                    <StatusBadge :tone="submission.status">{{ statuses[submission.status] || 'Статус неизвестен' }}</StatusBadge>
                    <img :src="chevronIcon" alt="" />
                </span>
            </a>
        </div>
        <div v-else class="management-empty submissions-empty">
            <p>У тебя пока нет заявок.</p>
            <p>Здесь появятся новые услуги и изменения, отправленные на проверку.</p>
            <a class="management-button management-button--primary submissions-create" href="#/offer?from=submissions">
                <img :src="addIcon" alt="" />
                Предложить услугу
            </a>
        </div>
    </section>
</template>

<style scoped>
.submission-list { display: flex; flex-direction: column; gap: 10px; margin-top: 22px; }
.submission-card { display: flex; flex-direction: column; min-height: 105px; padding: 12px 13px; border: 1px solid #d5e1f2; border-radius: 15px; background: #ffffff; }
.submission-meta { display: flex; justify-content: space-between; align-items: center; gap: 8px; color: #506582; font-size: 11px; line-height: 15px; font-weight: 500; }
.submission-date { flex-shrink: 0; }
.submission-title { margin-top: 6px; overflow-wrap: anywhere; font-size: 14px; line-height: 18px; font-weight: 800; letter-spacing: -0.15px; }
.submission-card-bottom { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 7px; }
.submission-card-bottom > img { flex-shrink: 0; }
.submission-list-state { display: flex; flex-direction: column; align-items: center; gap: 14px; padding: 32px 0; color: #506582; font-size: 13px; line-height: 20px; text-align: center; }
.submissions-empty { margin-top: 22px; }
.submissions-empty p + p { margin-top: 8px; }
.submissions-create { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 18px; }
@media (hover: hover) { .submission-card:hover { background: #f3f6fc; } }
</style>
