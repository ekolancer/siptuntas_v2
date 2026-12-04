<script setup lang="ts">
import { computed } from 'vue';
import {
    Download,
    ExternalLink,
    FileText,
    Link as LinkIcon,
    Paperclip,
} from '@lucide/vue';
import { useAccess, money } from '@/composables/useAccess';
import RecommendationTimeline from '@/components/findings/RecommendationTimeline.vue';
import EvidenceForm from '@/components/findings/EvidenceForm.vue';
import ReviewForm from '@/components/findings/ReviewForm.vue';
import FinalizationForm from '@/components/findings/FinalizationForm.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import type { Finding, Recommendation } from '@/types/findings';
const props = defineProps<{
    finding: Finding;
    recommendation: Recommendation;
    section: string;
    history: Record<string, Record<string, unknown>[]>;
}>();
const { can } = useAccess();
const scopedFinding = computed(() => ({
    ...props.finding,
    recommendations: [props.recommendation],
}));
const open = computed(() => props.finding.report.lifecycle_status === 'open');
const stageNames: Record<string, string> = {
    awaiting_evidence: 'Menunggu bukti PIC',
    awaiting_verification: 'Menunggu Verifikator',
    awaiting_validation: 'Menunggu validasi Admin',
    pic_revision: 'Perbaikan PIC',
    verifier_revision: 'Perbaikan Verifikator',
    completed: 'Selesai',
};
</script>
<template>
    <section class="wf-card">
        <!-- Saran apa ini, dan di tab mana kita berada -->
        <header class="wf-head">
            <span class="wf-eyebrow"
                >Saran ·
                {{
                    section === 'evidence'
                        ? 'Bukti dan pengajuan'
                        : 'Verifikasi & validasi'
                }}</span
            >
            <h2>{{ recommendation.content }}</h2>
            <div class="wf-tags">
                <span class="wf-tag"
                    >Jenis:
                    {{
                        recommendation.kind === 'financial'
                            ? 'Keuangan'
                            : 'Nonkeuangan'
                    }}</span
                >
                <StatusBadge :status="recommendation.business_status" />
            </div>
        </header>

        <!-- Sedang di tahap mana -->
        <RecommendationTimeline
            :recommendation="recommendation"
            :history="history"
        />

        <!-- Tab: Bukti dan pengajuan -->
        <template v-if="section === 'evidence'">
            <!-- Yang sudah dikirim -->
            <section
                v-if="recommendation.submission"
                class="wf-block"
                aria-labelledby="wf-sub-title"
            >
                <h3 id="wf-sub-title" class="wf-block-title">
                    Pengajuan terbaru
                </h3>

                <article
                    v-for="item in recommendation.submission.items"
                    :key="item.recommendation_id"
                    class="wf-submission"
                >
                    <div
                        v-if="recommendation.kind === 'financial'"
                        class="wf-amount"
                    >
                        <span>Nilai pengajuan</span>
                        <strong>{{ money(item.claimed_amount) }}</strong>
                    </div>
                    <div class="wf-desc">
                        <span>Deskripsi tindak lanjut</span>
                        <p>{{ item.followup_description }}</p>
                    </div>
                </article>

                <div class="wf-attach">
                    <header class="wf-attach-head">
                        <h4>
                            Bukti pendukung
                            <span class="wf-count"
                                >{{
                                    recommendation.submission.attachments.length
                                }}
                                lampiran</span
                            >
                        </h4>
                        <p>
                            Berkas dan tautan dari pengajuan terbaru untuk saran
                            ini.
                        </p>
                    </header>
                    <ul
                        v-if="recommendation.submission.attachments.length"
                        class="wf-attachment-list"
                        aria-label="Lampiran bukti pendukung"
                    >
                        <li
                            v-for="file in recommendation.submission
                                .attachments"
                            :key="file.id"
                            class="wf-file"
                        >
                            <span class="wf-file-icon" aria-hidden="true"
                                ><LinkIcon
                                    v-if="file.kind === 'link'"
                                    :size="20" /><FileText v-else :size="20"
                            /></span>
                            <div class="wf-file-info">
                                <p class="wf-file-name">
                                    {{
                                        file.kind === 'link'
                                            ? file.description || 'Tautan bukti'
                                            : file.original_name ||
                                              file.description ||
                                              'Berkas bukti'
                                    }}
                                </p>
                                <p class="wf-file-meta">
                                    {{
                                        file.kind === 'link'
                                            ? 'Tautan bukti'
                                            : 'Berkas bukti'
                                    }}<span v-if="!can('evidence.download')">
                                        · Akses buka tidak tersedia</span
                                    >
                                </p>
                                <p
                                    v-if="
                                        file.kind !== 'link' &&
                                        file.original_name &&
                                        file.description &&
                                        file.description !== file.original_name
                                    "
                                    class="wf-file-desc"
                                >
                                    {{ file.description }}
                                </p>
                            </div>
                            <a
                                v-if="can('evidence.download')"
                                class="wf-open"
                                :href="'/bukti/' + file.public_id + '/unduh'"
                                target="_blank"
                                rel="noopener"
                                :aria-label="`${file.kind === 'link' ? 'Buka tautan bukti' : 'Unduh berkas bukti'}: ${file.original_name || file.description || 'Lampiran'} (tab baru)`"
                            >
                                <ExternalLink
                                    v-if="file.kind === 'link'"
                                    :size="16"
                                    aria-hidden="true"
                                /><Download
                                    v-else
                                    :size="16"
                                    aria-hidden="true"
                                />
                                {{
                                    file.kind === 'link'
                                        ? 'Buka tautan'
                                        : 'Unduh berkas'
                                }}
                            </a>
                        </li>
                    </ul>
                    <div v-else class="wf-attachment-empty">
                        <Paperclip :size="20" aria-hidden="true" />
                        <p>
                            Belum ada bukti pendukung.<span
                                >Pengajuan ini tidak menyertakan berkas atau
                                tautan.</span
                            >
                        </p>
                    </div>
                </div>
            </section>
            <p v-else class="wf-empty">
                Belum ada pengajuan bukti untuk saran ini.
            </p>

            <!-- Yang perlu dilakukan pengguna -->
            <div
                v-if="
                    open &&
                    can('evidence.submit') &&
                    ['awaiting_evidence', 'pic_revision'].includes(
                        recommendation.workflow_stage,
                    )
                "
                class="wf-action"
            >
                <h3 class="wf-action-title">Tindakan Anda</h3>
                <EvidenceForm
                    :key="
                        'evidence-' +
                        recommendation.id +
                        '-' +
                        finding.lock_version
                    "
                    :finding="scopedFinding"
                />
            </div>
        </template>

        <!-- Tab: Verifikasi & validasi -->
        <template v-else>
            <div
                v-if="
                    open &&
                    can('evidence.review') &&
                    recommendation.submission &&
                    ['awaiting_verification', 'verifier_revision'].includes(
                        recommendation.workflow_stage,
                    )
                "
                class="wf-action"
            >
                <h3 class="wf-action-title">Tindakan Anda</h3>
                <ReviewForm
                    :key="
                        'review-' +
                        recommendation.id +
                        '-' +
                        finding.lock_version
                    "
                    :finding="scopedFinding"
                    :submission="recommendation.submission"
                />
            </div>
            <div
                v-if="
                    open &&
                    can('findings.finalize') &&
                    recommendation.workflow_stage === 'awaiting_validation' &&
                    recommendation.submission &&
                    recommendation.review
                "
                class="wf-action"
            >
                <h3 class="wf-action-title">Tindakan Anda</h3>
                <FinalizationForm
                    :key="
                        'final-' +
                        recommendation.id +
                        '-' +
                        finding.lock_version
                    "
                    :finding="scopedFinding"
                    :submission="recommendation.submission"
                    :review="recommendation.review"
                />
            </div>
            <p v-if="!recommendation.review" class="wf-empty">
                Belum ada penilaian untuk saran ini. Pengajuan bukti diperlukan
                sebelum verifikasi.
            </p>
        </template>
    </section>
