import '../css/app.css';
import '../css/management.css';
import '../css/chat.css';

import { createApp } from 'vue';
import App from './App.vue';
import { isBrowserPreviewMode } from './lib/browserPreview.js';

const initData = window.Telegram?.WebApp?.initData;
const browserPreview = isBrowserPreviewMode();

if (browserPreview) {
    const url = new URL(window.location.href);
    if (url.searchParams.has('preview')) {
        url.searchParams.delete('preview');
        window.history.replaceState(window.history.state, '', `${url.pathname}${url.search}${url.hash}`);
    }
}

if ((typeof initData === 'string' && initData.length > 0) || browserPreview) {
    createApp(App).mount('#app');
} else {
    window.location.replace('https://t.me/SkillGiveRU_bot');
}
