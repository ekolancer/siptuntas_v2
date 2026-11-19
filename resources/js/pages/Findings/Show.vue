<script setup lang="ts">
import WorkspaceDialog from '@/components/sip-tuntas/WorkspaceDialog.vue';
import ActionTooltip from '@/components/sip-tuntas/ActionTooltip.vue';
import PermanentDeleteButton from '@/components/sip-tuntas/PermanentDeleteButton.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { ArrowRightLeft, ChevronDown, ClipboardPen, ExternalLink } from '@lucide/vue';
import { computed, ref } from 'vue';
import ReportPage from '@/components/sip-tuntas/ReportPage.vue';
import FindingTimeline from '@/components/sip-tuntas/FindingTimeline.vue';
import FindingFields from '@/components/sip-tuntas/FindingFields.vue';
import EvidenceForm from '@/components/sip-tuntas/EvidenceForm.vue';
import ReviewForm from '@/components/sip-tuntas/ReviewForm.vue';
import FinalizationForm from '@/components/sip-tuntas/FinalizationForm.vue';
import StatusBadge from '@/components/sip-tuntas/StatusBadge.vue';
import type {
    FindingInput,
    Unit,
} from '@/components/sip-tuntas/FindingFields.vue';
import type {
    Finding,
    Submission,
    Review,
    Finalization,
} from '@/components/sip-tuntas/domain';
import { useAccess, money, dateTime } from '@/composables/useAccess';
const props = defineProps<{
    finding: Finding;
    submission: Submission | null;
    review: Review | null;
    finalization: Finalization | null;
    history: Record<string, Record<string, unknown>[]>;
    historicalImport: { source_report_id: string; source_finding_id: string; source_recommendation_id: string; source_status: string; cutoff_date: string; followup_amount: string | null; evidence_link: string | null; source_note: string | null; imported_at: string; recommendations: Record<number, { source_report_id: string; source_finding_id: string; source_recommendation_id: string; source_status: string; cutoff_date: string; followup_amount: string | null; evidence_link: string | null; source_note: string | null; imported_at: string }> } | null;
    units: Unit[];
    historicallyComplete: boolean;
}>();
const { can } = useAccess();
const active = ref('overview');
const correctionDialog = ref<InstanceType<typeof WorkspaceDialog>>();
const assignmentDialog = ref<InstanceType<typeof WorkspaceDialog>>();
const historicalExpanded = ref(false);
const correction = useForm<
    FindingInput & { lock_version: number; reason: string }
