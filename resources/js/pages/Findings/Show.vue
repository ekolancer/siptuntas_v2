<script setup lang="ts">
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Page from '@/components/sip-tuntas/Page.vue';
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
    units: Unit[];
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
    initial_amount: props.finding.effective_baseline_amount,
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
function submitCorrection() {
    correction.lock_version = props.finding.lock_version;
    correction.post('/findings/' + props.finding.id + '/correct', {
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
    <Page
        :title="finding.title"
        :description="`Laporan: ${finding.report.title}`"
        :errors="{ ...correction.errors, ...assignment.errors }"
        ><template #actions
            ><Link
                :href="'/reports/' + finding.report.id"
                class="sip-tuntas-button secondary"
                >Kembali ke laporan</Link
            ><button
                v-if="
                    can('findings.correct') &&
                    finding.report.lifecycle_status === 'open'
                "
                class="sip-tuntas-button secondary"
                @click="correcting = !correcting"
            >
                Koreksi temuan</button
            ><button
                v-if="
                    can('findings.reassign') &&
                    finding.report.lifecycle_status === 'open'
                "
                class="sip-tuntas-button secondary"
                @click="reassigning = !reassigning"
            >
                Alihkan inspektorat
            </button></template
        >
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
        <section class="sip-tuntas-section">
            <dl class="sip-tuntas-definition">
                <div>
                    <dt>Status Rekomendasi</dt>
                    <dd>
                        <StatusBadge :status="finding.business_status" />
                    </dd>
                </div>
                <div>
                    <dt>Unit diperiksa</dt>
                    <dd>{{ unit(finding.audited_unit_id) }}</dd>
                </div>
                <div>
                    <dt>Inspektorat penanggung jawab</dt>
                    <dd>{{ unit(finding.handling_unit_id) }}</dd>
                </div>
                <div>
                    <dt>Nilai temuan pertama dicatat</dt>
                    <dd>{{ money(finding.original_amount) }}</dd>
                </div>
                <div>
                    <dt>Nilai acuan berlaku</dt>
                    <dd>{{ money(finding.effective_baseline_amount) }}</dd>
                </div>
                <div>
                    <dt>Keberlakuan penilaian</dt>
                    <dd>
                        {{
                            stageNames[finding.workflow_stage ?? ''] ??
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
            <p
                v-if="finding.description"
                class="mt-5 text-sm whitespace-pre-wrap"
            >
                {{ finding.description }}
            </p>
        </section>
        <section v-if="correcting" class="sip-tuntas-section">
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
        <section v-if="reassigning" class="sip-tuntas-section">
            <h2>Pengalihan penanggung jawab</h2>
            <p class="sip-tuntas-muted mb-4">
                Pengalihan inspektorat mengubah cakupan akses dan tidak otomatis
                membatalkan penilaian.
            </p>
            <form
                @submit.prevent="
                    assignment.lock_version = finding.lock_version;
                    assignment.post('/findings/' + finding.id + '/reassign', {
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
        <nav class="sip-tuntas-actions mb-4" aria-label="Bagian temuan">
            <button
                v-for="tab in [
                    { id: 'overview', name: 'Saran dan penilaian' },
                    { id: 'evidence', name: 'Bukti dan pengajuan' },
                    { id: 'assessment', name: 'Verifikasi dan validasi Admin' },
                    { id: 'history', name: 'Riwayat' },
                ]"
                :key="tab.id"
                :class="['sip-tuntas-button', { secondary: active !== tab.id }]"
                :aria-pressed="active === tab.id"
                @click="active = tab.id"
            >
                {{ tab.name }}
            </button>
        </nav>
        <section v-if="active === 'overview'" class="sip-tuntas-section">
            <h2>Saran dan keputusan aktif</h2>
            <div class="sip-tuntas-table-wrap">
                <table class="sip-tuntas-table">
                    <thead>
                        <tr>
                            <th>Saran</th>
                            <th>Acuan</th>
                            <th>Status Rekomendasi</th>
                            <th>Nilai diakui</th>
                            <th>Sisa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(rec, index) in finding.recommendations"
                            :key="rec.id"
                        >
                            <td>
                                <strong
                                    >{{ index + 1 }}. {{ rec.content }}</strong
                                >
                                <p class="sip-tuntas-muted mt-1">
                                    {{
                                        rec.kind === 'financial'
                                            ? 'Keuangan'
                                            : 'Nonkeuangan'
                                    }}
                                </p>
                            </td>
                            <td>{{ money(rec.effective_baseline_amount) }}</td>
                            <td>
                                <StatusBadge
                                    :status="
                                        final(rec.id)?.final_status ?? 'pending'
                                    "
                                    :label="
                                        final(rec.id)?.final_status ??
                                        'Belum disetujui'
                                    "
                                />
                                <p
                                    v-if="
                                        final(rec.id)?.verification_description
                                    "
                                    class="mt-2"
                                >
                                    {{
                                        final(rec.id)?.verification_description
                                    }}
                                </p>
                            </td>
                            <td>
                                {{
                                    finalization
                                        ? money(
                                              final(rec.id)?.recognized_amount,
                                          )
                                        : 'Belum disetujui'
                                }}
                            </td>
                            <td>
                                {{
                                    rec.kind === 'nonfinancial'
                                        ? 'Tidak berlaku'
                                        : finalization
                                          ? money(rec.remaining_amount)
                                          : 'Belum disetujui'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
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
                            <p class="font-medium">{{ file.description }}</p>
                            <a
                                v-if="can('evidence.download')"
                                class="sip-tuntas-link inline-flex min-h-11 items-center"
                                :href="'/evidence/' + file.id + '/download'"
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
                <h2>Verifikasi seluruh rekomendasi</h2>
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
    </Page>
</template>
