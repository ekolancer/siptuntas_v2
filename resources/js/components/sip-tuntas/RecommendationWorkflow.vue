<script setup lang="ts">
import { computed } from 'vue';
import { useAccess, money } from '@/composables/useAccess';
import RecommendationTimeline from './RecommendationTimeline.vue';
import EvidenceForm from './EvidenceForm.vue';
import ReviewForm from './ReviewForm.vue';
import FinalizationForm from './FinalizationForm.vue';
import StatusBadge from './StatusBadge.vue';
import type { Finding, Recommendation } from './domain';
const props = defineProps<{ finding: Finding; recommendation: Recommendation; section: string; history: Record<string, Record<string, unknown>[]> }>();
const { can } = useAccess();
const scopedFinding = computed(() => ({ ...props.finding, recommendations: [props.recommendation] }));
const open = computed(() => props.finding.report.lifecycle_status === 'open');
const stageNames: Record<string, string> = {
    awaiting_evidence: 'Menunggu bukti PIC', awaiting_verification: 'Menunggu Verifikator',
    awaiting_validation: 'Menunggu validasi Admin', pic_revision: 'Perbaikan PIC',
    verifier_revision: 'Perbaikan Verifikator', completed: 'Selesai',
};
</script>
<template>
    <section class="sip-tuntas-section">
        <h2>{{ recommendation.content }}</h2>
        <RecommendationTimeline :recommendation="recommendation" :history="history" />
        <template v-if="section === 'evidence'">
            <template v-if="recommendation.submission">
                <h3 class="mt-4">Pengajuan terbaru</h3>
                <div v-for="item in recommendation.submission.items" :key="item.recommendation_id" class="sip-tuntas-item">
                    <p v-if="recommendation.kind === 'financial'">{{ money(item.claimed_amount) }}</p>
                    <p class="whitespace-pre-wrap">{{ item.followup_description }}</p>
                </div>
                <ul>
                    <li v-for="file in recommendation.submission.attachments" :key="file.id" class="sip-tuntas-item">
                        <p>{{ file.description }}</p>
                        <a v-if="can('evidence.download')" class="sip-tuntas-link inline-flex min-h-11 items-center" :href="'/bukti/' + file.public_id + '/unduh'" target="_blank" rel="noopener">{{ file.kind === 'link' ? 'Buka tautan bukti' : 'Unduh berkas bukti' }}</a>
                    </li>
                </ul>
            </template>
            <p v-else class="sip-tuntas-empty">Belum ada pengajuan bukti untuk saran ini.</p>
            <EvidenceForm v-if="open && can('evidence.submit') && ['awaiting_evidence', 'pic_revision'].includes(recommendation.workflow_stage)" :key="'evidence-' + recommendation.id + '-' + finding.lock_version" :finding="scopedFinding" />
        </template>
        <template v-else>
            <div v-for="item in recommendation.review?.items ?? []" :key="item.recommendation_id" class="sip-tuntas-item">
                <h3>Penilaian Verifikator</h3>
                <p>{{ item.recommended_status }}<span v-if="recommendation.kind === 'financial'"> · {{ money(item.reviewed_amount) }}</span></p>
                <p class="whitespace-pre-wrap">{{ item.review_description }}</p>
                <p v-if="item.improvement_guidance" class="whitespace-pre-wrap">Arahan perbaikan: {{ item.improvement_guidance }}</p>
            </div>
            <ReviewForm v-if="open && can('evidence.review') && recommendation.submission && ['awaiting_verification', 'verifier_revision'].includes(recommendation.workflow_stage)" :key="'review-' + recommendation.id + '-' + finding.lock_version" :finding="scopedFinding" :submission="recommendation.submission" />
            <FinalizationForm v-if="open && can('findings.finalize') && recommendation.workflow_stage === 'awaiting_validation' && recommendation.submission && recommendation.review" :key="'final-' + recommendation.id + '-' + finding.lock_version" :finding="scopedFinding" :submission="recommendation.submission" :review="recommendation.review" />
            <p v-if="!recommendation.review" class="sip-tuntas-empty">Belum ada penilaian untuk saran ini. Pengajuan bukti diperlukan sebelum verifikasi.</p>
        </template>
    </section>
</template>
