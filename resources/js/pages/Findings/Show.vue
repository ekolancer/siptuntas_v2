<script setup lang="ts">
import { formatCalendarDate, formatInstant } from '@/lib/dateTime';
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import WorkspaceDialog from '@/components/shared/WorkspaceDialog.vue';
import ActionTooltip from '@/components/shared/ActionTooltip.vue';
import PermanentDeleteButton from '@/components/shared/PermanentDeleteButton.vue';
import FormSelect from '@/components/shared/FormSelect.vue';
import FormTextarea from '@/components/shared/FormTextarea.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowRightLeft,
    ChevronDown,
    ClipboardPen,
    ExternalLink,
    ListPlus,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ReportPage from '@/components/shared/ReportPage.vue';
import RecommendationTimeline from '@/components/findings/RecommendationTimeline.vue';
import RecommendationWorkflow from '@/components/findings/RecommendationWorkflow.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import type {
    FindingInput,
    Unit,
} from '@/components/findings/FindingFields.vue';
import type {
    Finding,
    Submission,
    Review,
    Finalization,
    Recommendation,
} from '@/types/findings';
import { useAccess, money, dateTime } from '@/composables/useAccess';
const props = defineProps<{
    finding: Finding;
    submission: Submission | null;
    review: Review | null;
    finalization: Finalization | null;
    history: Record<string, Record<string, unknown>[]>;
    historicalImport: {
        source_report_id: string;
        source_finding_id: string;
        source_recommendation_id: string;
        source_status: string;
        cutoff_date: string;
        followup_amount: string | null;
        evidence_link: string | null;
        source_note: string | null;
        imported_at: string;
        recommendations: Record<
            number,
            {
                source_report_id: string;
                source_finding_id: string;
                source_recommendation_id: string;
                source_status: string;
                cutoff_date: string;
                followup_amount: string | null;
                evidence_link: string | null;
                source_note: string | null;
                imported_at: string;
            }
        >;
    } | null;
    units: Unit[];
    historicallyComplete: boolean;
}>();
const { can } = useAccess();
const active = ref('overview');
const assignmentDialog = ref<InstanceType<typeof WorkspaceDialog>>();
const historicalExpanded = ref(false);
const assignment = useForm({
    lock_version: props.finding.lock_version,
    handling_unit_id: props.finding.handling_unit_id,
    reason: '',
});
function unit(id: number) {
    return props.units.find((u) => u.id === id)?.name ?? 'Unit tidak tersedia';
}
function final(id: number) {
    return props.finding.recommendations
        .find((r) => r.id === id)
        ?.finalization?.items.find((r) => r.recommendation_id === id);
}
function historical(id: number) {
    return props.historicalImport?.recommendations[id];
}
const importedRecommendations = computed(() =>
    props.finding.recommendations.flatMap((rec, index) => {
        const snapshot = historical(rec.id);
        return snapshot ? [{ id: rec.id, index, snapshot }] : [];
    }),
);
function historicalStatus(id: number) {
    const snapshot = historical(id);
    return snapshot?.source_status === props.finding.business_status
        ? snapshot.source_status
        : undefined;
}
function finalStatus(id: number) {
    return final(id)?.final_status ?? historicalStatus(id);
}
function reviewAuthority(event: Record<string, unknown>) {
    const value = event.authority_snapshot;
    if (!value || typeof value !== 'object') return null;
    return value as {
        reviewer?: { name?: string; username?: string };
        scope_type?: string;
        report_unit?: { name?: string; code?: string } | null;
        teams?: {
            code: string;
            name: string;
            assigned_unit?: { name?: string; code?: string };
        }[];
    };
}
function submitAssignment() {
    assignment.lock_version = props.finding.lock_version;
    assignment.post(`/temuan/${props.finding.public_id}/reassign`, {
        preserveScroll: true,
        onSuccess: () => {
            assignmentDialog.value?.close();
            assignment.reason = '';
            assignment.clearErrors();
        },
    });
}
const findingProgress = computed(() => {
    const completed = props.finding.recommendations.filter(
        (r) => r.business_status === 'SS',
    ).length;
    return {
        completed,
        total: props.finding.recommendations.length,
        label:
            completed > 0 && completed === props.finding.recommendations.length
                ? 'Tuntas'
                : completed > 0
                  ? 'Parsial'
                  : 'Belum ada saran SS',
    };
});
const stageNames: Record<string, string> = {
    awaiting_evidence: 'Menunggu bukti PIC',
    awaiting_verification: 'Menunggu Verifikator',
    awaiting_validation: 'Menunggu validasi Admin',
    verifier_revision: 'Perbaikan Verifikator',
    pic_revision: 'Perbaikan PIC',
    completed: 'Selesai',
};
const sectionNames: Record<string, string> = {
    versions: 'Koreksi substansi',
    submissions: 'Revisi pengajuan',
    reviews: 'Penilaian Verifikator',
    returns: 'Pengembalian',
    finalizations: 'Persetujuan Admin',
    invalidations: 'Pembatalan penilaian',
    assignments: 'Pengalihan inspektorat',
};
</script>
<template>
    <ReportPage
        :title="finding.title"
        header-surface
        footer-actions
        :back-href="'/laporan/' + finding.report.public_id"
        back-label="Kembali ke laporan"
        :description="
            finding.report.title === finding.title
                ? undefined
                : `Laporan: ${finding.report.title}`
        "
        :errors="assignment.errors"
    >
        <template #actions>
            <PermanentDeleteButton
                v-if="can('findings.delete')"
                icon-only
                resource-label="Temuan"
                :url="'/temuan/' + finding.public_id"
                :title="finding.title"
                :version="finding.lock_version"
                impact="Temuan beserta saran, bukti, penilaian, dan validasi akan dihapus. Surat Pernyataan Tuntas laporan menjadi tidak berlaku."
            />
            <ActionTooltip
                v-if="
                    can('findings.correct') &&
                    finding.report.lifecycle_status === 'open'
                "
                label="Koreksi temuan"
            >
                <button
                    type="button"
                    class="sip-tuntas-button secondary report-action-icon"
                    aria-label="Koreksi temuan"
                    @click="router.get(`/temuan/${finding.public_id}/correct`)"
                >
                    <ClipboardPen :size="18" aria-hidden="true" />
                </button>
            </ActionTooltip>
            <ActionTooltip
                v-if="
                    can('findings.reassign') &&
                    finding.report.lifecycle_status === 'open'
                "
                label="Alihkan inspektorat"
            >
                <button
                    type="button"
                    class="sip-tuntas-button secondary report-action-icon"
                    aria-label="Alihkan inspektorat"
                    aria-haspopup="dialog"
                    @click="assignmentDialog?.showModal()"
                >
                    <ArrowRightLeft :size="18" aria-hidden="true" />
                </button>
            </ActionTooltip>
        </template>

        <div class="fd-stack">
            <!-- 1. Status laporan: informasi paling penting ditaruh paling atas -->
            <p
                v-if="finding.report.lifecycle_status === 'closed'"
                class="fd-banner"
                role="status"
            >
                <strong>Laporan ditutup.</strong>
                Pengiriman bukti, review, finalisasi, dan koreksi terkunci
                sampai laporan dibuka kembali oleh petugas berwenang.
            </p>

            <!-- 2. Ringkasan temuan: siapa yang bertanggung jawab, berapa nilainya, sejauh mana progresnya -->
            <section class="fd-card" aria-labelledby="finding-identity-title">
                <header class="fd-card-head">
                    <h2 id="finding-identity-title">
                        Identitas dan Penanggung Jawab
                    </h2>
                </header>
                <dl class="fd-parties">
                    <div class="fd-party">
                        <dt>Unit diperiksa</dt>
                        <dd>{{ unit(finding.audited_unit_id) }}</dd>
                    </div>
                    <div class="fd-party">
                        <dt>Inspektorat penanggung jawab</dt>
                        <dd>{{ unit(finding.handling_unit_id) }}</dd>
                    </div>
                </dl>
                <dl class="fd-kpis">
                    <div class="fd-kpi">
                        <dt>Nilai temuan pertama dicatat</dt>
                        <dd>{{ money(finding.original_amount) }}</dd>
                    </div>
                    <div class="fd-kpi fd-kpi--primary">
                        <dt>Nilai acuan berlaku</dt>
                        <dd>{{ money(finding.effective_baseline_amount) }}</dd>
                    </div>
                    <div
                        class="fd-kpi"
                        :class="{
                            'is-done':
                                findingProgress.total > 0 &&
                                findingProgress.completed ===
                                    findingProgress.total,
                            'is-partial':
                                findingProgress.completed > 0 &&
                                findingProgress.completed <
                                    findingProgress.total,
                        }"
                    >
                        <dt>Progres saran</dt>
                        <dd class="fd-progress-label">
                            {{ findingProgress.label }}
                        </dd>
                        <span class="fd-progress-bar" aria-hidden="true"
                            ><i
                                :style="{
                                    width:
                                        (findingProgress.total
                                            ? (findingProgress.completed /
                                                  findingProgress.total) *
                                              100
                                            : 0) + '%',
                                }"
                        /></span>
                        <small class="fd-progress-caption"
                            >{{ findingProgress.completed }} dari
                            {{ findingProgress.total }} saran SS</small
                        >
                    </div>
                </dl>
            </section>

            <!-- 3. Navigasi bagian -->
            <nav class="fd-tabs" aria-label="Bagian temuan">
                <button
                    v-for="tab in [
                        { id: 'overview', name: 'Saran dan Penilaian' },
                        { id: 'evidence', name: 'Bukti dan Pengajuan' },
                        { id: 'assessment', name: 'Verifikasi dan Validasi' },
                        { id: 'history', name: 'Riwayat' },
                    ]"
                    :key="tab.id"
                    type="button"
                    class="fd-tab"
                    :aria-pressed="active === tab.id"
                    @click="active = tab.id"
                >
                    {{ tab.name }}
                    <span v-if="tab.id === 'overview'" class="fd-tab-count">{{
                        finding.recommendations.length
                    }}</span>
                </button>
            </nav>

            <!-- 4a. Saran: uraian, lalu tiap saran dari isi → posisi → nilai → waktu -->
            <section
                v-if="active === 'overview'"
                class="fd-card"
                aria-labelledby="finding-decisions-title"
            >
                <header class="fd-card-head">
                    <h2 id="finding-decisions-title">
                        Daftar Saran dan Temuan
                    </h2>
                    <ActionTooltip
                        v-if="
                            can('findings.correct') &&
                            finding.report.lifecycle_status === 'open' &&
                            finding.recommendations.length < 200
                        "
                        label="Tambah saran"
                    >
                        <Link
                            :href="`/temuan/${finding.public_id}/saran/tambah`"
                            class="sip-tuntas-button report-action-icon"
                            aria-label="Tambah saran"
                        >
                            <ListPlus :size="18" aria-hidden="true" />
                        </Link>
                    </ActionTooltip>
                </header>

                <div v-if="finding.description" class="fd-desc">
                    <h3>Uraian temuan</h3>
                    <p v-if="finding.description" class="fd-desc-copy">
                        {{ finding.description }}
                    </p>
                </div>

                <div class="fd-recs">
                    <article
                        v-for="(rec, index) in finding.recommendations"
                        :key="rec.id"
                        class="fd-rec"
                        :data-final="finalStatus(rec.id)"
                    >
                        <header class="fd-rec-head" style="align-items: center">
                            <span class="fd-rec-num" aria-hidden="true">{{
                                String(index + 1).padStart(2, '0')
                            }}</span>
                            <div
                                class="fd-rec-title"
                                style="
                                    display: flex;
                                    align-items: center;
                                    flex-wrap: wrap;
                                    gap: 0.5rem;
                                "
                            >
                                <h3 class="fd-rec-label">Saran</h3>
                                <StatusBadge
                                    :status="
                                        rec.kind === 'nonfinancial'
                                            ? 'Nonkeuangan'
                                            : 'Keuangan'
                                    "
                                    :style="
                                        rec.kind === 'nonfinancial'
                                            ? {
                                                  backgroundColor:
                                                      'var(--info-surface)',
                                                  color: 'var(--info-foreground)',
                                                  borderColor:
                                                      'var(--info-border)',
                                              }
                                            : {
                                                  backgroundColor:
                                                      'var(--success-surface)',
                                                  color: 'var(--success-foreground)',
                                                  borderColor:
                                                      'var(--success-border)',
                                              }
                                    "
                                />
                            </div>
                            <Link
                                v-if="
                                    can('findings.correct') &&
                                    finding.report.lifecycle_status === 'open'
                                "
                                :href="`/temuan/${finding.public_id}/saran/${rec.id}/correct`"
                                class="sip-tuntas-button secondary"
                                :aria-label="`Koreksi saran ${index + 1}`"
                            >
                                <ClipboardPen :size="18" aria-hidden="true" />
                            </Link>
                        </header>

                        <div class="fd-rec-body">
                            <section
                                class="fd-recommendation-copy"
                                aria-label="Uraian saran"
                            >
                                <h4>Uraian saran</h4>
                                <p class="fd-rec-content">{{ rec.content }}</p>
                            </section>

                            <div
                                v-if="final(rec.id)?.verification_description"
                                class="fd-note"
                            >
                                <strong>Keterangan verifikasi</strong>
                                <p>
                                    {{
                                        final(rec.id)?.verification_description
                                    }}
                                </p>
                            </div>

                            <div class="fd-block">
                                <h4 class="fd-block-title">
                                    Posisi tindak lanjut
                                </h4>
                                <RecommendationTimeline
                                    :recommendation="rec"
                                    :history="history"
                                />
                            </div>

                            <div class="fd-block">
                                <h4 class="fd-block-title">
                                    Nilai tindak lanjut
                                </h4>
                                <p
                                    v-if="rec.kind === 'nonfinancial'"
                                    class="fd-nonfinancial-note"
                                >
                                    Saran nonkeuangan · tidak memiliki nilai
                                    tindak lanjut dalam rupiah.
                                </p>
                                <dl v-else class="fd-values">
                                    <div>
                                        <dt>Nilai acuan</dt>
                                        <dd>
                                            {{
                                                money(
                                                    rec.effective_baseline_amount,
                                                )
                                            }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>
                                            {{
                                                historical(rec.id) &&
                                                !final(rec.id)
                                                    ? 'Nilai tindak lanjut per tanggal acuan data'
                                                    : 'Nilai diakui final'
                                            }}
                                        </dt>
                                        <dd>
                                            {{
                                                final(rec.id)
                                                    ? money(
                                                          final(rec.id)
                                                              ?.recognized_amount,
                                                      )
                                                    : historical(rec.id)
                                                      ? historical(rec.id)
                                                            ?.followup_amount
                                                          ? money(
                                                                historical(
                                                                    rec.id,
                                                                )
                                                                    ?.followup_amount,
                                                            )
                                                          : 'Nominal historis tidak tercatat'
                                                      : 'Belum disetujui'
                                            }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Sisa nilai tindak lanjut</dt>
                                        <dd>
                                            {{
                                                rec.kind === 'nonfinancial'
                                                    ? 'Tidak berlaku'
                                                    : final(rec.id)
                                                      ? money(
                                                            rec.remaining_amount,
                                                        )
                                                      : historical(rec.id)
                                                        ? historicalStatus(
                                                              rec.id,
                                                          ) === 'SS'
                                                            ? 'Tidak ada per tanggal acuan data'
                                                            : 'Menunggu nilai yang diakui'
                                                        : 'Belum disetujui'
                                            }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div v-if="rec.sla" class="fd-block">
                                <dl class="fd-facts">
                                    <div>
                                        <dt>Waktu pengerjaan PIC</dt>
                                        <dd>
                                            {{ rec.sla.category }} ·
                                            {{ rec.sla.days }} hari terpakai
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Status tenggat</dt>
                                        <dd
                                            v-if="rec.sla.finished"
                                            class="fd-sla fd-sla--done"
                                        >
                                            Selesai{{
                                                rec.sla.finished_at
                                                    ? ` · ${rec.sla.historical ? formatCalendarDate(rec.sla.finished_at) : formatInstant(rec.sla.finished_at)}`
                                                    : ''
                                            }}
                                        </dd>
                                        <dd
                                            v-else-if="rec.sla.historical"
                                            class="fd-sla fd-sla--bad"
                                        >
                                            Lewat tenggat per tanggal acuan data
                                        </dd>
                                        <dd
                                            v-else-if="rec.sla.paused"
                                            class="fd-sla fd-sla--warn"
                                        >
                                            Waktu dijeda ·
                                            {{
                                                rec.sla.days_remaining > 0
                                                    ? `Sisa ${rec.sla.days_remaining} hari`
                                                    : rec.sla.days_remaining ===
                                                        0
                                                      ? 'Tenggat hari ini'
                                                      : `Terlambat ${rec.sla.days_overdue} hari`
                                            }}
                                        </dd>
                                        <dd
                                            v-else-if="rec.sla.days_overdue > 0"
                                            class="fd-sla fd-sla--bad"
                                        >
                                            Terlambat
                                            {{ rec.sla.days_overdue }} hari
                                        </dd>
                                        <dd
                                            v-else-if="
                                                rec.sla.days_remaining === 0
                                            "
                                            class="fd-sla fd-sla--warn"
                                        >
                                            Tenggat hari ini
                                        </dd>
                                        <dd v-else class="fd-sla">
                                            Sisa
                                            {{ rec.sla.days_remaining }} hari
                                        </dd>
                                    </div>
                                </dl>
                                <p
                                    v-if="rec.sla?.is_legacy_snapshot"
                                    class="fd-muted"
                                >
                                    Kategori saat keputusan selesai tidak
                                    tercatat pada data historis ini.
                                </p>
                            </div>
                        </div>
                    </article>
                    <p v-if="!finding.recommendations.length" class="fd-empty">
                        Belum ada rekomendasi yang dapat ditampilkan.
                    </p>
                </div>

                <p class="fd-footnote">
                    Sisa dihitung dari keputusan final yang masih berlaku. Nilai
                    pengajuan dan review tidak otomatis mengurangi sisa.
                </p>
            </section>

            <!-- 4b. Bukti, verifikasi, validasi: komponen terpisah (tidak diubah) -->
            <RecommendationWorkflow
                v-for="rec in ['evidence', 'assessment'].includes(active)
                    ? finding.recommendations
                    : []"
                :key="rec.id"
                :finding="finding"
                :recommendation="rec"
                :section="active"
                :history="history"
            />

            <!-- 4c. Riwayat: data sumber impor, lalu catatan per jenis peristiwa -->
            <section
                v-if="historicalImport && active === 'history'"
                class="fd-card fd-import"
                aria-labelledby="finding-import-title"
            >
                <h2 id="finding-import-title" class="fd-import-heading">
                    <button
                        type="button"
                        class="fd-import-toggle"
                        :aria-expanded="historicalExpanded"
                        aria-controls="finding-import-content"
                        @click="historicalExpanded = !historicalExpanded"
                    >
                        Data impor historis
                        <ChevronDown :size="18" aria-hidden="true" />
                    </button>
                </h2>
                <div
                    v-show="historicalExpanded"
                    id="finding-import-content"
                    class="fd-import-content"
                >
                    <p class="fd-muted">
                        Status dan nilai di bawah berasal dari file sumber pada
                        tanggal acuan data.
                    </p>
                    <dl class="fd-facts">
                        <div>
                            <dt>ID laporan sumber</dt>
                            <dd>{{ historicalImport.source_report_id }}</dd>
                        </div>
                        <div>
                            <dt>ID temuan sumber</dt>
                            <dd>{{ historicalImport.source_finding_id }}</dd>
                        </div>
                    </dl>
                    <div
                        v-for="{
                            id,
                            index,
                            snapshot,
                        } in importedRecommendations"
                        :key="id"
                        class="fd-import-record"
                    >
                        <div class="fd-import-record-head">
                            <h3>
                                Saran {{ String(index + 1).padStart(2, '0') }}
                            </h3>
                            <StatusBadge :status="snapshot.source_status" />
                        </div>
                        <dl class="fd-facts">
                            <div>
                                <dt>ID saran sumber</dt>
                                <dd>{{ snapshot.source_recommendation_id }}</dd>
                            </div>
                            <div>
                                <dt>Tanggal Acuan Data</dt>
                                <dd>
                                    <time :datetime="snapshot.cutoff_date">{{
                                        formatCalendarDate(snapshot.cutoff_date)
                                    }}</time>
                                </dd>
                            </div>
                            <div v-if="snapshot.followup_amount != null">
                                <dt>
                                    Nilai tindak lanjut per tanggal acuan data
                                </dt>
                                <dd>{{ money(snapshot.followup_amount) }}</dd>
                            </div>
                        </dl>
                        <p v-if="snapshot.source_note" class="fd-note">
                            <strong>Catatan sumber</strong>
                            <span>{{ snapshot.source_note }}</span>
                        </p>
                        <a
                            v-if="snapshot.evidence_link"
                            class="fd-link"
                            :href="snapshot.evidence_link"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Buka bukti dari file sumber
                            <ExternalLink :size="14" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </section>

            <section v-if="active === 'history'" class="fd-card">
                <header class="fd-card-head fd-card-head--stack">
                    <h2>Riwayat temuan</h2>
                    <p class="fd-muted">
                        Versi terdahulu merupakan riwayat dan dapat berbeda dari
                        penilaian yang berlaku.
                    </p>
                </header>
                <div
                    v-for="(events, kind) in history"
                    :key="kind"
                    class="fd-hist-group"
                >
                    <h3 class="fd-hist-title">
                        {{ sectionNames[kind] ?? kind
                        }}<span class="fd-tab-count">{{ events.length }}</span>
                    </h3>
                    <p v-if="!events.length" class="fd-muted">
                        Belum ada catatan.
                    </p>
                    <details
                        v-for="(event, index) in events"
                        :key="String(event.id ?? index)"
                        class="fd-event"
                    >
                        <summary>
                            <span class="fd-event-dot" aria-hidden="true" />
                            <span class="fd-event-text">
                                Catatan {{ index + 1 }} ·
                                {{
                                    dateTime(
                                        event.created_at ??
                                            event.submitted_at ??
                                            event.finalized_at,
                                    )
                                }}
                                {{ event.reason ? '· ' + event.reason : '' }}
                            </span>
                            <ChevronDown
                                class="fd-event-chevron"
                                :size="16"
                                aria-hidden="true"
                            />
                        </summary>
                        <section
                            v-if="kind === 'reviews'"
                            class="fd-event-authority"
                            aria-label="Konteks kewenangan review"
                        >
                            <template v-if="reviewAuthority(event)">
                                <strong>Jejak kewenangan saat review</strong>
                                <p>
                                    Verifikator:
                                    {{
                                        reviewAuthority(event)?.reviewer
                                            ?.name ?? 'Tidak tersedia'
                                    }}{{
                                        reviewAuthority(event)?.reviewer
                                            ?.username
                                            ? ' (@' +
                                              reviewAuthority(event)?.reviewer
                                                  ?.username +
                                              ')'
                                            : ''
                                    }}
                                </p>
                                <p>
                                    Unit laporan:
                                    {{
                                        reviewAuthority(event)?.report_unit
                                            ?.name ?? 'Tidak tersedia'
                                    }}{{
                                        reviewAuthority(event)?.report_unit
                                            ?.code
                                            ? ' · ' +
                                              reviewAuthority(event)
                                                  ?.report_unit?.code
                                            : ''
                                    }}
                                </p>
                                <ul
                                    v-if="reviewAuthority(event)?.teams?.length"
                                >
                                    <li
                                        v-for="team in reviewAuthority(event)
                                            ?.teams"
                                        :key="team.code"
                                    >
                                        {{ team.name }} ({{ team.code }}) ·
                                        penugasan
                                        {{
                                            team.assigned_unit?.name ??
                                            'unit tidak tersedia'
                                        }}
                                    </li>
                                </ul>
                                <p
                                    v-else-if="
                                        reviewAuthority(event)?.scope_type ===
                                        'verifier_team'
                                    "
                                >
                                    Tim penugasan pada saat review tidak
                                    tercatat.
                                </p>
                                <p v-else>
                                    Cakupan:
                                    {{
                                        reviewAuthority(event)?.scope_type ??
                                        'Tidak tersedia'
                                    }}
                                </p>
                            </template>
                            <p v-else>
                                Konteks kewenangan tidak tersedia. Review ini
                                tercatat sebelum snapshot kewenangan diterapkan.
                            </p>
                        </section>
                        <pre class="fd-json">{{
                            JSON.stringify(event, null, 2)
                        }}</pre>
                    </details>
                </div>
            </section>

            <WorkspaceDialog
                ref="assignmentDialog"
                title="Alihkan Inspektorat"
                compact
            >
                <template #icon
                    ><ArrowRightLeft :size="20" aria-hidden="true"
                /></template>
                <form
                    class="finding-correction-form"
                    :aria-busy="assignment.processing"
                    @submit.prevent="submitAssignment"
                >
                    <p class="sip-tuntas-notice">
                        Pengalihan inspektorat mengubah cakupan akses dan tidak
                        otomatis membatalkan penilaian.
                    </p>
                    <div class="sip-tuntas-field">
                        <span class="sip-tuntas-muted"
                            >Inspektorat saat ini</span
                        ><strong>{{ unit(finding.handling_unit_id) }}</strong>
                    </div>
                    <fieldset :disabled="assignment.processing">
                        <legend class="sr-only">
                            Tujuan dan alasan pengalihan
                        </legend>
                        <div class="sip-tuntas-form-grid">
                            <div class="sip-tuntas-field wide">
                                <label for="handling-unit"
                                    >Inspektorat baru</label
                                >
                                <FormSelect
                                    id="handling-unit"
                                    v-model="assignment.handling_unit_id"
                                    required
                                >
                                    <option
                                        v-for="u in units.filter(
                                            (u) =>
                                                u.classification ===
                                                'inspectorate',
                                        )"
                                        :key="u.id"
                                        :value="u.id"
                                    >
                                        {{ u.name }}
                                    </option>
                                </FormSelect>
                            </div>
                            <div class="sip-tuntas-field wide">
                                <label for="assignment-reason"
                                    >Alasan pengalihan</label
                                >
                                <FormTextarea
                                    id="assignment-reason"
                                    v-model="assignment.reason"
                                    required
                                    maxlength="2000"
                                />
                            </div>
                        </div>
                    </fieldset>
                    <ValidationSummary :errors="assignment.errors" />
                    <footer class="finding-correction-actions">
                        <button
                            type="button"
                            class="sip-tuntas-button secondary"
                            :disabled="assignment.processing"
                            @click="assignmentDialog?.close()"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="sip-tuntas-button"
                            :disabled="assignment.processing"
                        >
                            {{
                                assignment.processing
                                    ? 'Mengalihkan…'
                                    : 'Alihkan inspektorat'
                            }}
                        </button>
                    </footer>
                </form>
            </WorkspaceDialog>
        </div>
    </ReportPage>
</template>

<style scoped>
/* Lebar tersedia berubah-ubah (ada sidebar), jadi responsif mengikuti lebar kontainer. */
.fd-stack {
    container: fd / inline-size;
    display: grid;
    gap: 1rem;
    min-width: 0;
    color: var(--foreground);
}

/* ---------- Dasar kartu ---------- */
.fd-card {
    min-width: 0;
    padding: 1.25rem 1.375rem;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--card);
    box-shadow: var(--shadow-xs);
}
.fd-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1rem;
}
.fd-card-head--stack {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.25rem;
}
.fd-card-head h2 {
    margin: 0;
    font-size: 1.0625rem;
    font-weight: 700;
    letter-spacing: -0.015em;
    line-height: 1.35;
}
.fd-muted {
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.6;
}
.fd-empty {
    padding: 1.5rem;
    border: 1px dashed var(--border);
    border-radius: 0.875rem;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    text-align: center;
}

