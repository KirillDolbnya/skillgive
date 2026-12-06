<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import ManagementHeader from '../components/ManagementHeader.vue';
import chevronIcon from '../../images/icons/management/chevron-down.svg';
import photoIcon from '../../images/icons/management/photo.svg';
import infoIcon from '../../images/icons/management/info.svg';
import {
    createIdempotencyKey,
    createServiceEditSubmission,
    createSubmission,
    getMyService,
    getSubmission,
    listCategories,
    updateSubmission,
    uploadImages,
} from '../services/management.js';

const props = defineProps({
    submissionId: { type: [String, Number], default: null },
    serviceId: { type: [String, Number], default: null },
    priceOnly: { type: Boolean, default: false },
    backHref: { type: String, default: '' },
});
const emit = defineEmits(['saved']);

const form = reactive({ title: '', category_id: '', price: '', description: '' });
const categories = ref([]);
const existingImages = ref([]);
const rejectedImages = ref([]);
const resubmitting = ref(false);
const relatedServiceId = ref(null);
const photos = ref([]);
const loading = ref(true);
const saving = ref(false);
const loadError = ref('');
const formError = ref('');
const photoError = ref('');
const fieldErrors = ref({});
const unavailable = ref('');
const fileInput = ref(null);
const original = ref(null);
let loadController = null;
let saveController = null;
let disposed = false;
let loadSequence = 0;
let submitIntent = null;
let uploadIntent = null;

const isEditing = computed(() => props.submissionId !== null || props.serviceId !== null);
const back = computed(() => props.backHref || (props.submissionId !== null
    ? `#/submissions/${props.submissionId}`
    : props.serviceId !== null ? `#/my-services/${props.serviceId}` : '#/profile'));
const title = computed(() => props.priceOnly ? 'Изменить цену' : props.submissionId !== null
    ? 'Редактировать заявку' : props.serviceId !== null ? 'Редактировать услугу' : 'Новая услуга');
const description = computed(() => props.priceOnly ? 'Новая цена появится после проверки.'
    : isEditing.value ? 'Измени информацию об услуге.' : 'Расскажи, с чем можешь помочь.');
const submitLabel = computed(() => saving.value ? 'Сохраняем…' : props.submissionId !== null
    ? (resubmitting.value ? 'Отправить повторно' : 'Сохранить изменения') : 'Отправить на модерацию');
const minimumPrice = computed(() => props.submissionId !== null && !resubmitting.value ? 1 : 100);
const imagesCount = computed(() => existingImages.value.length + photos.value.length);

function clearPhotos() {
    for (const photo of photos.value) URL.revokeObjectURL(photo.preview);
    photos.value = [];
}

function errorMessage(error) {
    return error?.message || 'Не удалось выполнить запрос. Попробуй ещё раз.';
}

