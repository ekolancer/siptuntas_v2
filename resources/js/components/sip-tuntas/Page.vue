<script setup lang="ts">
import { onUnmounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Layers } from '@lucide/vue';
import '../../../css/premium-workspace.css';
import WorkspaceValidation from './WorkspaceValidation.vue';
defineOptions({ inheritAttrs: false });
defineProps<{
    title: string;
    description?: string;
    errors?: Record<string, string>;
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
    <main
        v-bind="$attrs"
        class="sip-tuntas-page premium-surface"
        :aria-busy="loading"
    >
        <div class="sip-tuntas-heading">
            <div>
                <p class="workspace-context">
                    <Layers aria-hidden="true" /> Ruang kerja SIP-TUNTAS
                </p>
                <h1>{{ title }}</h1>
                <p v-if="description" class="sip-tuntas-muted">
                    {{ description }}
                </p>
            </div>
            <div class="sip-tuntas-actions"><slot name="actions" /></div>
        </div>
        <div v-if="loading" class="workspace-loading" role="status">
            <span aria-hidden="true" />
            <p>Memproses permintaan Anda…</p>
        </div>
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
        <WorkspaceValidation><slot /></WorkspaceValidation>
    </main>
</template>
