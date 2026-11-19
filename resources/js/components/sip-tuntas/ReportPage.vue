<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';
import '@/../css/report-workspace.css';

defineProps<{
    title: string;
    description?: string;
    reference?: string;
    backHref?: string;
    backLabel?: string;
    errors?: Record<string, string>;
    hideContext?: boolean;
    headerSurface?: boolean;
    footerActions?: boolean;
    hideReference?: boolean;
}>();

const loading = ref(false);
const offStart = router.on('start', () => (loading.value = true));
const offFinish = router.on('finish', () => (loading.value = false));
onUnmounted(() => {
    offStart();
    offFinish();
});
</script>

<template>
    <Head :title="title" />
    <main class="report-workspace" :aria-busy="loading">
        <header class="report-masthead">
            <div v-if="!hideContext" class="report-context">
                <Link v-if="backHref" :href="backHref" class="report-back">
                    <span aria-hidden="true">←</span> {{ backLabel }}
                </Link>
                <span v-else>Pengawasan dan tindak lanjut</span>
                <span v-if="!hideReference" class="report-reference">{{
                    reference || 'APIP / BPK / BPKP'
                }}</span>
            </div>
            <div
                class="report-title-row"
                :class="{
                    'page-heading-card': headerSurface,
                    'report-title-row--footer-actions': footerActions,
                }"
                :style="hideContext && !headerSurface ? { paddingTop: 0 } : undefined"
            >
                <div class="report-title-block">
                    <h1>{{ title }}</h1>
                    <p v-if="description" class="report-description">
                        {{ description }}
                    </p>
                </div>
                <div class="sip-tuntas-actions report-page-actions">
                    <slot name="actions" />
                </div>
            </div>
        </header>
        <p v-if="loading" class="sip-tuntas-notice" role="status">
            Memuat dan menyimpan data…
        </p>
        <div
            v-if="errors && Object.keys(errors).length"
            class="sip-tuntas-notice danger"
            role="alert"
            tabindex="-1"
        >
            <strong>Periksa kembali isian Anda.</strong>
            <ul>
                <li v-for="(error, key) in errors" :key="key">{{ error }}</li>
            </ul>
        </div>
        <slot />
    </main>
</template>