>({
    lock_version: props.finding.lock_version,
    reason: '',
    title: props.finding.title,
    description: props.finding.description ?? '',
    audited_unit_id: props.finding.audited_unit_id,
    handling_unit_id: props.finding.handling_unit_id,
    recommendations: props.finding.recommendations.map((r) => ({
        id: r.id,
        content: r.content,
        kind: r.kind,
        amount: r.effective_baseline_amount,
    })),
});
const assignment = useForm({
    lock_version: props.finding.lock_version,
    handling_unit_id: props.finding.handling_unit_id,
    reason: '',
});
function unit(id: number) {
    return props.units.find((u) => u.id === id)?.name ?? 'Unit tidak tersedia';
}
function final(id: number) {
    return props.finalization?.items.find((r) => r.recommendation_id === id);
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
    return snapshot?.source_status === props.finding.business_status ? snapshot.source_status : undefined;
}
function finalStatus(id: number) {
    return final(id)?.final_status ?? historicalStatus(id);
}
function finalStatusLabel(id: number) {
    return final(id)?.final_status ?? (historicalStatus(id) === 'SS'
        ? 'Selesai pada cutoff'
        : historicalStatus(id) ?? 'Belum disetujui');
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
function submitCorrection() {
    correction.lock_version = props.finding.lock_version;
    correction.post('/temuan/' + props.finding.public_id + '/correct', {
        preserveScroll: true,
        onSuccess: () => {
            correctionDialog.value?.close();
            correction.reason = '';
            correction.clearErrors();
        },
    });
}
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
        :reference="'Temuan #' + finding.id"
        :back-href="'/laporan/' + finding.report.public_id"
        back-label="Kembali ke laporan"
        :description="finding.report.title === finding.title ? undefined : `Laporan: ${finding.report.title}`"
        :errors="{ ...correction.errors, ...assignment.errors }"
        ><template #actions>
            <PermanentDeleteButton
                v-if="can('findings.delete')"
                icon-only
                resource-label="Temuan"
                :url="'/temuan/' + finding.public_id"
                :title="finding.title"
                :version="finding.lock_version"
                impact="Temuan beserta saran, bukti, penilaian, dan validasi akan dihapus. Surat Pernyataan Tuntas laporan menjadi tidak berlaku."
            />
            <ActionTooltip label="Koreksi temuan" v-if="
                    can('findings.correct') &&
                    finding.report.lifecycle_status === 'open'
                "><button
                type="button"
                class="sip-tuntas-button secondary report-action-icon"
                aria-label="Koreksi temuan"

                aria-haspopup="dialog"
                @click="correctionDialog?.showModal()"
            >
                <ClipboardPen :size="18" aria-hidden="true" /></button
            ></ActionTooltip><ActionTooltip label="Alihkan inspektorat" v-if="
                    can('findings.reassign') &&
                    finding.report.lifecycle_status === 'open'
                "><button
                type="button"
                class="sip-tuntas-button secondary report-action-icon"
                aria-label="Alihkan inspektorat"

                aria-haspopup="dialog"
                @click="assignmentDialog?.showModal()"
            >
                <ArrowRightLeft :size="18" aria-hidden="true" />
            </button></ActionTooltip></template
        >
        <FindingTimeline :finding="finding" :history="history" :historically-complete="historicallyComplete" />
        <section v-if="historicalImport" class="sip-tuntas-section finding-import" aria-labelledby="finding-import-title">
            <h2 id="finding-import-title" class="finding-import-heading">
                <button
                    type="button"
                    class="finding-import-toggle"
                    :aria-expanded="historicalExpanded"
                    aria-controls="finding-import-content"
                    @click="historicalExpanded = !historicalExpanded"
                >
                    Data impor historis
                    <ChevronDown :size="18" aria-hidden="true" />
                </button>
            </h2>
            <div v-show="historicalExpanded" id="finding-import-content" class="finding-import-content">
                <p class="sip-tuntas-muted">Status dan nilai di bawah berasal dari file sumber pada tanggal cutoff.</p>
                <dl class="report-record-details finding-import-data">
                    <div>
                        <dt>ID laporan sumber</dt>
                        <dd>{{ historicalImport.source_report_id }}</dd>
                    </div>
                    <div>
                        <dt>ID temuan sumber</dt>
                        <dd>{{ historicalImport.source_finding_id }}</dd>
                    </div>
                </dl>
                <div v-for="{ id, index, snapshot } in importedRecommendations" :key="id" class="finding-import-record">
                    <div class="report-record-heading">
                        <h3>Saran {{ String(index + 1).padStart(2, '0') }}</h3>
                        <StatusBadge :status="snapshot.source_status" />
                    </div>
                    <dl class="report-record-details finding-import-data">
                        <div>
                            <dt>ID saran sumber</dt>
                            <dd>{{ snapshot.source_recommendation_id }}</dd>
                        </div>
                        <div>
                            <dt>Tanggal cutoff</dt>
                            <dd><time :datetime="snapshot.cutoff_date">{{ snapshot.cutoff_date }}</time></dd>
                        </div>
                        <div v-if="snapshot.followup_amount != null">
                            <dt>Nilai tindak lanjut saat cutoff</dt>
                            <dd>{{ money(snapshot.followup_amount) }}</dd>
                        </div>
                    </dl>
                    <p v-if="snapshot.source_note" class="finding-import-note">
                        <strong>Catatan sumber</strong>
                        <span>{{ snapshot.source_note }}</span>
                    </p>
                    <a v-if="snapshot.evidence_link" class="sip-tuntas-link finding-import-evidence" :href="snapshot.evidence_link" target="_blank" rel="noopener noreferrer">
                        Buka bukti dari file sumber
                        <ExternalLink :size="14" aria-hidden="true" />
                    </a>
                </div>
            </div>
        </section>
        <section
            class="sip-tuntas-section finding-identity"
            aria-labelledby="finding-identity-title"
        >
            <div class="finding-panel-heading">
                <div>
                    <h2 id="finding-identity-title">
                        Identitas dan tanggung jawab
                    </h2>
                </div>
                <div class="finding-status">
                    <span>Status rekomendasi</span
                    ><StatusBadge :status="finding.business_status" />
                </div>
            </div>
            <dl class="finding-responsibility">
                <div>
                    <dt>Unit diperiksa</dt>
                    <dd>{{ unit(finding.audited_unit_id) }}</dd>
                </div>
                <div>
                    <dt>Inspektorat penanggung jawab</dt>
                    <dd>{{ unit(finding.handling_unit_id) }}</dd>
                </div>
            </dl>
            <dl class="finding-reference-values">
                <div>
                    <dt>Nilai temuan pertama dicatat</dt>
                    <dd>{{ money(finding.original_amount) }}</dd>
                </div>
                <div class="finding-current-baseline">
                    <dt>Nilai acuan berlaku</dt>
                    <dd>{{ money(finding.effective_baseline_amount) }}</dd>
                </div>
                <div class="finding-stage">
                    <dt>Keberlakuan penilaian</dt>
                    <dd>
                        <span
                            class="finding-stage-dot"
                            aria-hidden="true"
                        ></span
                        >{{
                            historicallyComplete ? 'Selesai berdasarkan data historis' : stageNames[finding.workflow_stage ?? ''] ??
                            (finalization
                                ? 'Selesai'
                                : review
                                  ? 'Menunggu validasi Admin'
                                  : submission
                                    ? 'Menunggu Verifikator'
                                    : 'Menunggu bukti PIC')
                        }}
                    </dd>
                </div>
            </dl>
        </section>
        <p
            v-if="finding.report.lifecycle_status === 'closed'"
            class="sip-tuntas-notice"
        >
            Laporan ditutup. Pengiriman bukti, review, finalisasi, dan koreksi
            terkunci sampai laporan dibuka kembali oleh petugas berwenang.
        </p>
        <section
            v-if="
                ['verifier_revision', 'pic_revision'].includes(
                    finding.workflow_stage ?? '',
                ) && history.returns?.length
            "
            class="sip-tuntas-notice"
        >
            <h2>
                {{
                    finding.workflow_stage === 'pic_revision'
                        ? 'Perbaikan bukti oleh PIC'
                        : 'Perbaikan penilaian oleh Verifikator'
                }}
            </h2>
            <p class="mt-2 whitespace-pre-wrap">
                {{ history.returns[0].reason }}
            </p>
            <p class="sip-tuntas-muted mt-2">
                Lihat rincian rekomendasi terdampak pada riwayat pengembalian
                dan arahan Verifikator pada bagian penilaian.
            </p>
        </section>

        <WorkspaceDialog ref="correctionDialog" title="Koreksi Temuan" id-prefix="finding-correction">
            <template #icon><ClipboardPen :size="20" aria-hidden="true" /></template>
            <form class="finding-correction-form" :aria-busy="correction.processing" @submit.prevent="submitCorrection">
                <p class="sip-tuntas-notice">
                    Koreksi membatalkan penilaian aktif temuan ini. Nilai awal dan
                    keputusan terdahulu tetap menjadi riwayat.
                </p>
                <fieldset :disabled="correction.processing">
                    <legend class="sr-only">Data temuan dan alasan koreksi</legend>
                    <FindingFields v-model="correction" :units="units" audited-unit-level="eselon2" prefix="correction-" />
                    <div class="sip-tuntas-field mt-4">
                        <label for="correction-reason">Alasan koreksi</label>
                        <FormTextarea id="correction-reason" v-model="correction.reason" required maxlength="2000" />
                    </div>
                </fieldset>
                <div v-if="Object.keys(correction.errors).length" class="sip-tuntas-notice danger" role="alert">
                    <strong>Koreksi belum dapat disimpan</strong>
                    <ul><li v-for="(message, key) in correction.errors" :key="key">{{ message }}</li></ul>
                </div>
                <footer class="finding-correction-actions">
                    <button type="button" class="sip-tuntas-button secondary" :disabled="correction.processing" @click="correctionDialog?.close()">Batal</button>
                    <button type="submit" class="sip-tuntas-button" :disabled="correction.processing">{{ correction.processing ? 'Menyimpan koreksi…' : 'Konfirmasi koreksi' }}</button>
                </footer>
            </form>
        </WorkspaceDialog>
        <WorkspaceDialog ref="assignmentDialog" title="Alihkan Inspektorat" compact>
            <template #icon><ArrowRightLeft :size="20" aria-hidden="true" /></template>
            <form class="finding-correction-form" :aria-busy="assignment.processing" @submit.prevent="submitAssignment">
                <p class="sip-tuntas-notice">Pengalihan inspektorat mengubah cakupan akses dan tidak otomatis membatalkan penilaian.</p>
                <div class="sip-tuntas-field"><span class="sip-tuntas-muted">Inspektorat saat ini</span><strong>{{ unit(finding.handling_unit_id) }}</strong></div>
                <fieldset :disabled="assignment.processing">
                    <legend class="sr-only">Tujuan dan alasan pengalihan</legend>
                <div class="sip-tuntas-form-grid">
                    <div class="sip-tuntas-field wide">
                        <label for="handling-unit">Inspektorat baru</label
                        ><FormSelect
                            id="handling-unit"
                            v-model="assignment.handling_unit_id"
                            required
                        >
                            <option
                                v-for="u in units.filter(
                                    (u) => u.classification === 'inspectorate',
                                )"
                                :key="u.id"
                                :value="u.id"
                            >
                                {{ u.name }}
                            </option>
                        </FormSelect>
                    </div>
                    <div class="sip-tuntas-field wide">
                        <label for="assignment-reason">Alasan pengalihan</label
                        ><FormTextarea
                            id="assignment-reason"
                            v-model="assignment.reason"
                            required
                            maxlength="2000"
                        />
                    </div>
                </div>
                </fieldset>
                <div v-if="Object.keys(assignment.errors).length" class="sip-tuntas-notice danger" role="alert">
                    <p v-for="(message, key) in assignment.errors" :key="key">{{ message }}</p>
                </div>
                <footer class="finding-correction-actions">
                    <button type="button" class="sip-tuntas-button secondary" :disabled="assignment.processing" @click="assignmentDialog?.close()">Batal</button>
                    <button type="submit" class="sip-tuntas-button" :disabled="assignment.processing">{{ assignment.processing ? 'Mengalihkan…' : 'Alihkan inspektorat' }}</button>
                </footer>
            </form>
        </WorkspaceDialog>
        <nav class="report-tabs finding-section-nav" aria-label="Bagian temuan">
            <button
                v-for="tab in [
                    { id: 'overview', name: 'Saran dan penilaian' },
                    { id: 'evidence', name: 'Bukti dan pengajuan' },
                    { id: 'assessment', name: 'Verifikasi & validasi' },
                    { id: 'history', name: 'Riwayat' },
                ]"
                :key="tab.id"
                class="report-tab"
                :aria-pressed="active === tab.id"
                @click="active = tab.id"
            >
                {{ tab.name }}
            </button>
        </nav>
        <section
            v-if="active === 'overview'"
            class="sip-tuntas-section finding-decisions"
            aria-labelledby="finding-decisions-title"
        >
            <div class="report-section-heading">
                <div>
                    <h2 id="finding-decisions-title">
                        Saran dan keputusan aktif
                    </h2>
                </div>
                <span class="report-count"
                    >{{ finding.recommendations.length }} rekomendasi</span
                >
            </div>
            <div
                v-if="finding.description"
                class="report-description-panel report-finding-description"
            >
                <h3>Uraian temuan</h3>
                <p v-if="finding.description" class="finding-description-copy">
                    {{ finding.description }}
                </p>
            </div>
            <div class="report-recommendations">
                <article
                    v-for="(rec, index) in finding.recommendations"
                    :key="rec.id"
                    class="report-recommendation"
                >
                    <div class="report-record-heading">
                        <h3 class="report-recommendation-label">
                            Saran
                            {{ String(index + 1).padStart(2, '0') }}
                            <span
                                >·
                                {{
                                    rec.kind === 'financial'
                                        ? 'Keuangan'
                                        : 'Nonkeuangan'
                                }}</span
                            >
                        </h3>
                        <StatusBadge
                            :status="finalStatus(rec.id) ?? 'pending'"
                            :label="
                                finalStatusLabel(rec.id)
                            "
                        />
                    </div>
                    <p class="finding-recommendation-content">
                        {{ rec.content }}
                    </p>
                    <p
                        v-if="final(rec.id)?.verification_description"
                        class="report-decision-note"
                    >
                        {{ final(rec.id)?.verification_description }}
                    </p>
                    <dl v-if="rec.sla" class="report-record-details report-recommendation-sla">
                        <div>
                            <dt>Waktu pengerjaan PIC</dt>
                            <dd>{{ rec.sla.category }} · {{ rec.sla.days }} hari terpakai</dd>
                        </div>
                        <div>
                            <dt>Status tenggat</dt>
                            <dd v-if="rec.sla.finished">Selesai{{ rec.sla.finished_at ? ` · ${dateTime(rec.sla.finished_at)}` : '' }}</dd>
                            <dd v-else-if="rec.sla.historical">Lewat SLA sejak cutoff</dd>
                            <dd v-else-if="rec.sla.paused">SLA dijeda · {{ rec.sla.days_remaining > 0 ? `Sisa ${rec.sla.days_remaining} hari` : rec.sla.days_remaining === 0 ? 'Tenggat hari ini' : `Terlambat ${rec.sla.days_overdue} hari` }}</dd>
                            <dd v-else-if="rec.sla.days_overdue > 0">Terlambat {{ rec.sla.days_overdue }} hari</dd>
                            <dd v-else-if="rec.sla.days_remaining === 0">Tenggat hari ini</dd>
                            <dd v-else>Sisa {{ rec.sla.days_remaining }} hari</dd>
                        </div>
                    </dl>
                    <p v-if="rec.sla?.is_legacy_snapshot" class="sip-tuntas-muted">
                        Kategori saat keputusan selesai tidak tercatat pada data historis ini.
                    </p>
                    <dl
                        class="report-record-details report-recommendation-values"
                    >
                        <div>
                            <dt>Nilai acuan</dt>
                            <dd>
                                {{ money(rec.effective_baseline_amount) }}
                            </dd>
                        </div>
                        <div>
                            <dt>{{ historical(rec.id) && !final(rec.id) ? 'Nilai tindak lanjut per cutoff' : 'Nilai diakui final' }}</dt>
                            <dd>
                                {{
                                    final(rec.id)
                                        ? money(
                                              final(rec.id)?.recognized_amount,
                                          )
                                        : historical(rec.id)
                                          ? (historical(rec.id)?.followup_amount ? money(historical(rec.id)?.followup_amount) : 'Nominal historis tidak tercatat')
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
                                          ? money(rec.remaining_amount)
                                          : historical(rec.id)
                                            ? (historicalStatus(rec.id) === 'SS' ? 'Selesai pada cutoff' : 'Menunggu nilai yang diakui')
                                            : 'Belum disetujui'
                                }}
                            </dd>
                        </div>
                    </dl>
                </article>
                <p v-if="!finding.recommendations.length" class="report-empty">
                    Belum ada rekomendasi yang dapat ditampilkan.
                </p>
            </div>
            <p class="sip-tuntas-muted mt-4">
                Sisa dihitung dari keputusan final yang masih berlaku. Nilai
                pengajuan dan review tidak otomatis mengurangi sisa.
            </p>
        </section>
        <div v-if="active === 'evidence'">
            <section class="sip-tuntas-section">
                <h2>Pengajuan terbaru</h2>
                <p v-if="!submission" class="sip-tuntas-empty">
                    Belum ada pengajuan bukti untuk temuan ini.
                </p>
                <template v-else
                    ><p class="sip-tuntas-muted">
                        Revisi {{ submission.revision_no }} ·
                        {{ dateTime(submission.submitted_at) }}
                    </p>
                    <div
                        v-for="item in submission.items"
                        :key="item.recommendation_id"
                        class="sip-tuntas-item"
                    >
                        <h3>
                            {{
                                finding.recommendations.find(
                                    (r) => r.id === item.recommendation_id,
                                )?.content
                            }}
                        </h3>
                        <p>{{ money(item.claimed_amount) }}</p>
                        <p class="mt-2 text-sm whitespace-pre-wrap">
                            {{ item.followup_description }}
                        </p>
                    </div>
                    <ul class="mt-4">
                        <li
                            v-for="file in submission.attachments"
                            :key="file.id"
                            class="sip-tuntas-item"
                        >
                            <p class="font-medium">
                                {{ file.description }}
                            </p>
                            <a
                                v-if="can('evidence.download')"
                                class="sip-tuntas-link inline-flex min-h-11 items-center"
                                :href="'/bukti/' + file.public_id + '/unduh'"
                                target="_blank"
                                rel="noopener"
                                >{{
                                    file.kind === 'link'
                                        ? 'Buka tautan bukti'
                                        : 'Unduh berkas bukti'
                                }}</a
                            >
                        </li>
                    </ul></template
                >
            </section>
            <section
                v-if="
                    can('evidence.submit') &&
                    !historicallyComplete &&
                    ['awaiting_evidence', 'pic_revision'].includes(
                        finding.workflow_stage ?? 'awaiting_evidence',
                    ) &&
                    finding.report.lifecycle_status === 'open'
                "
                class="sip-tuntas-section"
            >
                <h2>Kirim pengajuan bukti</h2>
                <EvidenceForm
                    :key="`evidence-${finding.id}-${finding.content_version}-${finding.lock_version}`"
                    :finding="finding"
                />
            </section>
        </div>
        <div v-if="active === 'assessment'">
            <section
                v-if="review && can('reviews.view')"
                class="sip-tuntas-section"
            >
                <h2>Penilaian Verifikator yang berlaku</h2>
                <div
                    v-for="item in review.items"
                    :key="item.recommendation_id"
                    class="sip-tuntas-item"
                >
                    <h3>
                        {{
                            finding.recommendations.find(
                                (r) => r.id === item.recommendation_id,
                            )?.content
                        }}
                    </h3>
                    <p>
                        <StatusBadge :status="item.recommended_status" />
                        · {{ money(item.reviewed_amount) }}
                    </p>
                    <p class="mt-2 text-sm whitespace-pre-wrap">
                        {{ item.review_description }}
                    </p>
                    <p
                        v-if="item.improvement_guidance"
                        class="mt-2 text-sm whitespace-pre-wrap"
                    >
                        <strong>Arahan perbaikan:</strong>
                        {{ item.improvement_guidance }}
                    </p>
                </div>
            </section>
            <section
                v-if="
                    can('evidence.review') &&
                    ['awaiting_verification', 'verifier_revision'].includes(
                        finding.workflow_stage ?? 'awaiting_verification',
                    ) &&
                    submission &&
                    finding.report.lifecycle_status === 'open'
                "
                class="sip-tuntas-section"
            >
                <h2>Verifikasi rekomendasi</h2>
                <ReviewForm
                    :key="`review-${finding.id}-${finding.content_version}-${finding.lock_version}-${submission.id}`"
                    :finding="finding"
                    :submission="submission"
                />
            </section>
            <section
                v-if="
                    can('findings.finalize') &&
                    finding.workflow_stage === 'awaiting_validation' &&
                    submission &&
                    review &&
                    finding.report.lifecycle_status === 'open'
                "
                class="sip-tuntas-section"
            >
                <h2>Validasi Admin</h2>
                <FinalizationForm
                    :key="`validation-${finding.id}-${finding.content_version}-${finding.lock_version}-${submission.id}-${review.id}`"
                    :finding="finding"
                    :submission="submission"
                    :review="review"
                />
            </section>
            <p v-if="!submission || !review" class="sip-tuntas-notice">
                {{
                    !submission
                        ? 'Pengajuan bukti diperlukan sebelum verifikasi.'
                        : 'Penilaian Verifikator atas bukti terbaru diperlukan sebelum validasi Admin.'
                }}
            </p>
        </div>
        <section v-if="active === 'history'" class="sip-tuntas-section">
            <h2>Riwayat temuan</h2>
            <p class="sip-tuntas-muted">
                Versi terdahulu merupakan riwayat dan dapat berbeda dari
                penilaian yang berlaku.
            </p>
            <div
                v-for="(events, kind) in history"
                :key="kind"
                class="sip-tuntas-item"
            >
                <h3>{{ sectionNames[kind] ?? kind }}</h3>
                <p v-if="!events.length" class="sip-tuntas-muted">
                    Belum ada catatan.
                </p>
                <details
                    v-for="(event, index) in events"
                    :key="String(event.id ?? index)"
                    class="sip-tuntas-item"
                >
                    <summary class="cursor-pointer py-2 text-sm">
                        Catatan {{ index + 1 }} ·
                        {{
                            dateTime(
                                event.created_at ??
                                    event.submitted_at ??
                                    event.finalized_at,
                            )
                        }}
                        {{ event.reason ? '· ' + event.reason : '' }}
                    </summary>
                    <pre class="sip-tuntas-json">{{
                        JSON.stringify(event, null, 2)
                    }}</pre>
                </details>
            </div>
        </section>
    </ReportPage>
