<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import BottomNavigation from './components/BottomNavigation.vue';
import HomeView from './views/HomeView.vue';
import PlaceholderView from './views/PlaceholderView.vue';
import ChatsView from './views/ChatsView.vue';
import ChatDetailView from './views/ChatDetailView.vue';
import ProfileView from './views/ProfileView.vue';
import MyServicesView from './views/MyServicesView.vue';
import SubmissionsView from './views/SubmissionsView.vue';
import ServiceFormView from './views/ServiceFormView.vue';
import ManagementDetailView from './views/ManagementDetailView.vue';
import CatalogView from './views/CatalogView.vue';
import CatalogDetailView from './views/CatalogDetailView.vue';
import UserProfileView from './views/UserProfileView.vue';
import ProfileEditView from './views/ProfileEditView.vue';
import { setupTelegram } from './lib/telegram.js';
import { useTelegramAuth } from './composables/useTelegramAuth.js';
import { readAppRoute } from './lib/launchRoute.js';
import { isBrowserPreviewMode } from './lib/browserPreview.js';
import { configureAppEcho } from './services/echo.js';

const home = { title: 'Главная', tab: 'home', component: HomeView };
const pages = new Map([
    ['/', home],
    ['/profile', { title: 'Профиль', tab: 'profile', component: ProfileView, management: true, back: '/' }],
    ['/my-services', { title: 'Мои услуги', tab: 'profile', component: MyServicesView, management: true, back: '/profile' }],
    ['/submissions', { title: 'Заявки', tab: 'profile', component: SubmissionsView, management: true, back: '/profile' }],
    ['/catalog', { title: 'Каталог услуг', tab: 'catalog', component: CatalogView, management: true }],
    ['/chats', { title: 'Чаты', tab: 'chats', component: ChatsView, management: true, back: '/' }],
]);
const offerBackPaths = new Map([
    ['services', '/my-services'],
    ['profile', '/profile'],
    ['submissions', '/submissions'],
]);

const locationHash = ref(readAppRoute(window.location));
const page = computed(() => {
    const [path, query] = locationHash.value.split('?');
    if (path === '/offer') {
        const from = new URLSearchParams(query).get('from');
        const back = offerBackPaths.get(from) || '/';
        return { title: 'Новая услуга', component: ServiceFormView, management: true, back, form: { backHref: `#${back}` } };
    }

    if (path === '/profile/edit') {
        return { title: 'Редактировать профиль', component: ProfileEditView, management: true, back: '/profile', profileEdit: true };
    }

    const chatMatch = /^\/chats\/([1-9]\d*)$/.exec(path);
    if (chatMatch && Number.isSafeInteger(Number(chatMatch[1]))) {
        return {
            title: 'Чат',
            component: ChatDetailView,
            management: true,
            chatDetail: true,
            chatId: chatMatch[1],
            back: '/chats',
        };
    }

    const userMatch = /^\/users\/([1-9]\d*)$/.exec(path);
    if (userMatch && Number.isSafeInteger(Number(userMatch[1]))) {
        return {
            title: 'Профиль исполнителя',
            tab: 'catalog',
            component: UserProfileView,
            management: true,
            back: '/catalog',
            publicUserId: userMatch[1],
        };
    }

    const catalogMatch = /^\/catalog\/([1-9]\d*)$/.exec(path);
    if (catalogMatch && Number.isSafeInteger(Number(catalogMatch[1]))) {
        return { title: 'Услуга', tab: 'catalog', component: CatalogDetailView, management: true, back: '/catalog', catalogDetailId: catalogMatch[1] };
    }

    const match = /^\/(my-services|submissions)\/([1-9]\d*)(?:\/(edit|price))?$/.exec(path);
    if (!match) return pages.get(path) || home;

    const [, section, id, action] = match;
    const isService = section === 'my-services';
    if (action === 'price' && !isService) return pages.get('/submissions');

    if (action) {
        const form = isService ? { serviceId: id, priceOnly: action === 'price' } : { submissionId: id };
        const title = action === 'price' ? 'Изменить цену' : isService ? 'Редактировать услугу' : 'Редактировать заявку';
        return { title, component: ServiceFormView, management: true, back: `/${section}/${id}`, form };
    }

    return {
        title: isService ? 'Моя услуга' : 'Заявка',
        component: ManagementDetailView,
        management: true,
        back: `/${section}`,
        detail: { id, kind: isService ? 'service' : 'submission' },
    };
});

