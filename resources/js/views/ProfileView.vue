<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import ManagementHeader from '../components/ManagementHeader.vue';
import { getUserProfile } from '../services/users.js';
import servicesIcon from '../../images/icons/management/my-services.svg';
import submissionsIcon from '../../images/icons/management/submissions.svg';
import chevronIcon from '../../images/icons/management/chevron-right.svg';
import addIcon from '../../images/icons/management/add-service.svg';

const props = defineProps({ user: { type: Object, required: true } });
const name = computed(() => props.user?.name?.trim() || 'Пользователь');
const initial = computed(() => Array.from(name.value)[0].toLocaleUpperCase('ru-RU'));
const description = ref(props.user?.description || '');
let profileController = null;
let disposed = false;

async function loadDescription() {
    profileController?.abort();
    profileController = new AbortController();
    description.value = props.user?.description || '';
    if (!props.user?.id) return;

    try {
        const profile = await getUserProfile(props.user.id, { signal: profileController.signal });
        if (!disposed) description.value = profile.description || '';
    } catch (error) {
        if (error?.name !== 'AbortError' && !disposed) description.value = props.user?.description || '';
    }
}

watch(() => props.user?.id, loadDescription, { immediate: true });
watch(() => props.user?.description, (value) => { description.value = typeof value === 'string' ? value : ''; });
onBeforeUnmount(() => {
    disposed = true;
    profileController?.abort();
});
</script>

<template>
    <section class="profile-page">
        <ManagementHeader title="Профиль" />

        <a class="profile-identity" href="#/profile/edit" aria-label="Редактировать имя и описание профиля">
            <span class="profile-avatar" aria-hidden="true">{{ initial }}</span>
            <div class="profile-identity-copy">
                <p class="profile-name">{{ name }}</p>
                <p class="profile-caption">Имя в приложении</p>
            </div>
            <img class="profile-identity-arrow" :src="chevronIcon" alt="" />
        </a>
        <section v-if="description" class="profile-about" aria-labelledby="profile-about-title">
            <h2 id="profile-about-title">О себе</h2>
            <p>{{ description }}</p>
        </section>

        <h2 class="profile-section-title">Управление услугами</h2>
        <div class="profile-links">
            <a class="profile-link" href="#/my-services">
                <span class="profile-link-icon"><img :src="servicesIcon" alt="" /></span>
                <span class="profile-link-copy">
                    <span class="profile-link-title">Мои услуги</span>
                    <span class="profile-caption">Опубликованные услуги</span>
                </span>
                <img :src="chevronIcon" alt="" />
            </a>
            <a class="profile-link" href="#/submissions">
                <span class="profile-link-icon"><img :src="submissionsIcon" alt="" /></span>
                <span class="profile-link-copy">
                    <span class="profile-link-title">Заявки</span>
                    <span class="profile-caption">Публикация и изменения</span>
                </span>
                <img :src="chevronIcon" alt="" />
            </a>
        </div>

        <a class="management-button management-button--primary profile-create" href="#/offer?from=profile">
            <img :src="addIcon" alt="" />
            Предложить услугу
        </a>
    </section>
</template>

<style scoped>
.profile-identity {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-top: 24px;
    padding: 17px;
    border: 1px solid #d8e4f4;
    border-radius: 17px;
    background: #f3f6fc;
    color: inherit;
    text-decoration: none;
}
.profile-identity-arrow { flex: 0 0 auto; }
.profile-avatar {
    display: grid;
    flex: 0 0 54px;
    width: 54px;
    height: 54px;
    place-items: center;
    border-radius: 50%;
    background: #b3c6e7;
    font-size: 21px;
    font-weight: 800;
    line-height: 26px;
}
.profile-identity-copy, .profile-link-copy { min-width: 0; }
.profile-about { margin-top: 14px; padding: 12px 14px; border: 1px solid #d9e3f1; border-radius: 14px; background: #f7f9fd; }
.profile-about h2 { color: var(--color-ink); font-size: 12px; line-height: 17px; font-weight: 750; }
.profile-about p { margin-top: 5px; color: #506582; font-size: 12px; line-height: 19px; font-weight: 500; white-space: pre-wrap; overflow-wrap: anywhere; }
.profile-name { overflow-wrap: anywhere; font-size: 17px; line-height: 22px; font-weight: 800; }
.profile-caption { color: #506582; font-size: 11.5px; line-height: 16px; font-weight: 500; }
.profile-identity .profile-caption { margin-top: 2px; }
.profile-section-title { margin: 26px 0 12px; font-size: 18px; line-height: 24px; font-weight: 800; letter-spacing: -0.4px; }
.profile-links { display: flex; flex-direction: column; gap: 10px; }
.profile-link {
    display: flex;
    align-items: center;
    gap: 11px;
    min-height: 69px;
    padding: 11px;
    border: 1px solid #d5e1f2;
    border-radius: 15px;
    background: #ffffff;
}
.profile-link-icon { display: grid; flex: 0 0 40px; width: 40px; height: 40px; place-items: center; border-radius: 11px; background: #e7effb; }
.profile-link-copy { display: flex; flex: 1; flex-direction: column; gap: 2px; }
.profile-link-title { font-size: 14px; line-height: 18px; font-weight: 800; }
.profile-link > img { flex-shrink: 0; }
.profile-create { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 18px; }
@media (hover: hover) { .profile-link:hover { background: #f3f6fc; } }
</style>