</template>

<style scoped>
.finding-correction-form { display: grid; gap: 1rem; }
.finding-correction-form > fieldset { min-width: 0; }
.finding-correction-form :deep(.sip-tuntas-form-grid) { gap: 0.875rem; }
.finding-correction-form :deep(.sip-tuntas-item) {
    margin-top: 1.25rem;
    padding: 1rem 0 0;
    border: 0;
    border-top: 1px solid var(--border);
    border-radius: 0;
    background: transparent;
}
.finding-correction-form :deep(.sip-tuntas-heading) { margin-bottom: 0.75rem; }
.finding-correction-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 0.5rem;
    border-top: 1px solid var(--border);
    padding-top: 0.875rem;
}

.finding-panel-heading {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: start;
    gap: 0.75rem;
    margin-bottom: 1rem;
}
.finding-panel-heading h2 {
    margin-bottom: 0;
}
.finding-status {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.finding-status > span {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.finding-responsibility {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
    padding-block: 1rem;
    border-top: 1px solid var(--border-subtle);
}
.finding-responsibility dt,
.finding-reference-values dt {
    margin-bottom: 0.375rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.finding-responsibility dd {
    font-size: 1rem;
    font-weight: 550;
    line-height: 1.6;
    overflow-wrap: anywhere;
}
.finding-reference-values {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    border: 1px solid var(--border-subtle);
    border-radius: 0.625rem;
    overflow: hidden;
}
.finding-reference-values > div {
    min-width: 0;
    padding: 1rem;
}
.finding-reference-values > div + div {
    border-left: 1px solid var(--border-subtle);
}
.finding-reference-values dd {
    font-size: clamp(1.25rem, 2vw, 1.75rem);
    font-weight: 550;
    line-height: 1.35;
    letter-spacing: -0.035em;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.finding-current-baseline {
    background: var(--surface-selected);
}
.finding-stage dd {
    display: flex;
    align-items: baseline;
    gap: 0.625rem;
    font-size: 0.9375rem;
    letter-spacing: normal;
}
.finding-stage-dot {
    flex: 0 0 0.5rem;
    height: 0.5rem;
    background: var(--primary);
    border-radius: 50%;
}
.finding-section-nav {
    padding: 0.5rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.625rem;
    background: var(--card);
    gap: 0.375rem;
}
.finding-section-nav .report-tab {
    flex: 1 1 auto;
    text-align: center;
}
.finding-decisions .report-section-heading {
    margin-bottom: 1rem;
}
.finding-decisions .report-section-heading h2 {
    margin-bottom: 0;
}
.finding-decisions .report-finding-description {
    padding: 0.75rem;
    margin-bottom: 1rem;
    border: 0;
    border-radius: 0.5rem;
    background: var(--background);
}
.finding-decisions .report-finding-description h3 {
    font-size: 0.75rem;
    font-weight: 550;
    color: var(--muted-foreground);
    margin-bottom: 0.375rem;
}
.finding-description-copy {
    margin: 0;
    font-size: 0.9375rem;
    line-height: 1.75;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.finding-decisions .report-recommendations {
    display: grid;
    gap: 0.75rem;
}
.finding-decisions .report-recommendation {
    padding: 1rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.625rem;
}
.finding-decisions .report-recommendation h3.report-recommendation-label {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 0.5rem;
    margin: 0;
    font-size: var(--type-section-title);
    line-height: 1.4;
}
.finding-decisions .report-record-heading {
    align-items: center;
    gap: 0.375rem 0.75rem;
}
.finding-decisions .sip-tuntas-badge {
    max-width: 100%;
    white-space: normal;
}
.finding-decisions .finding-recommendation-content {
    font-size: var(--type-body);
    line-height: 1.6;
    margin: 0.625rem 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.finding-decisions .report-recommendation-sla {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    padding-top: 0.625rem;
    border-top: 1px solid var(--border-subtle);
    gap: 0.5rem 1rem;
}
.finding-decisions .report-recommendation-values {
    padding: 0;
    border: 1px solid var(--border-subtle);
    border-radius: 0.5rem;
    gap: 0;
    overflow: hidden;
}
.finding-decisions .report-recommendation-values > div {
    padding: 0.625rem 0.75rem;
    min-width: 0;
}
.finding-decisions .report-recommendation-values > div + div {
    border-left: 1px solid var(--border-subtle);
}
.finding-decisions .report-recommendation-values dt {
    margin-bottom: 0.25rem;
}
.finding-decisions .report-recommendation-values dd {
    font-size: var(--type-body);
    font-weight: 600;
    line-height: 1.5;
    letter-spacing: -0.025em;
}
.finding-decisions .report-decision-note {
    padding: 0.75rem 0;
    color: var(--foreground);
}
.sip-tuntas-section.finding-import {
    padding-block: 0.375rem;
}
.finding-import .finding-import-heading {
    margin: 0;
}
.finding-import-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    width: 100%;
    min-height: 2.75rem;
    border-radius: var(--layout-control-radius);
    text-align: start;
    cursor: pointer;
}
.finding-import-toggle:hover {
    color: var(--link);
}
.finding-import-toggle:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.finding-import-toggle svg {
    flex: none;
    color: var(--muted-foreground);
}
.finding-import-toggle[aria-expanded='true'] svg {
    transform: rotate(180deg);
}
@media (prefers-reduced-motion: no-preference) {
    .finding-import-toggle svg {
        transition: transform 180ms ease-out;
    }
}
.finding-import-content {
    padding-block: 0.625rem 0.75rem;
    border-top: 1px solid var(--border-subtle);
}
.finding-import-record {
    margin-top: 0.75rem;
    padding-top: 0.75rem;
    border-top: 1px solid var(--border-subtle);
}
.finding-import-record .report-record-heading {
    align-items: center;
    gap: 0.5rem;
}
.finding-import-record h3 {
    margin: 0;
    font-size: var(--type-section-title);
}
.finding-import-data {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 11rem), 1fr));
    gap: 0.5rem 1rem;
    margin-top: 0.625rem;
}
.finding-import-note {
    margin-top: 0.625rem;
    overflow-wrap: anywhere;
}
.finding-import-note span {
    display: block;
    white-space: pre-wrap;
}
.finding-import-evidence {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    min-height: var(--layout-control-height);
    text-decoration: underline;
}
@media (max-width: 60rem) {
    .finding-reference-values {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .finding-reference-values .finding-stage {
        grid-column: 1 / -1;
        border-left: 0;
        border-top: 1px solid var(--border-subtle);
    }
}
@media (max-width: 42rem) {
    .finding-responsibility,
    .finding-reference-values {
        grid-template-columns: minmax(0, 1fr);
    }
    .finding-reference-values > div + div {
        border-left: 0;
        border-top: 1px solid var(--border-subtle);
    }
    .finding-section-nav .report-tab {
        flex: 1 1 40%;
        font-size: 0.75rem;
    }
    .finding-decisions .report-recommendation {
        padding: 0.875rem;
    }
    .finding-decisions .report-recommendation-values > div {
        display: block;
        padding: 0.625rem 0.75rem;
    }
    .finding-decisions .report-recommendation-values > div + div {
        border-left: 0;
        border-top: 1px solid var(--border-subtle);
    }
}
</style>