async function load() {
    const sequence = ++loadSequence;
    loadController?.abort();
    const controller = new AbortController();
    loadController = controller;
    loading.value = true;
    loadError.value = '';
    unavailable.value = '';
    formError.value = '';
    fieldErrors.value = {};
    photoError.value = '';
    original.value = null;
    existingImages.value = [];
    rejectedImages.value = [];
    resubmitting.value = false;
    relatedServiceId.value = null;
    clearPhotos();
    submitIntent = null;
    uploadIntent = null;
    Object.assign(form, { title: '', category_id: '', price: '', description: '' });

    try {
        const detailPromise = props.submissionId !== null ? getSubmission(props.submissionId, { signal: controller.signal })
            : props.serviceId !== null ? getMyService(props.serviceId, { signal: controller.signal }) : Promise.resolve(null);
        const [loadedCategories, detail] = await Promise.all([
            props.priceOnly ? Promise.resolve([]) : listCategories({ signal: controller.signal }), detailPromise,
        ]);
        if (disposed || sequence !== loadSequence) return;
        categories.value = loadedCategories;
        if (detail) {
            if (props.submissionId !== null && detail.status === 'denied') {
                resubmitting.value = true;
                relatedServiceId.value = detail.service?.id ?? null;
                rejectedImages.value = (detail.images || []).filter(image => image?.id && image?.url);
                if (relatedServiceId.value !== null) {
                    const current = await getMyService(relatedServiceId.value, { signal: controller.signal });
                    if (disposed || sequence !== loadSequence) return;
                    if (current.is_locked) unavailable.value = 'Изменения этой услуги уже на модерации. Дождись результата проверки.';
                    existingImages.value = (current.images || []).filter(image => image?.id && image?.url);
                }
            } else if (props.submissionId !== null && detail.status !== 'pending') {
                unavailable.value = 'Эта заявка уже рассмотрена. Изменять можно только заявки на модерации.';
            } else if (props.serviceId !== null && detail.is_locked) {
                unavailable.value = 'Изменения этой услуги уже на модерации. Дождись результата проверки.';
            }
            Object.assign(form, {
                title: detail.service_title ?? detail.title ?? '',
                category_id: String(detail.category?.id ?? ''),
                price: String(detail.price ?? ''),
                description: detail.description ?? '',
            });
            if (!resubmitting.value) existingImages.value = (detail.images || []).filter(image => image?.id && image?.url);
            original.value = { ...form };
        }
    } catch (error) {
        if (disposed || sequence !== loadSequence || error?.name === 'AbortError') return;
        loadError.value = errorMessage(error);
    } finally {
        if (!disposed && sequence === loadSequence) loading.value = false;
    }
}

function fieldError(name) {
    const error = fieldErrors.value[name] || (name === 'images'
        ? Object.entries(fieldErrors.value).find(([key]) => key.startsWith('images.'))?.[1] : null);
    return Array.isArray(error) ? error[0] : error || '';
}

function addPhotos(event) {
    const selected = Array.from(event.target.files || []);
    event.target.value = '';
    photoError.value = '';
    if (!selected.length) return;
    if (imagesCount.value + selected.length > 10) {
        photoError.value = 'Можно добавить не больше 10 фотографий.';
        return;
    }
    for (const file of selected) {
        if (!['image/jpeg', 'image/png'].includes(file.type)) {
            photoError.value = 'Выбери фотографии в формате JPG или PNG.';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            photoError.value = 'Размер каждой фотографии должен быть не больше 5 МБ.';
            return;
        }
    }
    for (const file of selected) {
        photos.value.push({ file, preview: URL.createObjectURL(file), uploadedId: null });
    }
}

function removePhoto(index) {
    URL.revokeObjectURL(photos.value[index].preview);
    photos.value.splice(index, 1);
    photoError.value = '';
}

function validate() {
    const errors = {};
    if (!props.priceOnly) {
        if (!form.title.trim()) errors.title = ['Укажи название услуги.'];
        else if (form.title.length > 255) errors.title = ['В названии должно быть не больше 255 символов.'];
        if (!form.category_id) errors.category_id = ['Выбери категорию.'];
        if (!form.description.trim()) errors.description = ['Расскажи, что входит в услугу.'];
        else if (form.description.length > 3000) errors.description = ['В описании должно быть не больше 3000 символов.'];
    }
    const price = Number(form.price);
    const priceChanged = resubmitting.value || !original.value || String(form.price) !== String(original.value.price);
    if (!String(form.price).trim() || !Number.isInteger(price) || price < 1) {
        errors.price = ['Укажи цену целым числом в рублях.'];
    } else if (priceChanged && price < minimumPrice.value) {
        errors.price = [`Минимальная цена — ${minimumPrice.value} ₽.`];
    }
    fieldErrors.value = errors;
    return Object.keys(errors).length === 0;
}

function getPayload() {
    const values = { title: form.title.trim(), description: form.description.trim(), price: Number(form.price), category_id: Number(form.category_id) };
    if (!isEditing.value || resubmitting.value) return values;
    if (props.priceOnly) return String(original.value?.price) === String(form.price) ? {} : { price: values.price };
    return Object.fromEntries(Object.entries(values).filter(([key, value]) => String(value) !== String(original.value?.[key])));
}

