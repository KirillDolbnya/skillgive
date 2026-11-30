<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import BottomNavigation from './components/BottomNavigation.vue';
import HomeView from './views/HomeView.vue';
import PlaceholderView from './views/PlaceholderView.vue';
import { setupTelegram } from './lib/telegram.js';
import { useTelegramAuth } from './composables/useTelegramAuth.js';

const pages = {
    '/': { title: 'Главная', tab: 'home' },
    '/offer': { title: 'Предложить услугу', icon: 'offer', description: 'Здесь можно будет добавить описание услуги и указать цену.' },
    '/catalog': { title: 'Каталог услуг', tab: 'catalog', icon: 'catalog', description: 'Здесь появятся предложения других студентов.' },
    '/chats': { title: 'Чаты', tab: 'chats', icon: 'chats', description: 'Здесь можно будет обсудить услуги и договориться о деталях.' },
    '/profile': { title: 'Профиль', tab: 'profile', icon: 'profile', description: 'Здесь будут твой профиль и твои услуги.' },
};

const currentPath = ref(window.location.hash.slice(1) || '/');
const page = computed(() => pages[currentPath.value] || pages['/']);
const isHome = computed(() => page.value === pages['/']);
const main = ref(null);
const telegram = setupTelegram();
const { status, user, error, retry } = useTelegramAuth({ initData: telegram.initData });

function readLocation() {
    currentPath.value = window.location.hash.slice(1) || '/';
}

function goHome() {
    window.location.hash = '/';
}

window.addEventListener('hashchange', readLocation);

watch([page, status], async () => {
    const authenticated = status.value === 'authenticated';
    document.title = authenticated
        ? (isHome.value ? 'Скиллгив — биржа студенческих навыков' : `${page.value.title} — Скиллгив`)
        : 'Вход — Скиллгив';
    telegram.setBackButton(authenticated && !isHome.value ? goHome : null);
    await nextTick();
    window.scrollTo({ top: 0, behavior: 'instant' });
    main.value?.querySelector('h1')?.focus({ preventScroll: true });
}, { immediate: true });

onBeforeUnmount(() => {
    window.removeEventListener('hashchange', readLocation);
    telegram.cleanup();
});
</script>

<template>
    <div class="app-shell">
        <main id="main-content" ref="main" class="main-content">
            <section v-if="status === 'loading'" class="auth-screen" role="status">
                <span class="loading-indicator" aria-hidden="true"></span>
                <h1 tabindex="-1">Входим в Скиллгив…</h1>
            </section>
            <section v-else-if="status === 'error'" class="auth-screen">
                <h1 tabindex="-1">Не удалось войти</h1>
                <p role="alert">{{ error }}</p>
                <button class="primary-link" type="button" @click="retry">Попробовать снова</button>
            </section>
            <template v-else-if="status === 'authenticated'">
                <HomeView v-if="isHome" />
                <PlaceholderView
                    v-else
                    :page="page"
                    :user="page.tab === 'profile' ? user : null"
                />
            </template>
        </main>

        <BottomNavigation v-if="status === 'authenticated'" :active-tab="page.tab" />
    </div>
</template>