.fd-banner {
    margin: 0;
    padding: 0.75rem 1rem 0.75rem 1.125rem;
    border: 1px solid var(--warning-border);
    border-left: 4px solid var(--warning);
    border-radius: 0.75rem;
    background: var(--warning-surface);
    color: var(--foreground);
    font-size: 0.875rem;
    line-height: 1.6;
}
.fd-banner strong {
    color: var(--warning-foreground);
}

/* ---------- Ringkasan ---------- */
.fd-parties {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    margin: 0;
    overflow: hidden;
    border: 1px solid var(--border-subtle);
    border-radius: 0.875rem;
}
.fd-party {
    min-width: 0;
    padding: 0.875rem 1rem;
}
.fd-party + .fd-party {
    border-left: 1px solid var(--border-subtle);
}
.fd-party dt,
.fd-kpi dt,
.fd-values dt,
.fd-facts dt,
.fd-block-title,
.fd-desc h3 {
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.fd-party dd {
    margin: 0.25rem 0 0;
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.45;
    overflow-wrap: anywhere;
}

.fd-kpis {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.75rem;
    margin: 0.75rem 0 0;
}
.fd-kpi {
    min-width: 0;
    padding: 1rem 1.125rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.875rem;
    background: var(--surface-subtle);
}
.fd-kpi--primary {
    border-color: var(--border-accent);
    background: linear-gradient(160deg, var(--accent), var(--card));
}
.fd-kpi dd {
    margin: 0.25rem 0 0;
    font-size: clamp(1.25rem, 3.4cqi, 1.75rem);
    font-weight: 700;
    letter-spacing: -0.035em;
    line-height: 1.25;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.fd-kpi .fd-progress-label {
    font-size: clamp(1.125rem, 3cqi, 1.5rem);
}
.fd-progress-bar {
    display: block;
    height: 6px;
    margin-top: 0.625rem;
    overflow: hidden;
    border-radius: 99px;
    background: var(--muted);
}
.fd-progress-bar i {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--primary);
    transition: width 0.6s cubic-bezier(0.16, 1, 0.3, 1);
}
.fd-kpi.is-done .fd-progress-bar i {
    background: var(--success);
}
.fd-kpi.is-done .fd-progress-label {
    color: var(--success-foreground);
}
.fd-kpi.is-partial .fd-progress-bar i {
    background: var(--warning);
}
.fd-kpi.is-partial .fd-progress-label {
    color: var(--warning-foreground);
}
.fd-progress-caption {
    display: block;
    margin-top: 0.375rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.5;
}

/* ---------- Tab ---------- */
.fd-tabs {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.25rem;
    padding: 0.25rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.875rem;
    background: var(--muted);
}
.fd-tab {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 2.5rem;
    padding: 0.5rem 0.75rem;
    border: 0;
    border-radius: 0.625rem;
    background: transparent;
    color: var(--muted-foreground);
    font: inherit;
    font-size: 0.8125rem;
    font-weight: 600;
    text-align: center;
    cursor: pointer;
    transition:
        background-color 0.16s ease,
        color 0.16s ease,
        box-shadow 0.16s ease;
}
.fd-tab:hover {
    color: var(--foreground);
}
.fd-tab[aria-pressed='true'] {
    background: var(--card);
    color: var(--link);
    box-shadow: var(--shadow-sm);
}
.fd-tab:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
.fd-tab-count {
    display: inline-grid;
    place-items: center;
    min-width: 1.25rem;
    padding: 0 0.4rem;
    border-radius: 99px;
    background: var(--secondary);
    color: var(--secondary-foreground);
    font-size: 0.6875rem;
    font-weight: 700;
    line-height: 1.25rem;
    font-variant-numeric: tabular-nums;
}
.fd-tab[aria-pressed='true'] .fd-tab-count {
    background: var(--accent);
    color: var(--accent-foreground);
}

/* ---------- Uraian & saran ---------- */
.fd-desc {
    margin-bottom: 1rem;
    padding: 0.875rem 1rem;
    border-left: 3px solid var(--border);
    border-radius: 0.5rem 0.875rem 0.875rem 0.5rem;
    background: var(--surface-subtle);
}
.fd-desc-copy {
    margin: 0.375rem 0 0;
    font-size: 0.9375rem;
    line-height: 1.75;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.fd-recs {
    display: grid;
    gap: 0.875rem;
}
.fd-rec {
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--card);
    box-shadow: inset 4px 0 0 transparent;
    transition:
        box-shadow 0.2s ease,
        border-color 0.2s ease;
}
.fd-rec[data-final='SS'] {
    box-shadow: inset 4px 0 0 var(--success);
}
.fd-rec:hover {
    border-color: var(--border-accent);
}
.fd-rec-head {
    display: flex;
    align-items: flex-start;
    gap: 0.875rem;
    padding: 1rem 1.125rem 0 1.375rem;
}
.fd-rec-num {
    display: grid;
    flex: none;
    place-items: center;
    width: 2.25rem;
    height: 2.25rem;
    border-radius: 0.75rem;
    background: var(--accent);
    color: var(--accent-foreground);
    font-size: 0.8125rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.fd-rec-title {
    flex: 1;
    min-width: 0;
}
.fd-rec-label {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.4;
}
.fd-rec-tags {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.375rem 0.5rem;
    margin-top: 0.375rem;
}
.fd-tag {
    padding: 0.125rem 0.65rem;
    border: 1px solid var(--border-accent);
    border-radius: 99px;
    background: var(--accent);
    color: var(--accent-foreground);
    font-size: 0.75rem;
    font-weight: 600;
}
.fd-rec-body {
    display: grid;
    gap: 1.25rem;
    padding: 0.875rem 1.125rem 1.25rem 1.375rem;
}
.fd-rec-content {
    margin: 0;
    font-size: 0.9375rem;
    line-height: 1.75;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.fd-recommendation-copy {
    padding: 0.875rem 1rem;
    border: 1px solid var(--border-subtle);
    border-left: 3px solid var(--primary);
    border-radius: 0.75rem;
    background: var(--surface-subtle);
}
.fd-recommendation-copy h4 {
    margin: 0 0 0.375rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
}
.fd-nonfinancial-note {
    margin: 0;
    padding: 0.75rem 0.875rem;
    border-radius: 0.625rem;
    background: var(--surface-subtle);
    color: var(--muted-foreground);
    font-size: 0.875rem;
    line-height: 1.5;
}
.fd-rec-body :deep(.recommendation-timeline) {
    margin-block: 0;
}

.fd-block {
    min-width: 0;
}
.fd-block-title {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    margin-bottom: 0.625rem;
}
.fd-block-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border-subtle);
}

.fd-note {
    padding: 0.75rem 1rem;
    border-left: 3px solid var(--primary);
    border-radius: 0 0.625rem 0.625rem 0;
    background: var(--surface-selected);
    font-size: 0.875rem;
    line-height: 1.65;
    overflow-wrap: anywhere;
}
.fd-note strong {
    display: block;
    color: var(--link);
    font-size: 0.8125rem;
}
.fd-note p,
.fd-note span {
    display: block;
    margin: 0.25rem 0 0;
    white-space: pre-wrap;
}

.fd-values {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    margin: 0;
    overflow: hidden;
    border: 1px solid var(--border-subtle);
    border-radius: 0.75rem;
}
.fd-values > div {
    min-width: 0;
    padding: 0.75rem 0.875rem;
}
.fd-values > div + div {
    border-left: 1px solid var(--border-subtle);
}
.fd-values dd {
    margin: 0.25rem 0 0;
    font-size: 0.9375rem;
    font-weight: 650;
    line-height: 1.5;
    letter-spacing: -0.015em;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}

.fd-facts {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
    gap: 0.75rem 1.25rem;
    margin: 0;
}
.fd-facts dd {
    margin: 0.25rem 0 0;
    font-size: 0.875rem;
    font-weight: 600;
    line-height: 1.5;
    overflow-wrap: anywhere;
}
.fd-block .fd-muted {
    margin-top: 0.5rem;
}
.fd-sla::before {
    content: '';
    display: inline-block;
    width: 0.5rem;
    height: 0.5rem;
    margin-right: 0.5rem;
    border-radius: 50%;
    background: var(--muted-foreground);
}
.fd-sla--done {
    color: var(--success-foreground);
}
.fd-sla--done::before {
    background: var(--success);
}
.fd-sla--warn {
    color: var(--warning-foreground);
}
.fd-sla--warn::before {
    background: var(--warning);
}
.fd-sla--bad {
    color: var(--destructive-foreground);
}
.fd-sla--bad::before {
    background: var(--destructive);
}

.fd-footnote {
    margin: 1rem 0 0;
    padding-left: 0.875rem;
    border-left: 3px solid var(--border);
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.6;
}

/* ---------- Riwayat ---------- */
.fd-import {
    padding-block: 0.25rem;
}
.fd-import-heading {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
}
.fd-import-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    width: 100%;
    min-height: 3rem;
    border: 0;
    border-radius: 0.75rem;
    background: transparent;
    color: inherit;
    font: inherit;
    text-align: start;
    cursor: pointer;
}
.fd-import-toggle:hover {
    color: var(--link);
}
.fd-import-toggle:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
.fd-import-toggle svg {
    flex: none;
    color: var(--muted-foreground);
}
.fd-import-toggle[aria-expanded='true'] svg {
    transform: rotate(180deg);
}
@media (prefers-reduced-motion: no-preference) {
    .fd-import-toggle svg,
    .fd-event-chevron {
        transition: transform 0.18s ease-out;
    }
}
.fd-import-content {
    display: grid;
    gap: 0.875rem;
    padding-block: 0.75rem 1rem;
    border-top: 1px solid var(--border-subtle);
}
.fd-import-record {
    display: grid;
    gap: 0.625rem;
    padding: 0.875rem 1rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.75rem;
    background: var(--surface-subtle);
}
.fd-import-record-head {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.fd-import-record-head h3 {
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 700;
}
.fd-link {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    min-height: 2.25rem;
    color: var(--link);
    font-size: 0.875rem;
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 3px;
}

.fd-hist-group {
    padding-top: 1rem;
    margin-top: 1rem;
    border-top: 1px solid var(--border-subtle);
}
.fd-hist-group:first-of-type {
    margin-top: 0;
    padding-top: 0;
    border-top: 0;
}
.fd-hist-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0 0 0.625rem;
    font-size: 0.9375rem;
    font-weight: 700;
}
.fd-event {
    margin-top: 0.4rem;
    overflow: hidden;
    border: 1px solid var(--border-subtle);
    border-radius: 0.75rem;
    background: var(--card);
}
.fd-event > summary {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    padding: 0.625rem 0.875rem;
    font-size: 0.8125rem;
    line-height: 1.5;
    cursor: pointer;
    list-style: none;
}
.fd-event > summary::-webkit-details-marker {
    display: none;
}
.fd-event > summary:hover {
    background: var(--surface-subtle);
}
.fd-event > summary:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: -3px;
}
.fd-event-dot {
    flex: none;
    width: 0.5rem;
    height: 0.5rem;
    border-radius: 50%;
    background: var(--primary);
}
.fd-event-text {
    flex: 1;
    min-width: 0;
    overflow-wrap: anywhere;
}
.fd-event-chevron {
    flex: none;
    color: var(--muted-foreground);
}
.fd-event[open] .fd-event-chevron {
    transform: rotate(180deg);
}
.fd-event-authority {
    margin: 0 1rem 0.75rem;
    padding: 0.75rem 0.875rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.625rem;
    background: var(--surface-subtle);
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.55;
}
.fd-event-authority strong {
    color: var(--foreground);
}
.fd-event-authority p {
    margin: 0.25rem 0 0;
}
.fd-event-authority ul {
    margin: 0.25rem 0 0;
    padding-left: 1.25rem;
}
.fd-json {
    max-height: 18rem;
    margin: 0;
    padding: 0.875rem 1rem;
    overflow: auto;
    border-top: 1px solid var(--border-subtle);
    background: var(--muted);
    font-size: 0.75rem;
    line-height: 1.6;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

/* ---------- Dialog pengalihan (tidak berubah) ---------- */
.finding-correction-form {
    display: grid;
    gap: 1rem;
}
.finding-correction-form > fieldset {
    min-width: 0;
}
.finding-correction-form :deep(.sip-tuntas-form-grid) {
    gap: 0.875rem;
}
.finding-correction-form :deep(.sip-tuntas-item) {
    margin-top: 1.25rem;
    padding: 1rem 0 0;
    border: 0;
    border-top: 1px solid var(--border);
    border-radius: 0;
    background: transparent;
}
.finding-correction-form :deep(.sip-tuntas-heading) {
    margin-bottom: 0.75rem;
}
.finding-correction-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 0.5rem;
    border-top: 1px solid var(--border);
    padding-top: 0.875rem;
}

