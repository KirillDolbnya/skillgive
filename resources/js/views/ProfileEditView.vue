<script setup>
import { onBeforeUnmount, reactive, ref, watch } from 'vue';
import ManagementHeader from '../components/ManagementHeader.vue';
import { getUserProfile, updateMyProfile } from '../services/users.js';

const props = defineProps({ user: { type: Object, default: null } });
const emit = defineEmits(['saved']);

const form = reactive({ name: '', description: '' });
const loading = ref(true);
const saving = ref(false);
const loadError = ref('');
const formError = ref('');
const fieldErrors = ref({});
let loadController = null;
let saveController = null;
let loadSequence = 0;
let disposed = false;

function errorFor(field) {
    return fieldErrors.value[field]?.[0] || '';
}

async function load() {
    const sequence = ++loadSequence;
    loadController?.abort();
    loadController = new AbortController();
    loading.value = true;
    loadError.value = '';
    form.name = props.user?.name || '';
    form.description = props.user?.description || '';

    if (!props.user?.id) {
        loadError.value = 'Не удалось определить пользователя. Открой профиль ещё раз.';
        loading.value = false;
        return;
    }

    try {
        const profile = await getUserProfile(props.user.id, { signal: loadController.signal });
        if (disposed || sequence !== loadSequence) return;
        form.name = profile.name || '';
        form.description = profile.description || '';
    } catch (error) {
        if (!disposed && sequence === loadSequence && error?.name !== 'AbortError') {
            loadError.value = error?.message || 'Не удалось загрузить профиль. Попробуй ещё раз.';
        }
    } finally {
        if (!disposed && sequence === loadSequence) loading.value = false;
    }
}

function validate() {
    const errors = {};
    const name = form.name.trim();
    const description = form.description.trim();

    if (name.length < 3 || name.length > 255) errors.name = ['Имя должно содержать от 3 до 255 символов.'];
    if (description && description.length < 3) errors.description = ['Описание должно содержать не меньше 3 символов.'];
    else if (description.length > 1000) errors.description = ['В описании должно быть не больше 1000 символов.'];

    fieldErrors.value = errors;
    return Object.keys(errors).length === 0;
}

async function save() {
    if (saving.value || loading.value || !validate()) return;
    saving.value = true;
    formError.value = '';
    saveController?.abort();
    saveController = new AbortController();

    try {
        const profile = await updateMyProfile({
            name: form.name.trim(),
            description: form.description.trim(),
        }, { signal: saveController.signal });
        if (!disposed) emit('saved', profile);
    } catch (error) {
        if (!disposed && error?.name !== 'AbortError') {
            fieldErrors.value = error?.fieldErrors || error?.errors || {};
            formError.value = error?.message || 'Не удалось сохранить профиль. Попробуй ещё раз.';
        }
    } finally {
        if (!disposed) saving.value = false;
    }
}

watch(() => props.user?.id, load, { immediate: true });
onBeforeUnmount(() => {
    disposed = true;
    loadController?.abort();
    saveController?.abort();
});
</script>

<template>
    <section class="profile-edit-page">
        <ManagementHeader title="Профиль" description="Расскажи немного о себе." back-href="#/profile" back-label="Назад" />

        <p v-if="loading" class="profile-edit-state" role="status">Загружаем профиль…</p>
        <div v-else-if="loadError" class="profile-edit-load-error">
            <p role="alert">{{ loadError }}</p>
            <button type="button" class="management-button" @click="load">Попробовать снова</button>
        </div>

        <form v-else class="profile-edit-form" @submit.prevent="save">
            <fieldset class="profile-edit-fields" :disabled="saving">
                <label class="profile-edit-field" for="profile-name">
                    <span>Имя</span>
                    <input
                        id="profile-name"
                        v-model="form.name"
                        name="name"
                        type="text"
                        maxlength="255"
                        autocomplete="name"
                        placeholder="Как тебя называть?"
                        :aria-invalid="!!errorFor('name')"
                        :aria-describedby="errorFor('name') ? 'profile-name-hint profile-name-error' : 'profile-name-hint'"
                    />
                    <span id="profile-name-hint" class="profile-edit-hint">Имя будет видно другим пользователям.</span>
                    <span v-if="errorFor('name')" id="profile-name-error" class="profile-edit-error">{{ errorFor('name') }}</span>
                </label>

                <label class="profile-edit-field" for="profile-description">
                    <span>Описание</span>
                    <textarea
                        id="profile-description"
                        v-model="form.description"
                        name="description"
                        maxlength="1000"
                        rows="5"
                        placeholder="Расскажи о себе и о том, чем можешь помочь."
                        :aria-invalid="!!errorFor('description')"
                        :aria-describedby="errorFor('description') ? 'profile-description-hint profile-description-error' : 'profile-description-hint'"
                    ></textarea>
                    <span id="profile-description-hint" class="profile-edit-hint">До 1000 символов. Можно оставить пустым.</span>
                    <span v-if="errorFor('description')" id="profile-description-error" class="profile-edit-error">{{ errorFor('description') }}</span>
                </label>
            </fieldset>

            <footer class="profile-edit-actions">
                <p v-if="formError" class="profile-edit-error" role="alert">{{ formError }}</p>
                <p class="profile-edit-note">Имя и описание будут отображаться в твоём профиле.</p>
                <button class="management-button management-button--primary" type="submit" :disabled="saving">
                    {{ saving ? 'Сохраняем…' : 'Сохранить профиль' }}
                </button>
            </footer>
        </form>
    </section>
</template>

<style scoped>
.profile-edit-page { display: flex; flex: 1; flex-direction: column; min-width: 0; }
.profile-edit-form { display: flex; flex: 1; flex-direction: column; min-width: 0; margin-top: 22px; }
.profile-edit-fields { display: flex; flex-direction: column; gap: 15px; min-width: 0; margin: 0; padding: 0 0 24px; border: 0; }
.profile-edit-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; color: var(--color-ink); font-size: 12px; line-height: 16px; font-weight: 750; }
.profile-edit-field input, .profile-edit-field textarea { display: block; width: 100%; min-height: 43px; padding: 9px 11px; border: 1px solid #dce4ef; border-radius: 10px; outline: none; background: #f7f9fd; color: var(--color-ink); font-family: inherit; font-size: 12px; line-height: 19px; font-weight: 500; }
.profile-edit-field textarea { min-height: 124px; resize: vertical; }
.profile-edit-field input::placeholder, .profile-edit-field textarea::placeholder { opacity: 1; color: #506582; }
.profile-edit-field input:focus, .profile-edit-field textarea:focus { border-color: #7d9bc7; box-shadow: 0 0 0 2px #e7effb; }
.profile-edit-field [aria-invalid="true"] { border-color: #b94b5d; }
.profile-edit-hint, .profile-edit-note { color: var(--color-muted); font-size: 11px; line-height: 17px; font-weight: 500; }
.profile-edit-error { color: #8d3540; font-size: 11px; line-height: 17px; font-weight: 500; }
.profile-edit-actions { display: grid; gap: 11px; margin: auto calc(-1 * var(--management-right)) 0 calc(-1 * var(--management-left)); padding: 14px var(--management-right) 5px var(--management-left); border-top: 1px solid var(--color-divider); background: #fff; }
.profile-edit-state, .profile-edit-load-error { display: grid; gap: 12px; margin-top: 22px; color: var(--color-muted); font-size: 13px; line-height: 20px; font-weight: 500; }
.profile-edit-load-error { color: #8d3540; }
</style>
