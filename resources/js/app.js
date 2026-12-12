import '../css/app.css';
import '../css/management.css';
import '../css/chat.css';

import { createApp } from 'vue';
import App from './App.vue';
import { isBrowserPreviewMode } from './lib/browserPreview.js';

const initData = window.Telegram?.WebApp?.initData;

if ((typeof initData === 'string' && initData.length > 0) || isBrowserPreviewMode()) {
    createApp(App).mount('#app');
} else {
    window.location.replace('https://t.me/SkillGiveRU_bot');
}
