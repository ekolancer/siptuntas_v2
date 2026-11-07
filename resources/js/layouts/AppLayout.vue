<script setup lang="ts">
import PasswordConfirmation from '@/components/sip-tuntas/PasswordConfirmation.vue';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <PasswordConfirmation>
        <AppLayout :breadcrumbs="breadcrumbs">
            <slot />
        </AppLayout>
    </PasswordConfirmation>
</template>
