<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
defineProps<{
    title: string;
    description?: string;
    errors?: Record<string, string>;
}>();
const page = usePage();
const flash = computed(
    () => page.props.flash as { success?: string; error?: string } | undefined,
);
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
    <main class="sip-tuntas-page" :aria-busy="loading">
        <div class="sip-tuntas-heading">
            <div>
                <p class="sip-tuntas-eyebrow">
                    SIP-TUNTAS · Pengawasan dan tindak lanjut
                </p>
                <h1>{{ title }}</h1>
                <p v-if="description" class="sip-tuntas-muted">
                    {{ description }}
                </p>
            </div>
            <div class="sip-tuntas-actions"><slot name="actions" /></div>
        </div>
        <p v-if="loading" class="sip-tuntas-notice" role="status">
            Memuat dan menyimpan data…
        </p>
        <p
            v-if="flash?.success"
            class="sip-tuntas-notice success"
            role="status"
        >
            {{ flash.success }}
        </p>
        <p v-if="flash?.error" class="sip-tuntas-notice danger" role="alert">
            {{ flash.error }}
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
