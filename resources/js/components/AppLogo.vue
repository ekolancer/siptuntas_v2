<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
const page = usePage();
</script>
<template>
    <div
        class="flex aspect-square size-9 items-center justify-center rounded-sm border border-sidebar-border bg-sidebar-accent text-lg font-bold text-sidebar-accent-foreground"
        aria-hidden="true"
    >
        S
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="truncate leading-tight font-bold">{{
            page.props.name ?? 'SIP-TUNTAS'
        }}</span
        ><span class="mt-0.5 truncate text-xs opacity-75"
            >{{ page.props.siteDescription }}</span
        >
    </div>
</template>
