<script setup>
import homeIcon from '../../images/icons/home.svg';
import homeActiveIcon from '../../images/icons/home-active.svg';
import catalogIcon from '../../images/icons/catalog.svg';
import chatsIcon from '../../images/icons/chats.svg';
import profileIcon from '../../images/icons/profile.svg';
import profileActiveIcon from '../../images/icons/management/profile-active.svg';

defineProps({ activeTab: { type: String, default: null } });

const items = [
    { id: 'home', label: 'Главная', href: '#/', icon: homeIcon, activeIcon: homeActiveIcon },
    { id: 'catalog', label: 'Каталог', href: '#/catalog', icon: catalogIcon },
    { id: 'chats', label: 'Чаты', href: '#/chats', icon: chatsIcon },
    { id: 'profile', label: 'Профиль', href: '#/profile', icon: profileIcon, activeIcon: profileActiveIcon },
];
</script>

<template>
    <nav class="bottom-navigation" aria-label="Меню приложения">
        <a
            v-for="item in items"
            :key="item.id"
            class="navigation-item"
            :class="{ 'navigation-item--active': activeTab === item.id }"
            :href="item.href"
            :aria-current="activeTab === item.id ? 'page' : undefined"
        >
            <span class="navigation-icon">
                <img :src="activeTab === item.id && item.activeIcon ? item.activeIcon : item.icon" width="19" height="19" alt="" />
            </span>
            <span>{{ item.label }}</span>
        </a>
    </nav>
</template>
