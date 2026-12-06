<script setup>
defineProps({ tone: { type: String, default: 'category' } });
</script>

<template>
    <span class="management-badge" :class="`management-badge--${tone}`"><slot /></span>
</template>