async function submit() {
    if (saving.value || loading.value || unavailable.value || !validate()) return;
    formError.value = '';
    photoError.value = '';
    const payload = getPayload();
    if (isEditing.value && !resubmitting.value && Object.keys(payload).length === 0 && photos.value.length === 0) {
        formError.value = 'Сначала измени информацию об услуге.';
        return;
    }
    saving.value = true;
    const controller = new AbortController();
    saveController = controller;
    try {
        const pending = photos.value.filter(photo => photo.uploadedId === null);
        if (pending.length) {
            const sameFiles = uploadIntent && uploadIntent.photos.length === pending.length
                && uploadIntent.photos.every((photo, index) => photo === pending[index]);
            if (!sameFiles) uploadIntent = { photos: [...pending], key: createIdempotencyKey() };
            const images = await uploadImages(pending.map(photo => photo.file), {
                idempotencyKey: uploadIntent.key, signal: controller.signal,
            });
            if (disposed) return;
            if (images.length !== pending.length || images.some(image => !Number.isInteger(image.id) || image.id < 1)) {
                throw new Error('Не удалось загрузить все фотографии. Попробуй ещё раз.');
            }
            images.forEach((image, index) => { pending[index].uploadedId = image.id; });
        }
        const imageIds = photos.value.map(photo => photo.uploadedId).filter(Boolean);
        if (imageIds.length) payload.images = imageIds;
        const serviceId = props.serviceId ?? relatedServiceId.value;
        const signature = JSON.stringify({ serviceId, payload });
        if (!submitIntent || submitIntent.signature !== signature) submitIntent = { signature, key: createIdempotencyKey() };
        const options = { signal: controller.signal, idempotencyKey: submitIntent.key };
        const result = props.submissionId !== null && !resubmitting.value
            ? await updateSubmission(props.submissionId, payload, options)
            : serviceId !== null
                ? await createServiceEditSubmission(serviceId, payload, options)
                : await createSubmission(payload, options);
        if (!disposed) emit('saved', result.id);
    } catch (error) {
        if (disposed || error?.name === 'AbortError') return;
        fieldErrors.value = error?.fieldErrors || error?.errors || {};
        formError.value = errorMessage(error);
    } finally {
        if (!disposed) saving.value = false;
    }
}

watch(() => [props.submissionId, props.serviceId, props.priceOnly], load, { immediate: true });
onBeforeUnmount(() => {
    disposed = true;
    loadController?.abort();
    saveController?.abort();
    clearPhotos();
});
</script>

