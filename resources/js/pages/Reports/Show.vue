<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FileUpload from '@/components/sip-tuntas/FileUpload.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Page from '@/components/sip-tuntas/Page.vue';
import FindingFields from '@/components/sip-tuntas/FindingFields.vue';
import StatusBadge from '@/components/sip-tuntas/StatusBadge.vue';
import type {
    FindingInput,
    Unit,
} from '@/components/sip-tuntas/FindingFields.vue';
import { useAccess, money, dateTime } from '@/composables/useAccess';
type Finding = {
    audited_unit_id: number;
    handling_unit_id: number;
    id: number;
    title: string;
    business_status: string;
    workflow_stage?: string;
    effective_baseline_amount: string | null;
    audited_unit?: { name: string };
    handling_unit?: { name: string };
    recommendations?: unknown[];
};
type Event = {
    id: number;
    action: string;
    reason: string;
    created_at: string;
    actor_id?: number;
};
const props = defineProps<{
    financialSummary?: {
        recognized: string;
        remaining: string;
        unfinalized: number;
    } | null;
    report: {
        id: number;
        title: string;
        source: string;
        report_date: string;
        report_number?: string;
        issuer?: string;
        lifecycle_status: string;
        lock_version: number;
        findings: Finding[];
        lifecycle_events?: Event[];
    };
    covers_report: boolean;
    eligible: boolean | null;
    all_complete: boolean;
    statement_current: boolean;
    statements: {
        id: number;
        uploaded_at: string;
        uploaded_by: number;
        invalidated_at: string | null;
        original_name: string;
        is_current: boolean;
    }[];
    units: Unit[];
}>();
const { can } = useAccess();
const stageNames: Record<string, string> = {
    awaiting_evidence: 'Menunggu bukti PIC',
    awaiting_verification: 'Menunggu Verifikator',
    awaiting_validation: 'Menunggu validasi Admin',
    verifier_revision: 'Perbaikan Verifikator',
    pic_revision: 'Perbaikan PIC',
    completed: 'Selesai',
};
const statement = useForm({
    lock_version: props.report.lock_version,
    statement: null as File | null,
});
function uploadStatement() {
    statement.lock_version = props.report.lock_version;
    statement.post(`/reports/${props.report.id}/statement`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => statement.reset(),
    });
}
const showNew = ref(false);
const showCorrection = ref(false);
const operation = ref<'close' | 'reopen'>('close');
const dialog = ref<HTMLDialogElement>();
const finding = useForm<FindingInput & { lock_version: number }>({
    lock_version: props.report.lock_version,
    title: '',
    description: '',
    audited_unit_id: '',
    handling_unit_id: '',
    initial_amount: '',
    recommendations: [{ content: '', kind: 'financial', amount: '' }],
});
const lifecycle = useForm({
    lock_version: props.report.lock_version,
    reason: '',
    affected_finding_ids: [] as number[],
});
const correction = useForm({
    lock_version: props.report.lock_version,
    title: props.report.title,
    report_date: props.report.report_date.slice(0, 10),
    report_number: props.report.report_number ?? '',
    issuer: props.report.issuer ?? '',
    reason: '',
});
function openAction(value: 'close' | 'reopen') {
    operation.value = value;
    lifecycle.reset();
    lifecycle.reason = '';
    lifecycle.affected_finding_ids = [];
    lifecycle.clearErrors();
    lifecycle.lock_version = props.report.lock_version;
    dialog.value?.showModal();
}
function submitAction() {
    lifecycle.post(`/reports/${props.report.id}/${operation.value}`, {
        preserveScroll: true,
        onSuccess: () => dialog.value?.close(),
    });
}
</script>
<template>
    <Page
        :title="report.title"
        :description="`${report.source} · ${report.report_number || 'Nomor belum dicatat'} · ${report.report_date.slice(0, 10)}`"
        :errors="{
            ...finding.errors,
            ...lifecycle.errors,
            ...correction.errors,
            ...statement.errors,
        }"
        ><template #actions
            ><Link href="/reports" class="sip-tuntas-button secondary"
                >Daftar laporan</Link
            ><button
                v-if="
                    can('reports.correct') &&
                    covers_report &&
                    report.lifecycle_status === 'open'
                "
                class="sip-tuntas-button secondary"
                @click="showCorrection = !showCorrection"
            >
                Koreksi laporan</button
            ><button
                v-if="
                    can('reports.close') &&
                    covers_report &&
                    report.lifecycle_status === 'open'
                "
                class="sip-tuntas-button"
                :disabled="!eligible"
                @click="openAction('close')"
            >
                Tutup laporan</button
            ><button
                v-if="
                    can('reports.reopen') &&
                    covers_report &&
                    report.lifecycle_status === 'closed'
                "
                class="sip-tuntas-button"
                @click="openAction('reopen')"
            >
                Buka kembali
            </button></template
        >
        <div class="sip-tuntas-notice">
            <strong>{{
                report.lifecycle_status === 'closed'
                    ? 'Laporan ditutup. Perubahan bisnis terkunci.'
                    : eligible
                      ? 'Seluruh temuan memenuhi syarat penutupan.'
                      : 'Laporan masih terbuka.'
            }}</strong>
            <p v-if="!covers_report" class="mt-1">
                Rincian dan angka di halaman ini terbatas pada cakupan penugasan
                Anda. Penutupan memerlukan cakupan seluruh laporan.
            </p>
            <p
                v-else-if="!eligible && report.lifecycle_status === 'open'"
                class="mt-1"
            >
                Penutupan tersedia setelah seluruh saran pada seluruh temuan
                memperoleh SS yang disetujui Admin dan surat Pernyataan Tuntas
                dari IRTAMA tersedia serta berlaku.
            </p>
        </div>
        <section
            v-if="
                covers_report &&
                (can('reports.statement_view') ||
                    can('reports.statement_upload'))
            "
            class="sip-tuntas-section"
        >
            <h2>Surat Pernyataan Tuntas</h2>
            <p class="sip-tuntas-muted mb-4">
                IRTAMA mengunggah surat setelah seluruh rekomendasi memperoleh
                SS yang disetujui Admin. Surat baru diperlukan setelah laporan
                dibuka kembali atau kondisi penyelesaian berubah.
            </p>
            <p class="sip-tuntas-notice">
                {{
                    statement_current
                        ? 'Surat yang berlaku tersedia.'
                        : 'Belum ada surat yang berlaku untuk penutupan ini.'
                }}
            </p>
            <ul
                v-if="can('reports.statement_view') && statements?.length"
                class="mt-4"
            >
                <li
                    v-for="letter in statements"
                    :key="letter.id"
                    class="sip-tuntas-item"
                >
                    <a
                        class="sip-tuntas-link inline-flex min-h-11 items-center"
                        :href="`/reports/${report.id}/statements/${letter.id}/download`"
                        >{{ letter.original_name }}</a
                    >
                    <p class="sip-tuntas-muted">
                        {{ dateTime(letter.uploaded_at) }} ·
                        {{
                            letter.is_current
                                ? 'Berlaku'
                                : 'Riwayat, tidak berlaku untuk penutupan'
                        }}
                    </p>
                </li>
            </ul>
            <form
                v-if="
                    can('reports.statement_upload') &&
                    report.lifecycle_status === 'open' &&
                    all_complete
                "
                class="mt-4"
                @submit.prevent="uploadStatement"
            >
                <div class="sip-tuntas-field">
                    <label for="completion-statement"
                        >Pernyataan Tuntas (PDF, maksimal 10 MiB)</label
                    ><FileUpload
                        id="completion-statement"
                        accept="application/pdf,.pdf"
                        required
                        @change="
                            statement.statement =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                </div>
                <button
                    type="submit"
                    class="sip-tuntas-button mt-4"
                    :disabled="statement.processing || !statement.statement"
                >
                    {{
                        statement.processing
                            ? 'Mengunggah…'
                            : 'Unggah Pernyataan Tuntas'
                    }}
                </button>
                <p
                    v-if="statement.progress"
                    class="sip-tuntas-muted mt-2"
                    aria-live="polite"
                >
                    Unggahan {{ statement.progress.percentage }}%
                </p>
            </form>
            <p
                v-else-if="
                    can('reports.statement_upload') &&
                    report.lifecycle_status === 'open' &&
                    !all_complete
                "
                class="sip-tuntas-muted mt-4"
            >
                Unggah tersedia setelah seluruh temuan selesai dengan SS yang
                berlaku.
            </p>
        </section>
        <section v-if="financialSummary" class="sip-tuntas-section">
            <h2>Rekap keuangan dalam cakupan Anda</h2>
            <dl class="sip-tuntas-definition">
                <div>
                    <dt>Nilai diakui final berlaku</dt>
                    <dd>{{ money(financialSummary.recognized) }}</dd>
                </div>
                <div>
                    <dt>Sisa dari final berlaku</dt>
                    <dd>{{ money(financialSummary.remaining) }}</dd>
                </div>
                <div>
                    <dt>Temuan belum final</dt>
                    <dd>{{ financialSummary.unfinalized }}</dd>
                </div>
            </dl>
            <p class="sip-tuntas-muted mt-4">
                Bagian belum final ditampilkan terpisah. Rekap hanya menghitung
                temuan yang dapat Anda akses.
            </p>
        </section>
        <section v-if="showCorrection" class="sip-tuntas-section">
            <h2>Koreksi metadata laporan</h2>
            <form
                @submit.prevent="
                    correction.lock_version = report.lock_version;
                    correction.post('/reports/' + report.id + '/correct', {
                        onSuccess: () => (showCorrection = false),
                    });
                "
            >
                <div class="sip-tuntas-form-grid">
                    <div class="sip-tuntas-field wide">
                        <label for="correct-title">Judul laporan</label
                        ><FormInput
                            id="correct-title"
                            v-model="correction.title"
                            required
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="correct-date">Tanggal laporan</label
                        ><FormInput
                            id="correct-date"
                            v-model="correction.report_date"
                            type="date"
                            required
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="correct-number">Nomor laporan</label
                        ><FormInput
                            id="correct-number"
                            v-model="correction.report_number"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="correct-issuer">Penerbit</label
                        ><FormInput
                            id="correct-issuer"
                            v-model="correction.issuer"
                        />
                    </div>
                    <div class="sip-tuntas-field wide">
                        <label for="correct-reason">Alasan koreksi</label
                        ><FormTextarea
                            id="correct-reason"
                            v-model="correction.reason"
                            required
                            maxlength="2000"
                        />
                    </div>
                </div>
                <button
                    class="sip-tuntas-button mt-4"
                    :disabled="correction.processing"
                >
                    Simpan koreksi
                </button>
            </form>
        </section>
        <section class="sip-tuntas-section">
            <div class="sip-tuntas-heading">
                <div>
                    <h2>Temuan dalam laporan</h2>
                    <p class="sip-tuntas-muted">
                        Setiap temuan dapat diselesaikan tanpa menunggu temuan
                        lainnya.
                    </p>
                </div>
                <button
                    v-if="
                        can('findings.create') &&
                        report.lifecycle_status === 'open'
                    "
                    class="sip-tuntas-button"
                    @click="showNew = !showNew"
                >
                    {{ showNew ? 'Tutup formulir' : 'Tambah temuan' }}
                </button>
            </div>
            <form
                v-if="showNew"
                class="mb-6"
                @submit.prevent="
                    finding.lock_version = report.lock_version;
                    finding.post('/reports/' + report.id + '/findings', {
                        onSuccess: () => {
                            showNew = false;
                            finding.reset();
                        },
                    });
                "
            >
                <FindingFields
                    v-model="finding"
                    :units="units"
                    prefix="add-finding-"
                /><button
                    class="sip-tuntas-button mt-4"
                    :disabled="finding.processing"
                >
                    Simpan temuan
                </button>
            </form>
            <div class="sip-tuntas-table-wrap">
                <table class="sip-tuntas-table">
                    <thead>
                        <tr>
                            <th>Temuan</th>
                            <th>Unit diperiksa</th>
                            <th>Penanggung jawab</th>
                            <th>Nilai acuan</th>
                            <th>Status Rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in report.findings" :key="item.id">
                            <td>
                                <Link
                                    class="sip-tuntas-link"
                                    :href="'/findings/' + item.id"
                                    >{{ item.title }}</Link
                                >
                                <p class="sip-tuntas-muted mt-1">
                                    {{ item.recommendations?.length ?? 0 }}
                                    rekomendasi
                                </p>
                                <p
                                    v-if="item.workflow_stage"
                                    class="sip-tuntas-muted mt-1"
                                >
                                    {{
                                        stageNames[item.workflow_stage] ??
                                        item.workflow_stage
                                    }}
                                </p>
                            </td>
                            <td>
                                {{
                                    item.audited_unit?.name ??
                                    units.find(
                                        (u) =>
                                            u.id ===
                                            Number(item.audited_unit_id),
                                    )?.name ??
                                    'Belum tersedia'
                                }}
                            </td>
                            <td>
                                {{
                                    item.handling_unit?.name ??
                                    units.find(
                                        (u) =>
                                            u.id ===
                                            Number(item.handling_unit_id),
                                    )?.name ??
                                    'Belum tersedia'
                                }}
                            </td>
                            <td>{{ money(item.effective_baseline_amount) }}</td>
                            <td>
                                <StatusBadge :status="item.business_status" />
                            </td>
                        </tr>
                        <tr v-if="!report.findings.length">
                            <td colspan="5" class="sip-tuntas-empty">
                                Tidak ada temuan yang dapat ditampilkan dalam
                                cakupan Anda.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <section
            v-if="report.lifecycle_events?.length"
            class="sip-tuntas-section"
        >
            <h2>Riwayat penutupan laporan</h2>
            <ol>
                <li
                    v-for="event in report.lifecycle_events"
                    :key="event.id"
                    class="sip-tuntas-item"
                >
                    <strong>{{
                        event.action === 'closed'
                            ? 'Ditutup'
                            : event.action === 'reopened'
                              ? 'Dibuka kembali'
                              : event.action
                    }}</strong>
                    <p class="sip-tuntas-muted">
                        {{ dateTime(event.created_at) }}
                    </p>
                    <p class="mt-1">{{ event.reason }}</p>
                </li>
            </ol>
        </section>
        <dialog ref="dialog" class="sip-tuntas-dialog">
            <h2>
                {{
                    operation === 'close'
                        ? 'Tutup laporan'
                        : 'Buka kembali laporan'
                }}
            </h2>
            <p class="sip-tuntas-muted mb-4">
                {{
                    operation === 'close'
                        ? 'Seluruh perubahan bisnis akan dikunci. Sistem memeriksa ulang seluruh temuan dan Pernyataan Tuntas saat penyimpanan.'
                        : 'Pilih temuan terdampak. Penilaiannya perlu diulang, sedangkan hasil temuan lainnya dipertahankan. Pernyataan Tuntas baru wajib diunggah sebelum penutupan berikutnya.'
                }}
            </p>
            <form @submit.prevent="submitAction">
                <fieldset v-if="operation === 'reopen'" class="mb-4">
                    <legend class="sip-tuntas-label">Temuan terdampak</legend>
                    <label
                        v-for="item in report.findings"
                        :key="item.id"
                        class="sip-tuntas-check"
                        ><FormInput
                            v-model="lifecycle.affected_finding_ids"
                            type="checkbox"
                            :value="item.id"
                        />{{ item.title }}</label
                    >
                </fieldset>
                <div class="sip-tuntas-field">
                    <label for="lifecycle-reason"
                        >Alasan
                        {{
                            operation === 'close'
                                ? 'penutupan'
                                : 'pembukaan kembali'
                        }}</label
                    ><FormTextarea
                        id="lifecycle-reason"
                        v-model="lifecycle.reason"
                        required
                        maxlength="2000"
                    />
                </div>
                <p
                    v-for="(error, key) in lifecycle.errors"
                    :key="key"
                    class="mt-2 text-sm text-destructive"
                >
                    {{ error }}
                </p>
                <div class="sip-tuntas-actions mt-5">
                    <button
                        class="sip-tuntas-button"
                        :disabled="
                            lifecycle.processing ||
                            (operation === 'reopen' &&
                                !lifecycle.affected_finding_ids.length)
                        "
                    >
                        Konfirmasi
                        {{
                            operation === 'close' ? 'penutupan' : 'pembukaan'
                        }}</button
                    ><button
                        type="button"
                        class="sip-tuntas-button secondary"
                        @click="dialog?.close()"
                    >
                        Batal
                    </button>
                </div>
            </form>
        </dialog>
    </Page>
</template>