</template>

<style scoped>
.wf-card {
    container: wf / inline-size;
    display: grid;
    gap: 1.25rem;
    min-width: 0;
    padding: 1.25rem 1.375rem;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--card);
    box-shadow: var(--shadow-xs);
    color: var(--foreground);
}
.wf-card > :deep(.recommendation-timeline) {
    margin-block: 0;
}

/* ---------- Kepala ---------- */
.wf-head {
    display: grid;
    gap: 0.5rem;
}
.wf-eyebrow {
    color: var(--muted-foreground);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.wf-head h2 {
    margin: 0;
    font-size: 1.0625rem;
    font-weight: 700;
    letter-spacing: -0.01em;
    line-height: 1.55;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.wf-tags {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.375rem 0.5rem;
}
.wf-tag {
    padding: 0.125rem 0.65rem;
    border: 1px solid var(--border-accent);
    border-radius: 999px;
    background: var(--accent);
    color: var(--accent-foreground);
    font-size: 0.75rem;
    font-weight: 600;
}

/* ---------- Pengajuan terbaru ---------- */
.wf-block {
    display: grid;
    gap: 0.875rem;
    min-width: 0;
}
.wf-block-title,
.wf-action-title {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.wf-block-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border-subtle);
}

.wf-submission {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
    gap: 0.875rem;
    padding: 1rem 1.125rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.875rem;
    background: var(--surface-subtle);
}
.wf-submission > :only-child {
    grid-column: 1 / -1;
}
.wf-amount span,
.wf-desc span {
    display: block;
    margin-bottom: 0.25rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 650;
}
.wf-amount strong {
    display: block;
    font-size: 1.375rem;
    font-weight: 750;
    letter-spacing: -0.035em;
    line-height: 1.25;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.wf-desc p {
    margin: 0;
    font-size: 0.9375rem;
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.wf-attach {
    display: grid;
    gap: 0.875rem;
    min-width: 0;
    padding-top: 0.5rem;
}
.wf-attach-head h4 {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 0.375rem 0.75rem;
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 700;
}
.wf-attach-head > p {
    margin: 0.25rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.6;
}
.wf-count {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 500;
    font-variant-numeric: tabular-nums;
}
.wf-attachment-list {
    margin: 0;
    padding: 0;
    border: 1px solid var(--border);
    border-radius: 0.75rem;
    list-style: none;
}
.wf-file {
    display: grid;
    grid-template-columns: 2.5rem minmax(0, 1fr) auto;
    align-items: center;
    gap: 0.75rem;
    min-width: 0;
    padding: 1rem;
}
.wf-file + .wf-file {
    border-top: 1px solid var(--border-subtle);
}
.wf-file-icon {
    display: grid;
    place-items: center;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.5rem;
    background: var(--surface-subtle);
    color: var(--muted-foreground);
}
.wf-file-info {
    min-width: 0;
}
.wf-file-name {
    margin: 0;
    color: var(--foreground);
    font-size: 0.875rem;
    font-weight: 600;
    line-height: 1.6;
    overflow-wrap: anywhere;
}
.wf-file-meta {
    margin: 0.125rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.6;
}
.wf-file-desc {
    margin: 0.375rem 0 0;
    font-size: 0.8125rem;
    line-height: 1.6;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.wf-open {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 2.75rem;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    background: var(--card);
    color: var(--link);
    font-size: 0.8125rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
}
.wf-open:hover {
    border-color: var(--border-accent);
    background: var(--accent);
}
.wf-open:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
.wf-attachment-empty {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem;
    border: 1px dashed var(--border);
    border-radius: 0.75rem;
    color: var(--muted-foreground);
}
.wf-attachment-empty > svg {
    flex-shrink: 0;
    margin-top: 0.125rem;
}
.wf-attachment-empty p {
    margin: 0;
    color: var(--foreground);
    font-size: 0.875rem;
    font-weight: 600;
    line-height: 1.6;
}
.wf-attachment-empty span {
    display: block;
    margin-top: 0.125rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    font-weight: 400;
}

/* ---------- Kosong & tindakan ---------- */
.wf-empty {
    margin: 0;
    padding: 1.125rem 1rem;
    border: 1.5px dashed var(--border);
    border-radius: 0.875rem;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    line-height: 1.6;
    text-align: center;
}
.wf-action {
    display: grid;
    gap: 0.875rem;
    min-width: 0;
    padding: 1rem;
    border: 1px solid var(--border-accent);
    border-radius: 1rem;
    background: var(--surface-subtle);
}
.wf-action-title {
    color: var(--link);
}
.wf-action-title::before {
    content: '';
    width: 0.5rem;
    height: 0.5rem;
    border-radius: 50%;
    background: var(--primary);
    box-shadow: 0 0 0 4px var(--focus-halo);
}

/* ---------- Responsif (mengikuti lebar kartu) ---------- */
@container wf (max-width: 40rem) {
    .wf-submission {
        grid-template-columns: minmax(0, 1fr);
    }
    .wf-file {
        grid-template-columns: 2.5rem minmax(0, 1fr);
        padding: 0.875rem;
    }
    .wf-open {
        grid-column: 2;
        justify-self: start;
    }

    .wf-action {
        padding: 0.75rem;
    }
}
</style>