<template>
    <section class="service-form-page">
        <ManagementHeader :title="title" :description="description" :back-href="back" back-label="Назад" />
        <p v-if="loading" class="service-form-state" role="status">Загружаем форму…</p>
        <div v-else-if="loadError" class="service-form-state">
            <p class="management-error" role="alert">{{ loadError }}</p>
            <button type="button" class="management-button" @click="load">Попробовать снова</button>
        </div>
        <div v-else-if="unavailable" class="service-form-state">
            <p class="management-error" role="alert">{{ unavailable }}</p>
            <a class="management-button management-button--primary" :href="back">Вернуться назад</a>
        </div>
        <form v-else class="service-form" :aria-busy="saving" novalidate @submit.prevent="submit">
            <p v-if="resubmitting" class="service-resubmit-note">После исправления будет создана новая заявка на модерацию.</p>
            <fieldset class="service-form-fields" :disabled="saving">
                <template v-if="!priceOnly">
                    <label class="service-field" for="service-title">
                        <span id="service-title-label">Название</span>
                        <input id="service-title" v-model="form.title" name="title" maxlength="255" placeholder="Например, помогу разобраться в Excel" aria-labelledby="service-title-label" :aria-invalid="!!fieldError('title')" :aria-describedby="fieldError('title') ? 'service-title-error' : undefined" />
                        <span v-if="fieldError('title')" id="service-title-error" class="service-field-error">{{ fieldError('title') }}</span>
                    </label>
                    <label class="service-field" for="service-category">
                        <span id="service-category-label">Категория</span>
                        <span class="service-select-input">
                            <select id="service-category" v-model="form.category_id" name="category_id" aria-labelledby="service-category-label" :aria-invalid="!!fieldError('category_id')" :aria-describedby="fieldError('category_id') ? 'service-category-error' : undefined">
                                <option disabled value="">Выбери категорию</option>
                                <option v-for="category in categories" :key="category.id" :value="String(category.id)">{{ category.name }}</option>
                            </select>
                            <img :src="chevronIcon" alt="" />
                        </span>
                        <span v-if="fieldError('category_id')" id="service-category-error" class="service-field-error">{{ fieldError('category_id') }}</span>
                    </label>
                </template>
                <label class="service-field" for="service-price">
                    <span id="service-price-label">Цена</span>
                    <span class="service-price-input"><input id="service-price" v-model="form.price" name="price" type="number" inputmode="numeric" step="1" :min="minimumPrice" placeholder="Укажи цену" aria-labelledby="service-price-label" :aria-invalid="!!fieldError('price')" :aria-describedby="fieldError('price') ? 'service-price-error' : undefined" /><span aria-hidden="true">₽</span></span>
                    <span v-if="fieldError('price')" id="service-price-error" class="service-field-error">{{ fieldError('price') }}</span>
                </label>
                <template v-if="!priceOnly">
                    <label class="service-field" for="service-description">
                        <span id="service-description-label">Описание</span>
                        <textarea id="service-description" v-model="form.description" name="description" maxlength="3000" rows="3" placeholder="Что входит в услугу и как ты поможешь?" aria-labelledby="service-description-label" :aria-invalid="!!fieldError('description')" :aria-describedby="fieldError('description') ? 'service-description-error' : undefined"></textarea>
                        <span v-if="fieldError('description')" id="service-description-error" class="service-field-error">{{ fieldError('description') }}</span>
                    </label>
                    <div class="service-field service-photos">
                        <p class="service-photo-label">Фотографии <span>по желанию</span></p>
                        <div v-if="rejectedImages.length" class="service-rejected-photos">
                            <p class="service-photo-hint">Фотографии из отклонённой заявки. Чтобы добавить их в новую заявку, выбери файлы заново.</p>
                            <div class="service-photo-grid">
                                <div v-for="image in rejectedImages" :key="`rejected-${image.id}`" class="service-photo-preview"><img :src="image.url" alt="Фотография из отклонённой заявки" /></div>
                            </div>
                        </div>
                        <div v-if="existingImages.length || photos.length" class="service-photo-grid">
                            <div v-for="image in existingImages" :key="`existing-${image.id}`" class="service-photo-preview">
                                <img :src="image.url" alt="Текущая фотография услуги" />
                            </div>
                            <div v-for="(photo, index) in photos" :key="photo.preview" class="service-photo-preview">
                                <img :src="photo.preview" :alt="photo.file.name" />
                                <button type="button" :aria-label="`Убрать фотографию ${index + 1}`" @click="removePhoto(index)">×</button>
                            </div>
                        </div>
                        <input ref="fileInput" class="service-photo-input" type="file" accept="image/jpeg,image/png" multiple tabindex="-1" aria-label="Выбрать фотографии" :disabled="saving || imagesCount >= 10" @change="addPhotos" />
                        <button class="service-photo-add" type="button" :disabled="imagesCount >= 10" @click="fileInput?.click()"><img :src="photoIcon" alt="" /> Добавить фото</button>
                        <p v-if="photoError || fieldError('images')" class="service-field-error" role="alert">{{ photoError || fieldError('images') }}</p>
                        <p v-if="photos.length || existingImages.length" class="service-photo-hint">{{ imagesCount }} из 10 · JPG или PNG, до 5 МБ</p>
                    </div>
                </template>
            </fieldset>
            <div class="management-actions management-actions--border service-form-actions">
                <p v-if="formError" class="management-error" role="alert">{{ formError }}</p>
                <p class="management-note"><img :src="infoIcon" alt="" /> {{ submissionId !== null && !resubmitting ? 'Изменения будут сохранены в заявке на модерации.' : 'После одобрения услуга появится в каталоге.' }}</p>
                <button class="management-button management-button--primary" type="submit" :disabled="saving">{{ submitLabel }}</button>
            </div>
        </form>
    </section>
