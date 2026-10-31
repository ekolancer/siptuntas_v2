<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
defineProps<{
    links?: { url: string | null; label: string; active: boolean }[];
}>();
function label(value: string) {
    return value
        .replace(/&laquo;|&raquo;/g, '')
        .replace(/Previous/i, 'Sebelumnya')
        .replace(/Next/i, 'Berikutnya')
        .trim();
}
</script>
<template>
    <nav
        v-if="links && links.length > 3"
        class="sip-tuntas-pagination"
        aria-label="Navigasi halaman"
    >
        <template v-for="(link, index) in links" :key="index"
            ><Link
                v-if="link.url"
                :href="link.url"
                :aria-current="link.active ? 'page' : undefined"
                :class="['sip-tuntas-button', { secondary: !link.active }]"
                preserve-scroll
                >{{ label(link.label) }}</Link
            ><span v-else class="sip-tuntas-muted">{{
                label(link.label)
            }}</span></template
        >
    </nav>
</template>
