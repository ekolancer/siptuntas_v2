<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import { onUnmounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import '../../../css/premium-workspace.css';
import WorkspaceValidation from '@/components/shared/WorkspaceValidation.vue';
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
        <div class="sip-tuntas-heading page-heading-card">
            <div>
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
        <ValidationSummary :errors="errors" />
        <WorkspaceValidation><slot /></WorkspaceValidation>
    </main>
</template>
