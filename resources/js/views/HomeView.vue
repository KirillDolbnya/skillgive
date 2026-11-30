<script setup>
import logo from '../../images/skillgive-logo.jpeg';
import plusIcon from '../../images/icons/plus.svg';
import catalogIcon from '../../images/icons/find-service.svg';
</script>

<template>
    <header class="home-intro">
        <img
            class="brand-logo"
            :src="logo"
            width="1280"
            height="876"
            alt="Скиллгив. Только щелчок, и твой опыт виден всем"
            fetchpriority="high"
        />
        <h1 class="home-title" tabindex="-1">Биржа студенческих<br />навыков</h1>
        <p class="home-description">Найди помощь в учёбе и проектах или предложи то, что умеешь.</p>
    </header>

    <section class="getting-started" aria-labelledby="getting-started-title">
        <h2 id="getting-started-title">Как начать</h2>
        <div class="service-actions">
            <a class="service-action" href="#/offer">
                <span class="service-action-icon service-action-icon--offer">
                    <img :src="plusIcon" width="23" height="23" alt="" />
                </span>
                <span class="service-action-copy">
                    <span class="service-action-title">Предложить услугу</span>
                    <span class="service-action-description">Добавь описание и цену. После проверки услуга появится в каталоге.</span>
                </span>
            </a>
            <a class="service-action" href="#/catalog">
                <span class="service-action-icon service-action-icon--find">
                    <img :src="catalogIcon" width="23" height="23" alt="" />
                </span>
                <span class="service-action-copy">
                    <span class="service-action-title">Найти услугу</span>
                    <span class="service-action-description">Выбери предложение, откликнись и обсуди условия в чате.</span>
                </span>
            </a>
        </div>
    </section>

    <p class="payment-note">Размещение бесплатно. Об оплате договаривайся напрямую.</p>
</template>