/* ---------- Responsif (mengikuti lebar kontainer) ---------- */
@container fd (max-width: 52rem) {
    .fd-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .fd-kpis > :last-child {
        grid-column: 1 / -1;
    }
}
@container fd (max-width: 40rem) {
    .fd-card {
        padding: 1rem;
    }
    .fd-tabs {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .fd-kpis {
        grid-template-columns: minmax(0, 1fr);
    }
    .fd-values {
        grid-template-columns: minmax(0, 1fr);
    }
    .fd-values > div + div {
        border-left: 0;
        border-top: 1px solid var(--border-subtle);
    }
    .fd-rec-head {
        padding: 0.875rem 0.875rem 0 1rem;
    }
    .fd-rec-body {
        padding: 0.75rem 0.875rem 1rem 1rem;
    }
}
@container fd (max-width: 30rem) {
    .fd-parties {
        grid-template-columns: minmax(0, 1fr);
    }
    .fd-party + .fd-party {
        border-left: 0;
        border-top: 1px solid var(--border-subtle);
    }
    .fd-rec-head {
        flex-wrap: wrap;
    }
    .fd-rec-num {
        width: 2rem;
        height: 2rem;
    }
}
@media (prefers-reduced-motion: reduce) {
    .fd-stack *,
    .fd-stack *::before {
        transition: none !important;
    }
}
</style>
