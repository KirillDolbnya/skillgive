<script setup>
import { nextTick, onBeforeUnmount, onMounted, reactive, ref, useId, watch } from 'vue';
import closeIcon from '../../images/icons/catalog/close.svg';
import selectedRadioIcon from '../../images/icons/catalog/radio-selected.svg';
import emptyRadioIcon from '../../images/icons/catalog/radio-empty.svg';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    categoriesLoading: { type: Boolean, default: false },
    categoriesError: { type: String, default: '' },
});
const emit = defineEmits(['close', 'apply']);
const id = useId();
const dialog = ref(null);
const closeButton = ref(null);
const categoryInput = ref(null);
const minPriceInput = ref(null);
const maxPriceInput = ref(null);
const draft = reactive({ category_id: '', min_price: '', max_price: '' });
const errors = reactive({ category_id: '', min_price: '', max_price: '' });
let previousFocus;
let previousBodyOverflow;
let previousRootOverflow;
let previousBodyPadding;

function fieldValue(value) {
    return value === undefined || value === null ? '' : String(value);
}

function clearErrors() {
    errors.category_id = '';
    errors.min_price = '';
    errors.max_price = '';
}

watch(() => props.filters, (filters) => {
    draft.category_id = fieldValue(filters.category_id);
    draft.min_price = fieldValue(filters.min_price);
    draft.max_price = fieldValue(filters.max_price);
    clearErrors();
}, { immediate: true, deep: true });

function reset() {
    draft.category_id = '';
    draft.min_price = '';
    draft.max_price = '';
    clearErrors();
}

function readPrice(field, label) {
    const text = draft[field].trim();
    if (!text) return null;
    const number = Number(text);
    if (!/^\d+$/.test(text) || !Number.isSafeInteger(number) || number < 0) {
        errors[field] = `${label} должна быть целым неотрицательным числом.`;
        return null;
    }
    return number;
}

function apply() {
    clearErrors();
    const category = draft.category_id === '' ? null : Number(draft.category_id);
    if (category !== null && (!Number.isSafeInteger(category) || category < 1)) {
        errors.category_id = 'Выбери категорию из списка.';
    }
    const min = readPrice('min_price', 'Минимальная цена');
    const max = readPrice('max_price', 'Максимальная цена');
    if (!errors.min_price && !errors.max_price && min !== null && max !== null && max < min) {
        errors.max_price = 'Максимальная цена не может быть меньше минимальной.';
    }
    if (errors.category_id || errors.min_price || errors.max_price) {
        const target = errors.category_id ? categoryInput : errors.min_price ? minPriceInput : maxPriceInput;
        nextTick(() => target.value?.focus());
        return;
    }
    emit('apply', { category_id: category, min_price: min, max_price: max });
}

function clearPriceErrors() {
    errors.min_price = '';
    errors.max_price = '';
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        emit('close');
        return;
    }
    if (event.key !== 'Tab' || !dialog.value) return;
    const controls = Array.from(dialog.value.querySelectorAll('button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])'))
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

onMounted(async () => {
    previousFocus = document.activeElement;
    previousBodyOverflow = document.body.style.overflow;
    previousRootOverflow = document.documentElement.style.overflow;
    previousBodyPadding = document.body.style.paddingRight;
    const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
    if (scrollbarWidth > 0) {
        const padding = Number.parseFloat(getComputedStyle(document.body).paddingRight) || 0;
        document.body.style.paddingRight = `${padding + scrollbarWidth}px`;
    }
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overflow = 'hidden';
    document.addEventListener('keydown', onKeydown, true);
    await nextTick();
    closeButton.value?.focus({ preventScroll: true });
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown, true);
    document.body.style.overflow = previousBodyOverflow ?? '';
    document.documentElement.style.overflow = previousRootOverflow ?? '';
    document.body.style.paddingRight = previousBodyPadding ?? '';
    if (previousFocus instanceof HTMLElement && previousFocus.isConnected) {
        previousFocus.focus({ preventScroll: true });
    }
});
</script>

