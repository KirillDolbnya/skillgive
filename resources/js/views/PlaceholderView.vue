<script setup>
import plusIcon from '../../images/icons/plus.svg';
import catalogIcon from '../../images/icons/catalog.svg';
import chatsIcon from '../../images/icons/chats.svg';
import profileIcon from '../../images/icons/profile.svg';

defineProps({
    page: { type: Object, required: true },
    user: { type: Object, default: null },
});

const icons = { offer: plusIcon, catalog: catalogIcon, chats: chatsIcon, profile: profileIcon };
</script>

<template>
    <section class="placeholder-page">
        <a class="back-link" href="#/">На главную</a>
        <div class="placeholder-content">
            <span class="placeholder-icon" :class="{ 'placeholder-icon--offer': page.icon === 'offer' }">
                <img :src="icons[page.icon]" :width="page.icon === 'offer' ? 23 : 19" :height="page.icon === 'offer' ? 23 : 19" alt="" />
            </span>
            <p class="coming-soon">Скоро в Скиллгиве</p>
            <h1 tabindex="-1">{{ page.title }}</h1>
            <p class="placeholder-description">{{ page.description }}</p>
            <p v-if="user" class="profile-status">{{ user.name ? `Ты вошёл как ${user.name}.` : 'Ты вошёл через Telegram.' }}</p>
            <a class="primary-link" href="#/">Вернуться на главную</a>
        </div>
    </section>
</template>
