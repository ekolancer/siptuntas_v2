<script setup lang="ts">
import PermanentDeleteButton from '@/components/sip-tuntas/PermanentDeleteButton.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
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
const correcting = ref(false);
const reassigning = ref(false);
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
function historicalStatus(id: number) {
    const snapshot = historical(id);
    return snapshot?.source_status === props.finding.business_status ? snapshot.source_status : undefined;
}
function finalStatus(id: number) {
    return final(id)?.final_status ?? historicalStatus(id);
}
function finalStatusLabel(id: number) {
    return final(id)?.final_status ?? (historicalStatus(id) === 'SS'
        ? `Selesai berdasarkan data historis per ${historical(id)?.cutoff_date}`
        : historicalStatus(id) ?? 'Belum disetujui');
}
function submitCorrection() {
    correction.lock_version = props.finding.lock_version;
    correction.post('/temuan/' + props.finding.public_id + '/correct', {
        preserveScroll: true,
        onSuccess: () => (correcting.value = false),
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
        :reference="'Temuan #' + finding.id"
        :back-href="'/laporan/' + finding.report.public_id"
        back-label="Kembali ke laporan"
        :description="`Laporan: ${finding.report.title}`"
        :errors="{ ...correction.errors, ...assignment.errors }"
        ><template #actions>
            <PermanentDeleteButton
                v-if="can('findings.delete')"
                :url="'/temuan/' + finding.public_id"
                :title="finding.title"
                :version="finding.lock_version"
                impact="Temuan beserta saran, bukti, penilaian, dan validasi akan dihapus. Surat Pernyataan Tuntas laporan menjadi tidak berlaku."
            />
            <button
                v-if="
                    can('findings.correct') &&
                    finding.report.lifecycle_status === 'open'
                "
                class="sip-tuntas-button secondary"
                :aria-expanded="correcting"
                aria-controls="finding-correction"
                @click="correcting = !correcting"
            >
                Koreksi temuan</button
            ><button
                v-if="
                    can('findings.reassign') &&
                    finding.report.lifecycle_status === 'open'
                "
                class="sip-tuntas-button secondary"
                :aria-expanded="reassigning"
                aria-controls="finding-assignment"
                @click="reassigning = !reassigning"
            >
                Alihkan inspektorat
            </button></template
        >
        <FindingTimeline :finding="finding" :history="history" />
        <section v-if="historicalImport" class="sip-tuntas-notice mb-4" aria-label="Data impor historis">
            <strong>Data impor historis · {{ historicalImport.source_status }} per {{ historicalImport.cutoff_date }}</strong>
            <p class="mt-1">ID sumber: laporan {{ historicalImport.source_report_id }}, temuan {{ historicalImport.source_finding_id }}, saran {{ historicalImport.source_recommendation_id }}.</p>
            <p v-if="historicalImport.followup_amount" class="mt-1">Nilai tindak lanjut pada cutoff: {{ money(historicalImport.followup_amount) }}</p>
            <a v-if="historicalImport.evidence_link" class="mt-1 inline-block underline" :href="historicalImport.evidence_link" target="_blank" rel="noopener noreferrer">Buka tautan bukti dari file sumber</a>
            <p v-if="historicalImport.source_note" class="mt-1">Catatan sumber: {{ historicalImport.source_note }}</p>
            <p class="mt-1">Status dari file lama; tidak mewakili penilaian atau validasi baru di SIP-TUNTAS.</p>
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

        <section
            v-if="correcting"
            id="finding-correction"
            class="sip-tuntas-section"
        >
            <h2>Koreksi substansi dan acuan</h2>
            <p class="sip-tuntas-notice">
                Koreksi membatalkan penilaian aktif temuan ini. Nilai awal dan
                keputusan terdahulu tetap menjadi riwayat.
            </p>
            <form @submit.prevent="submitCorrection">
                <FindingFields
                    v-model="correction"
                    :units="units"
                    prefix="correction-"
                />
                <div class="sip-tuntas-field mt-4">
                    <label for="correction-reason">Alasan koreksi</label
                    ><FormTextarea
                        id="correction-reason"
                        v-model="correction.reason"
                        required
                        maxlength="2000"
                    />
                </div>
                <button
                    class="sip-tuntas-button mt-4"
                    :disabled="correction.processing"
                >
                    Konfirmasi koreksi
                </button>
            </form>
        </section>
        <section
            v-if="reassigning"
            id="finding-assignment"
            class="sip-tuntas-section"
        >
            <h2>Pengalihan penanggung jawab</h2>
            <p class="sip-tuntas-muted mb-4">
                Pengalihan inspektorat mengubah cakupan akses dan tidak otomatis
                membatalkan penilaian.
            </p>
            <form
                @submit.prevent="
                    assignment.lock_version = finding.lock_version;
                    assignment.post('/temuan/' + finding.public_id + '/reassign', {
                        preserveScroll: true,
                        onSuccess: () => (reassigning = false),
                    });
                "
            >
                <div class="sip-tuntas-form-grid">
                    <div class="sip-tuntas-field">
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
                <button
                    class="sip-tuntas-button mt-4"
                    :disabled="assignment.processing"
                >
                    Simpan pengalihan
                </button>
            </form>
        </section>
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
                        <p class="report-recommendation-label">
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
                        </p>
                        <StatusBadge
                            :status="finalStatus(rec.id) ?? 'pending'"
                            :label="
                                finalStatusLabel(rec.id)
                            "
                        />
                    </div>
                    <h3 class="finding-recommendation-content">
                        {{ rec.content }}
                    </h3>
                    <p
                        v-if="final(rec.id)?.verification_description"
                        class="report-decision-note"
                    >
                        {{ final(rec.id)?.verification_description }}
                    </p>
                    <dl v-if="rec.sla" class="report-record-details report-recommendation-sla">
                        <div>
                            <dt>SLA PIC</dt>
                            <dd>{{ rec.sla.category }} · {{ rec.sla.days }} hari terpakai</dd>
                        </div>
                        <div>
                            <dt>Status waktu</dt>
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
                            <dt>Sisa</dt>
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
    padding: 0.75rem 1rem;
    margin-bottom: 1rem;
    border: 0;
    border-left: 3px solid var(--border-subtle);
    border-radius: 0 0.5rem 0.5rem 0;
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
.finding-decisions .report-recommendation-label {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 0.5rem;
}
.finding-decisions .finding-recommendation-content {
    font-size: 1.0625rem;
    font-weight: 600;
    line-height: 1.7;
    margin: 0.875rem 0;
}
.finding-decisions .report-recommendation-values {
    padding: 0;
    border: 1px solid var(--border-subtle);
    border-radius: 0.5rem;
    gap: 0;
    overflow: hidden;
}
.finding-decisions .report-recommendation-values > div {
    padding: 1rem;
    min-width: 0;
}
.finding-decisions .report-recommendation-values > div + div {
    border-left: 1px solid var(--border-subtle);
}
.finding-decisions .report-recommendation-values dt {
    margin-bottom: 0.625rem;
}
.finding-decisions .report-recommendation-values dd {
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.5;
    letter-spacing: -0.025em;
}
.finding-decisions .report-decision-note {
    padding: 0.75rem 0;
    color: var(--foreground);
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
        padding: 1rem;
    }
    .finding-decisions .report-recommendation-values > div + div {
        border-left: 0;
        border-top: 1px solid var(--border-subtle);
    }
}
</style>