const main = ref(null);
const telegram = setupTelegram();
const previewMode = isBrowserPreviewMode();
const auth = useTelegramAuth({ initData: telegram.initData, previewMode });
const status = auth.status;
const user = auth.user;
const showNavigation = computed(() => status.value === 'authenticated' && Boolean(page.value.tab));
const hideNavigation = computed(() => status.value === 'authenticated' && page.value.chatDetail === true);
const viewProps = computed(() => {
    const active = page.value;
    if (active.form) return active.form;
    if (active.detail) return active.detail;
    if (active.profileEdit) return { user: user.value };
    if (active.chatId) return { id: active.chatId, user: user.value };
    if (active.publicUserId) return { id: active.publicUserId, viewer: user.value };
    if (active.catalogDetailId) return { id: active.catalogDetailId, user: user.value };
    if (active.component === ProfileView) return { user: user.value };
    if (active.component === CatalogView) return { user: user.value };
    if (active.component === PlaceholderView) return { page: active };
    if (active.component === ChatsView) return { user: user.value };
    return {};
});

function readLocation() {
    locationHash.value = readAppRoute(window.location);
}

function navigateBack() {
    window.location.hash = page.value.back || '/';
}

function onSaved(id) {
    const destination = id ? `#/submissions/${id}` : '#/submissions';
    window.location.replace(destination);
}

function onProfileSaved(profile) {
    auth.updateUser(profile);
    window.location.hash = '#/profile';
}

window.addEventListener('hashchange', readLocation);

watch([page, status], async () => {
    const authenticated = status.value === 'authenticated';
    document.title = authenticated
        ? (page.value === home ? 'Скиллгив — биржа студенческих навыков' : `${page.value.title} — Скиллгив`)
        : 'Вход — Скиллгив';
    telegram.setBackButton(authenticated && page.value.back ? navigateBack : null);
    await nextTick();
    window.scrollTo({ top: 0, behavior: 'instant' });
    main.value?.querySelector('h1')?.focus({ preventScroll: true });
}, { immediate: true });

watch(status, (current) => {
    if (current === 'authenticated' && !previewMode) configureAppEcho();
}, { immediate: true, flush: 'sync' });

onBeforeUnmount(() => {
    window.removeEventListener('hashchange', readLocation);
    telegram.cleanup();
});
</script>

<template>
    <div class="app-shell">
        <main id="main-content" ref="main" :class="status === 'authenticated' && page.management
            ? ['management-main', { 'management-main--with-nav': showNavigation, 'management-main--chat': page.chatDetail }]
            : 'main-content'">
            <section v-if="status === 'loading'" class="auth-screen" role="status">
                <span class="loading-indicator" aria-hidden="true"></span>
                <h1 tabindex="-1">Входим в Скиллгив…</h1>
            </section>
            <section v-else-if="status === 'error'" class="auth-screen">
                <h1 tabindex="-1">Не удалось войти</h1>
                <p role="alert">{{ auth.error.value }}</p>
                <button class="primary-link" type="button" @click="auth.retry">Попробовать снова</button>
            </section>
            <template v-else-if="status === 'authenticated'">
                <ServiceFormView v-if="page.form" :key="locationHash" v-bind="viewProps" @saved="onSaved" />
                <ProfileEditView v-else-if="page.profileEdit" :key="locationHash" v-bind="viewProps" @saved="onProfileSaved" />
                <component :is="page.component" v-else :key="locationHash" v-bind="viewProps" />
            </template>
        </main>

        <BottomNavigation v-if="showNavigation && !hideNavigation" :active-tab="page.tab" />
    </div>
</template>