</template>

<style scoped>
.service-form-page { display: flex; flex: 1; flex-direction: column; min-width: 0; }
.service-form { display: flex; flex: 1; flex-direction: column; min-width: 0; margin-top: 22px; }
.service-form-fields { display: flex; flex-direction: column; gap: 13px; min-width: 0; margin: 0; padding: 0 0 24px; border: 0; }
.service-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; color: var(--color-ink); font-size: 12px; line-height: 16px; font-weight: 750; }
.service-field input, .service-field select, .service-field textarea { display: block; width: 100%; min-height: 43px; padding: 9px 11px; border: 1px solid #dce4ef; border-radius: 10px; outline: none; background: #f7f9fd; color: var(--color-ink); font-family: inherit; font-size: 12px; line-height: 19px; font-weight: 500; }
.service-field textarea { min-height: 85px; resize: vertical; }
.service-field input::placeholder, .service-field textarea::placeholder { opacity: 1; color: #506582; }
.service-field input:focus, .service-field select:focus, .service-field textarea:focus { border-color: #7d9bc7; box-shadow: 0 0 0 2px #e7effb; }
.service-field [aria-invalid="true"] { border-color: #b94b5d; }
.service-field select { appearance: none; padding-right: 36px; }
.service-select-input { position: relative; }
.service-select-input > img { position: absolute; top: 50%; right: 12px; transform: translateY(-50%); pointer-events: none; }
.service-price-input { position: relative; }
.service-price-input input { padding-right: 32px; }
.service-price-input > span { position: absolute; top: 50%; right: 12px; transform: translateY(-50%); font-size: 14px; font-weight: 800; pointer-events: none; }
.service-field-error { color: #8d3540; font-size: 11px; line-height: 17px; font-weight: 500; }
.service-photo-label > span { margin-left: 4px; color: var(--color-muted); font-weight: 500; }
.service-photo-add { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; min-height: 55px; padding: 12px; border: 1px dashed #b3c6e7; border-radius: 11px; background: #f5f8fe; color: var(--color-ink); font-size: 12px; line-height: 20px; font-weight: 750; }
.service-photo-add:disabled { opacity: 0.6; cursor: default; }
.service-photo-input { position: absolute; width: 1px !important; height: 1px; min-height: 0 !important; padding: 0 !important; overflow: hidden; opacity: 0; pointer-events: none; }
.service-photo-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-block: 4px; }
.service-photo-preview { position: relative; aspect-ratio: 1; }
.service-photo-preview > img { width: 100%; height: 100%; border: 1px solid var(--color-divider); border-radius: 9px; object-fit: cover; }
.service-photo-preview > button { position: absolute; top: -4px; right: -4px; display: grid; place-items: center; width: 28px; height: 28px; padding: 0; border: 1px solid var(--color-divider); border-radius: 50%; background: #fff; color: var(--color-ink); font-size: 21px; line-height: 1; }
.service-photo-hint { color: var(--color-muted); font-size: 11px; line-height: 17px; font-weight: 500; }
.service-rejected-photos { display: flex; flex-direction: column; gap: 6px; }
.service-form-actions { margin-top: auto; padding-top: 13px; padding-bottom: 4px; }
.service-form-actions > .management-error { margin-top: 0; }
.service-form-state { display: grid; gap: 12px; margin-top: 22px; color: var(--color-muted); font-size: 13px; line-height: 20px; font-weight: 500; }
.service-resubmit-note { margin-bottom: 16px; padding: 10px 12px; border-radius: 10px; background: #f3f6fc; color: var(--color-muted); font-size: 12px; line-height: 19px; font-weight: 500; }
</style>
