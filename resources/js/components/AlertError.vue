<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
defineProps<{ errors: string[]; title?: string }>();
</script>
<template><ValidationSummary :errors="errors" :title="title" /></template>
