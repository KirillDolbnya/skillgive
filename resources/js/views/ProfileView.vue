<script setup>
import { computed } from 'vue';
import ManagementHeader from '../components/ManagementHeader.vue';
import servicesIcon from '../../images/icons/management/my-services.svg';
import submissionsIcon from '../../images/icons/management/submissions.svg';
import chevronIcon from '../../images/icons/management/chevron-right.svg';
import addIcon from '../../images/icons/management/add-service.svg';

const props = defineProps({ user: { type: Object, required: true } });
const name = computed(() => props.user?.name?.trim() || 'Пользователь');
const initial = computed(() => Array.from(name.value)[0].toLocaleUpperCase('ru-RU'));
</script>

<template>
    <section class="profile-page">
        <ManagementHeader title="Профиль" />

        <div class="profile-identity">
            <span class="profile-avatar" aria-hidden="true">{{ initial }}</span>
            <div class="profile-identity-copy">
                <p class="profile-name">{{ name }}</p>
                <p class="profile-caption">Имя в приложении</p>
            </div>
        </div>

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
}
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
