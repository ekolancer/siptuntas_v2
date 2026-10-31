<script setup lang="ts">
defineProps<{ title: string }>();
</script>

<template>
    <section class="sip-tuntas-section">
        <h2>{{ title }}</h2>
        <slot />
    </section>
</template>
