<script setup>
import backIcon from '../../images/icons/management/back.svg';

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    backHref: { type: String, default: '' },
    backLabel: { type: String, default: 'Назад' },
});
</script>

<template>
    <header class="management-header" :class="{ 'management-header--root': !backHref }">
        <div v-if="backHref" class="management-back-row">
            <a class="management-back" :href="backHref">
                <img :src="backIcon" width="18" height="18" alt="" />
                {{ backLabel }}
            </a>
        </div>
        <h1 tabindex="-1">{{ title }}</h1>
        <p v-if="description">{{ description }}</p>
    </header>
</template>