<template>
    <Teleport to="body">
        <div class="catalog-filter-overlay">
            <button type="button" class="catalog-filter-backdrop" aria-label="Закрыть фильтры" tabindex="-1" @click="emit('close')"></button>
            <form
                ref="dialog"
                class="catalog-filter-sheet"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="`${id}-title`"
                tabindex="-1"
                @submit.prevent="apply"
            >
                <header class="catalog-filter-header">
                    <span class="catalog-filter-handle" aria-hidden="true"></span>
                    <h2 :id="`${id}-title`">Фильтры</h2>
                    <button ref="closeButton" type="button" class="catalog-filter-close" aria-label="Закрыть фильтры" @click="emit('close')">
                        <img :src="closeIcon" width="20" height="20" alt="" />
                    </button>
                </header>

                <div class="catalog-filter-scroll">
                    <fieldset class="catalog-filter-categories">
                        <legend>Категория</legend>
                        <div class="catalog-filter-category-options">
                            <label class="catalog-filter-category">
                                <span>Все категории</span>
                                <input ref="categoryInput" v-model="draft.category_id" type="radio" :name="`${id}-category`" value="" @change="errors.category_id = ''" />
                                <img :src="draft.category_id === '' ? selectedRadioIcon : emptyRadioIcon" width="22" height="22" alt="" />
                            </label>
                            <p v-if="categoriesLoading" class="catalog-filter-category-state" role="status">Загружаем категории…</p>
                            <p v-else-if="categoriesError" class="catalog-filter-error" role="alert">{{ categoriesError }}</p>
                            <template v-else>
                                <label v-for="category in categories" :key="category.id" class="catalog-filter-category">
                                    <span>{{ category.name }}</span>
                                    <input v-model="draft.category_id" type="radio" :name="`${id}-category`" :value="String(category.id)" @change="errors.category_id = ''" />
                                    <img :src="draft.category_id === String(category.id) ? selectedRadioIcon : emptyRadioIcon" width="22" height="22" alt="" />
                                </label>
                            </template>
                        </div>
                        <p v-if="errors.category_id" class="catalog-filter-error" role="alert">{{ errors.category_id }}</p>
                    </fieldset>

                    <fieldset class="catalog-filter-prices">
                        <legend>Цена, ₽</legend>
                        <div class="catalog-filter-price-range">
                            <div class="catalog-filter-price-field">
                                <label :for="`${id}-min-price`">Минимальная цена</label>
                                <input
                                    :id="`${id}-min-price`"
                                    ref="minPriceInput"
                                    v-model="draft.min_price"
                                    type="text"
                                    inputmode="numeric"
                                    placeholder="От, ₽"
                                    autocomplete="off"
                                    :aria-invalid="Boolean(errors.min_price)"
                                    :aria-describedby="errors.min_price ? `${id}-min-error` : `${id}-price-hint`"
                                    @input="clearPriceErrors"
                                />
                                <p v-if="errors.min_price" :id="`${id}-min-error`" class="catalog-filter-error" role="alert">{{ errors.min_price }}</p>
                            </div>
                            <div class="catalog-filter-price-field">
                                <label :for="`${id}-max-price`">Максимальная цена</label>
                                <input
                                    :id="`${id}-max-price`"
                                    ref="maxPriceInput"
                                    v-model="draft.max_price"
                                    type="text"
                                    inputmode="numeric"
                                    placeholder="До, ₽"
                                    autocomplete="off"
                                    :aria-invalid="Boolean(errors.max_price)"
                                    :aria-describedby="errors.max_price ? `${id}-max-error` : `${id}-price-hint`"
                                    @input="clearPriceErrors"
                                />
                                <p v-if="errors.max_price" :id="`${id}-max-error`" class="catalog-filter-error" role="alert">{{ errors.max_price }}</p>
                            </div>
                        </div>
                        <p :id="`${id}-price-hint`" class="catalog-filter-price-hint">Укажи нижнюю и верхнюю границу.<br />Пустое поле — без ограничения.</p>
                    </fieldset>
                </div>

                <footer class="catalog-filter-actions">
                    <button type="button" class="catalog-filter-reset" @click="reset">Сбросить</button>
                    <button type="submit" class="catalog-filter-apply">Показать услуги</button>
                </footer>
            </form>
        </div>
    </Teleport>
</template>

