import '../css/app.css';
import '../css/management.css';

import { createApp } from 'vue';
import App from './App.vue';
import { configureEcho } from '@laravel/echo-vue';

configureEcho({
    broadcaster: 'reverb',
});

const initData = window.Telegram?.WebApp?.initData;

if (typeof initData === 'string' && initData.length > 0) {
    createApp(App).mount('#app');
} else {
    window.location.replace('https://t.me/SkillGiveRU_bot');
}
