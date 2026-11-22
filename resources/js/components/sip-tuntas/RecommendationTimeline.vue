<script setup lang="ts">
import { computed } from 'vue';
import type { Recommendation } from './domain';
import StatusBadge from './StatusBadge.vue';
import { dateTime } from '@/composables/useAccess';
const props = defineProps<{ recommendation: Recommendation; history: Record<string, Record<string, unknown>[]> }>();
const stages = ['awaiting_evidence', 'awaiting_verification', 'awaiting_validation', 'completed'];
const current = computed(() => stages.indexOf(props.recommendation.workflow_stage === 'pic_revision' ? 'awaiting_evidence' : props.recommendation.workflow_stage === 'verifier_revision' ? 'awaiting_verification' : props.recommendation.workflow_stage));
const returned = computed(() => props.history.returns?.find(event => Array.isArray(event.recommendation_ids) && event.recommendation_ids.map(Number).includes(props.recommendation.id)));
const labels: Record<string, string> = { awaiting_evidence: 'Menunggu bukti PIC', pic_revision: 'Perbaikan bukti oleh PIC', awaiting_verification: 'Menunggu penilaian Verifikator', verifier_revision: 'Perbaikan penilaian oleh Verifikator', awaiting_validation: 'Menunggu persetujuan Admin', completed: 'Selesai' };
</script>
<template>
    <div class="recommendation-timeline">
        <div class="sip-tuntas-heading"><strong>{{ labels[recommendation.workflow_stage] ?? 'Status belum tersedia' }}</strong><StatusBadge :status="recommendation.business_status" /></div>
        <ol aria-label="Tahapan tindak lanjut saran" class="recommendation-steps">
            <li v-for="(label, index) in ['Bukti PIC', 'Verifikasi', 'Persetujuan Admin', 'Selesai']" :key="label" :aria-current="index === current ? 'step' : undefined"><strong>{{ label }}</strong><span>{{ index === current ? 'Tahap aktif' : index < current ? 'Sudah dilalui' : 'Belum dilalui' }}</span></li>
        </ol>
        <div v-if="['pic_revision', 'verifier_revision'].includes(recommendation.workflow_stage) && returned" class="sip-tuntas-notice" role="status"><strong>{{ labels[recommendation.workflow_stage] }}</strong><p class="whitespace-pre-wrap">{{ returned.reason }}</p><p v-if="returned.created_at" class="sip-tuntas-muted">{{ dateTime(String(returned.created_at)) }}</p></div>
    </div>
</template>
<style scoped>
.recommendation-timeline { margin-block: 1rem; }
.recommendation-steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; padding: 0; margin-block: 1rem; list-style: none; }
.recommendation-steps li { display: grid; gap: .25rem; border-bottom: 2px solid var(--border); padding-block: .75rem; overflow-wrap: anywhere; }
.recommendation-steps li[aria-current] { border-color: var(--primary); }
.recommendation-steps span { font-size: .875rem; }
@media (max-width: 640px) { .recommendation-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