<style scoped>
.catalog-filter-overlay { position: fixed; z-index: 100; inset: 0; display: flex; align-items: flex-end; justify-content: center; }
.catalog-filter-backdrop { position: absolute; inset: 0; width: 100%; padding: 0; border: 0; background: rgba(16, 36, 65, 0.24); }
.catalog-filter-sheet { position: relative; display: flex; flex-direction: column; width: 100%; max-width: var(--app-width, 480px); height: 630px; max-height: calc(100vh - max(16px, var(--content-top, 0px))); max-height: calc(100dvh - max(16px, var(--content-top, 0px))); margin: 0; border-radius: 24px 24px 0 0; background: #ffffff; color: var(--color-ink, #1a3662); overflow: hidden; outline: none; }
.catalog-filter-header { position: relative; flex: 0 0 80px; padding: 35px max(24px, var(--content-right, 0px)) 0 max(24px, var(--content-left, 0px)); }
.catalog-filter-handle { position: absolute; top: 10px; left: 50%; width: 34px; height: 4px; transform: translateX(-50%); border-radius: 4px; background: #b3c6e7; }
.catalog-filter-header h2 { margin: 0; padding-right: 44px; font-size: 22px; line-height: 28px; font-weight: 800; }
.catalog-filter-close { position: absolute; top: 25px; right: max(20px, var(--content-right, 0px)); display: grid; width: 44px; height: 44px; place-items: center; padding: 0; border: 0; border-radius: 11px; background: transparent; }
.catalog-filter-scroll { flex: 1; min-height: 0; padding: 0 max(24px, var(--content-right, 0px)) 26px max(24px, var(--content-left, 0px)); overflow-y: auto; overscroll-behavior: contain; }
.catalog-filter-categories, .catalog-filter-prices { min-width: 0; margin: 0; padding: 0; border: 0; }
.catalog-filter-categories legend, .catalog-filter-prices legend { width: 100%; padding: 0; font-size: 16px; line-height: 22px; font-weight: 700; }
.catalog-filter-categories legend { margin-bottom: 5px; }
.catalog-filter-category-options { display: flex; flex-direction: column; gap: 5px; }
.catalog-filter-category { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 14px; min-height: 44px; padding-block: 10px; cursor: pointer; }
.catalog-filter-category > span { min-width: 0; font-size: 14px; line-height: 20px; font-weight: 600; overflow-wrap: anywhere; }
.catalog-filter-category input { position: absolute; right: 0; width: 22px; height: 22px; margin: 0; opacity: 0; }
.catalog-filter-category img { flex: 0 0 auto; }
.catalog-filter-category input:focus-visible + img { outline: 3px solid #b3c6e7; outline-offset: 3px; border-radius: 50%; }
.catalog-filter-category-state { padding-block: 12px; color: #536984; font-size: 12px; line-height: 19px; font-weight: 500; }
.catalog-filter-prices { margin-top: 27px; }
.catalog-filter-prices legend { margin-bottom: 12px; }
.catalog-filter-price-range { display: flex; align-items: flex-start; gap: 12px; }
.catalog-filter-price-field { display: flex; flex: 1; min-width: 0; flex-direction: column; gap: 6px; }
.catalog-filter-price-field > label { color: #536984; font-size: 11px; line-height: 17px; font-weight: 400; }
.catalog-filter-price-field input { width: 100%; min-width: 0; height: 48px; padding: 0 13px; border: 1px solid #d9e3f1; border-radius: 11px; background: #f5f8fd; color: var(--color-ink, #1a3662); font: inherit; font-size: 16px; line-height: 22px; font-weight: 400; }
.catalog-filter-price-field input::placeholder { opacity: 1; color: #536984; }
.catalog-filter-price-field input:focus-visible { outline: 2px solid #b3c6e7; outline-offset: 2px; }
.catalog-filter-price-field input[aria-invalid="true"] { border-color: #b54c5c; }
.catalog-filter-price-hint { margin-top: 12px; color: #536984; font-size: 12px; line-height: 19px; font-weight: 400; }
.catalog-filter-error { margin: 0; color: #8d3540; font-size: 11px; line-height: 17px; font-weight: 500; overflow-wrap: anywhere; }
.catalog-filter-category-options > .catalog-filter-error { padding-block: 12px; }
.catalog-filter-actions { display: flex; flex: 0 0 auto; align-items: flex-start; gap: 12px; min-height: calc(74px + max(34px, var(--content-bottom, 0px))); padding: 14px max(24px, var(--content-right, 0px)) max(34px, var(--content-bottom, 0px)) max(24px, var(--content-left, 0px)); border-top: 1px solid #d9e3f1; background: #ffffff; }
.catalog-filter-actions button { min-width: 0; padding: 12px 8px; border-radius: 11px; color: var(--color-ink, #1a3662); font-size: 13px; line-height: 18px; font-weight: 700; }
.catalog-filter-reset { flex: 0 0 112px; min-height: 46px; border: 1px solid #d9e3f1; background: #ffffff; }
.catalog-filter-apply { flex: 1; min-height: 44px; border: 0; background: var(--color-yellow, #ffc000); }
@media (max-width: 359px) {
    .catalog-filter-header { padding-inline: max(18px, var(--content-left, 0px)) max(18px, var(--content-right, 0px)); }
    .catalog-filter-close { right: max(14px, var(--content-right, 0px)); }
    .catalog-filter-scroll, .catalog-filter-actions { padding-left: max(18px, var(--content-left, 0px)); padding-right: max(18px, var(--content-right, 0px)); }
    .catalog-filter-reset { flex-basis: 92px; }
    .catalog-filter-actions button { font-size: 12px; }
}
</style>
