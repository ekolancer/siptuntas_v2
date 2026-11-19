<script setup lang="ts">
import ActionTooltip from '@/components/sip-tuntas/ActionTooltip.vue';
import PermanentDeleteButton from '@/components/sip-tuntas/PermanentDeleteButton.vue';
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FileUpload from '@/components/sip-tuntas/FileUpload.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ClipboardPen, ListPlus, LockKeyhole, LockKeyholeOpen, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import ReportPage from '@/components/sip-tuntas/ReportPage.vue';
import FindingFields from '@/components/sip-tuntas/FindingFields.vue';
import StatusBadge from '@/components/sip-tuntas/StatusBadge.vue';
import type {
    FindingInput,
    Unit,
} from '@/components/sip-tuntas/FindingFields.vue';
import { useAccess, money } from '@/composables/useAccess';
type Finding = {
    public_id: string;
    audited_unit_id: number;
    handling_unit_id: number;
    id: number;
    title: string;
    business_status: string;
    historically_complete: boolean;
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
    actor_name?: string | null;
};
const props = defineProps<{
    financialSummary?: {
        recognized: string;
        remaining: string;
        unfinalized: number;
    } | null;
    report: {
        public_id: string;
        id: number;
        title: string;
        source: string;
        report_date: string;
        report_number?: string;
        issuer?: string;
        lifecycle_status: string;
        historical_import: { cutoff_date: string; imported_at: string; source_report_id: string; source_metadata: { source_report_id: string; note: string }[] } | null;
        lock_version: number;
        findings: Finding[];
        lifecycle_events?: Event[];
    };
    covers_report: boolean;
    eligible: boolean | null;
    all_complete: boolean;
    statement_current: boolean;
    historical_closure: boolean;
    statements: {
        public_id: string;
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
const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'Asia/Jakarta',
});
const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
    timeZone: 'Asia/Jakarta',
});
function reportDate(value: string, withTime = false) {
    // Database timestamps without an offset are stored in UTC.
    const normalized = /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(\.\d+)?$/.test(value)
        ? value.replace(' ', 'T') + 'Z'
        : value;
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) return 'Belum tersedia';
    const formatted = dateFormatter.format(date);
    return withTime ? `${formatted} · ${timeFormatter.format(date).replace(':', '.')} WIB` : formatted;
}
const historicalNote = computed(() => {
    const historical = props.report.historical_import;
    return historical?.source_metadata.find(
        (item) => item.source_report_id === historical.source_report_id,
    )?.note;
});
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
    statement.post(`/laporan/${props.report.public_id}/surat-pernyataan`, {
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
    lifecycle.post(`/laporan/${props.report.public_id}/${operation.value}`, {
        preserveScroll: true,
        onSuccess: () => dialog.value?.close(),
    });
}
</script>
<template>
    <ReportPage
        :title="report.title"
        header-surface
        footer-actions
        hide-reference
        back-href="/laporan"
        back-label="Register laporan"
        :description="`${report.source} · ${report.report_number || 'Nomor belum dicatat'} · ${reportDate(report.report_date)}`"
        :errors="{
            ...finding.errors,
            ...lifecycle.errors,
            ...correction.errors,
            ...statement.errors,
        }"
        ><template #actions>
            <PermanentDeleteButton
                v-if="can('reports.delete') && covers_report"
                icon-only
                :url="'/laporan/' + report.public_id"
                :title="report.title"
                :version="report.lock_version"
                impact="Laporan beserta seluruh temuan, saran, bukti, penilaian, validasi, dan surat Pernyataan Tuntas akan dihapus."
            />
            <ActionTooltip label="Koreksi laporan" v-if="
                    can('reports.correct') &&
                    covers_report &&
                    report.lifecycle_status === 'open'
                "><button
                type="button"
                class="sip-tuntas-button secondary report-action-icon"
                aria-label="Koreksi laporan"

                :aria-expanded="showCorrection"
                aria-controls="report-correction"
                @click="showCorrection = !showCorrection"
            >
                <ClipboardPen :size="18" aria-hidden="true" /></button
            ></ActionTooltip><ActionTooltip label="Tutup laporan" v-if="
                    can('reports.close') &&
                    covers_report &&
                    report.lifecycle_status === 'open'
                "><button
                type="button"
                class="sip-tuntas-button report-action-icon"
                aria-label="Tutup laporan"

                aria-haspopup="dialog"
                :disabled="!eligible"
                @click="openAction('close')"
            >
                <LockKeyhole :size="18" aria-hidden="true" /></button
            ></ActionTooltip><button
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
        <section
            v-if="
                covers_report &&
                (can('reports.statement_view') ||
                    can('reports.statement_upload'))
            "
            class="sip-tuntas-section"
        >
            <h2>Surat Pernyataan Tuntas</h2>
            <p class="sip-tuntas-notice">
                {{
                    statement_current
                        ? 'Surat yang berlaku tersedia.'
                        : historical_closure
                          ? 'Seluruh temuan selesai berdasarkan data historis. Surat Pernyataan Tuntas tidak diperlukan.'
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
                        :href="`/laporan/${report.public_id}/surat-pernyataan/${letter.public_id}/unduh`"
                        >{{ letter.original_name }}</a
                    >
                    <p class="sip-tuntas-muted">
                        {{ reportDate(letter.uploaded_at, true) }} ·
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
                    all_complete && !historical_closure
                "
                class="mt-4"
                @submit.prevent="uploadStatement"
            >
                <div class="sip-tuntas-field">
                    <label for="completion-statement"
                        >Pernyataan Tuntas (PDF, maksimal 10 MiB)</label
                    ><FileUpload
                        id="completion-statement"
                        accept=".pdf"
                        :max-mi-b="10"
                        :files="statement.statement ? [statement.statement] : []"
                        :busy="statement.processing"
                        :progress="statement.progress?.percentage"
                        :error="statement.errors.statement || statement.errors.lock_version"
                        :status="statement.recentlySuccessful && !statement.statement ? 'Pernyataan Tuntas berhasil diunggah.' : undefined"
                        @update:files="statement.clearErrors(); statement.statement = $event[0] ?? null"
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
        <section
            v-if="financialSummary"
            class="sip-tuntas-section report-financial report-financial-panel"
            aria-labelledby="report-financial-title"
        >
            <div class="report-panel-heading">
                <div>
                    <h2 id="report-financial-title">
                        Ringkasan Keuangan dalam Cakupan Tugas
                    </h2>
                </div>
            </div>
            <dl class="report-financial-data">
                <div>
                    <dt>Nilai Sesuai Saran</dt>
                    <dd>
                        {{ money(financialSummary.recognized)
                        }}<small>Total nilai yang sudah sesuai saran</small>
                    </dd>
                </div>
                <div>
                    <dt>Nilai Belum Sesuai Saran</dt>
                    <dd>
                        {{ money(financialSummary.remaining)
                        }}<small>Total nilai yang belum sesuai saran</small>
                    </dd>
                </div>
                <div>
                    <dt>Temuan belum final</dt>
                    <dd>
                        {{ financialSummary.unfinalized
                        }}<small>Memerlukan keputusan final</small>
                    </dd>
                </div>
            </dl>
        </section>
        <section
            class="sip-tuntas-section report-identity"
            aria-labelledby="report-identity-title"
        >
            <div class="report-panel-heading">
                <div>
                    <h2 id="report-identity-title">Informasi Pemeriksaan</h2>
                </div>
                <StatusBadge
                    :status="report.lifecycle_status"
                    :label="
                        report.lifecycle_status === 'closed'
                            ? 'Ditutup'
                            : 'Terbuka'
                    "
                />
            </div>
            <p v-if="!covers_report" class="sip-tuntas-muted mb-4">
                Rincian dan nilai terbatas pada cakupan penugasan Anda.
                Penutupan memerlukan cakupan seluruh laporan.
            </p>
            <dl
                class="report-identity-data"
                :class="{ 'report-identity-data--historical': report.historical_import }"
            >
                <div>
                    <dt>Sumber</dt>
                    <dd>
                        <span class="report-source-mark">{{
                            report.source
                        }}</span>
                    </dd>
                </div>
                <div>
                    <dt>Nomor Laporan</dt>
                    <dd>
                        {{ report.report_number || 'Belum dicatat' }}
                    </dd>
                </div>
                <div>
                    <dt>Tanggal Laporan</dt>
                    <dd><time :datetime="report.report_date">{{ reportDate(report.report_date) }}</time></dd>
                </div>
                <div>
                    <dt>Penerbit</dt>
                    <dd>{{ report.issuer || 'Belum dicatat' }}</dd>
                </div>
                <div v-if="report.historical_import">
                    <dt>Tanggal CutOff</dt>
                    <dd>
                        <time class="report-source-mark" :datetime="report.historical_import.cutoff_date">
                            {{ reportDate(report.historical_import.cutoff_date) }}
                        </time>
                    </dd>
                </div>
            </dl>
            <p v-if="historicalNote" class="sip-tuntas-muted mt-3">
                {{ historicalNote }}
            </p>
        </section>
        <section
            v-if="showCorrection"
            id="report-correction"
            class="sip-tuntas-section"
        >
            <h2>Koreksi metadata laporan</h2>
            <form
                @submit.prevent="
                    correction.lock_version = report.lock_version;
                    correction.post('/laporan/' + report.public_id + '/correct', {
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
        <section
            class="sip-tuntas-section report-registry report-followup"
            aria-labelledby="report-findings-title"
        >
            <div class="report-panel-heading">
                <div>
                    <h2 id="report-findings-title">List Temuan</h2>
                    <p class="sip-tuntas-muted">
                        Setiap temuan dapat diselesaikan tanpa menunggu temuan
                        lainnya.
                    </p>
                </div>
                <ActionTooltip :label="showNew ? 'Tutup formulir' : 'Tambah temuan'" v-if="
                        can('findings.create') &&
                        report.lifecycle_status === 'open'
                    "><button
                    type="button"
                    class="sip-tuntas-button report-action-icon"
                    :aria-label="showNew ? 'Tutup formulir' : 'Tambah temuan'"

                    :aria-expanded="showNew"
                    aria-controls="report-new-finding"
                    @click="showNew = !showNew"
                >
                    <X v-if="showNew" :size="18" aria-hidden="true" />
                    <ListPlus v-else :size="18" aria-hidden="true" />
                </button></ActionTooltip>
            </div>
            <form
                v-if="showNew"
                id="report-new-finding"
                class="mb-6"
                @submit.prevent="
                    finding.lock_version = report.lock_version;
                    finding.post('/laporan/' + report.public_id + '/temuan', {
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
            <div class="report-findings-list">
                <article
                    v-for="(item, index) in report.findings"
                    :key="item.id"
                    class="report-finding-record"
                >
                    <div class="report-record-heading">
                        <div class="report-record-identity">
                            <span class="report-record-number">{{
                                String(index + 1).padStart(2, '0')
                            }}</span>
                            <div>
                                <Link
                                    class="sip-tuntas-link report-record-title"
                                    :href="'/temuan/' + item.public_id"
                                    ><span>{{ item.title }}</span
                                    ><span
                                        class="report-record-arrow"
                                        aria-hidden="true"
                                        >→</span
                                    ></Link
                                >
                                <p class="sip-tuntas-muted mt-1">
                                    {{ item.recommendations?.length ?? 0 }}
                                    rekomendasi<span v-if="item.workflow_stage">
                                        ·
                                        {{
                                            item.historically_complete ? 'Selesai berdasarkan data historis' : stageNames[item.workflow_stage] ??
                                            item.workflow_stage
                                        }}</span
                                    >
                                </p>
                            </div>
                        </div>
                        <StatusBadge
                            :status="item.business_status"
                        />
                    </div>
                    <dl class="report-record-details">
                        <div>
                            <dt>Unit diperiksa</dt>
                            <dd>
                                {{
                                    item.audited_unit?.name ??
                                    units.find(
                                        (u) =>
                                            u.id ===
                                            Number(item.audited_unit_id),
                                    )?.name ??
                                    'Belum tersedia'
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt>Penanggung jawab</dt>
                            <dd>
                                {{
                                    item.handling_unit?.name ??
                                    units.find(
                                        (u) =>
                                            u.id ===
                                            Number(item.handling_unit_id),
                                    )?.name ??
                                    'Belum tersedia'
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt>Nilai acuan</dt>
                            <dd class="report-record-amount">
                                {{ money(item.effective_baseline_amount) }}
                            </dd>
                        </div>
                    </dl>
                </article>
                <p v-if="!report.findings.length" class="report-empty">
                    <strong>Belum ada temuan yang dapat ditampilkan.</strong
                    >Daftar mengikuti cakupan akses Anda.
                </p>
            </div>
        </section>
        <section
            v-if="report.lifecycle_events?.length"
            class="sip-tuntas-section report-lifecycle"
            aria-labelledby="report-lifecycle-title"
        >
            <div class="report-lifecycle-heading">
                <h2 id="report-lifecycle-title">Riwayat penutupan laporan</h2>
                <span class="sip-tuntas-muted">Terbaru di atas</span>
            </div>
            <ol aria-label="Riwayat perubahan status laporan, dari terbaru">
                <li
                    v-for="event in report.lifecycle_events"
                    :key="event.id"
                    class="report-lifecycle-event"
                >
                    <span class="report-lifecycle-marker" :data-action="event.action" aria-hidden="true">
                        <LockKeyhole v-if="event.action === 'closed'" :size="16" />
                        <LockKeyholeOpen v-else :size="16" />
                    </span>
                    <div class="report-lifecycle-content">
                        <div class="report-lifecycle-event-heading">
                            <h3>{{
                                event.action === 'closed'
                                    ? 'Laporan ditutup'
                                    : event.action === 'reopened'
                                      ? 'Laporan dibuka kembali'
                                      : event.action
                            }}</h3>
                            <time :datetime="event.created_at">{{ reportDate(event.created_at, true) }}</time>
                        </div>
                        <p class="report-lifecycle-actor">Oleh {{ event.actor_name || 'Akun tidak tersedia' }}</p>
                        <dl class="report-lifecycle-reason">
                            <dt>Alasan {{ event.action === 'closed' ? 'penutupan' : 'pembukaan kembali' }}</dt>
                            <dd>{{ event.reason || 'Alasan tidak tersedia.' }}</dd>
                        </dl>
                    </div>
                </li>
            </ol>
        </section>
        <dialog
            ref="dialog"
            class="sip-tuntas-dialog"
            aria-labelledby="lifecycle-title"
            aria-describedby="lifecycle-description"
        >
            <h2 id="lifecycle-title">
                {{
                    operation === 'close'
                        ? 'Tutup laporan'
                        : 'Buka kembali laporan'
                }}
            </h2>
            <p id="lifecycle-description" class="sip-tuntas-muted mb-4">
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
    </ReportPage>
</template>

<style scoped>
.report-panel-heading {
    display: flex;
    flex-wrap: wrap;
    align-items: start;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 1rem;
}
.report-lifecycle-heading,
.report-lifecycle-event-heading {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.25rem 1rem;
}
.report-lifecycle-heading {
    margin-bottom: 0.75rem;
}
.report-lifecycle-heading h2 {
    margin-bottom: 0;
}
.report-lifecycle-heading > span,
.report-lifecycle-event-heading time,
.report-lifecycle-actor {
    font-size: var(--type-caption);
    color: var(--muted-foreground);
}
.report-lifecycle-event {
    position: relative;
    display: grid;
    grid-template-columns: 2rem minmax(0, 1fr);
    gap: 0.75rem;
    padding-bottom: 1rem;
}
.report-lifecycle-event:last-child {
    padding-bottom: 0;
}
.report-lifecycle-event:not(:last-child)::before {
    content: '';
    position: absolute;
    inset-inline-start: calc(1rem - 0.5px);
    inset-block: 2rem 0;
    width: 1px;
    background: var(--border);
}
.report-lifecycle-marker {
    display: grid;
    place-items: center;
    width: 2rem;
    height: 2rem;
    border: 1px solid var(--border-accent);
    border-radius: 50%;
    background: var(--surface-selected);
    color: var(--link);
}
.report-lifecycle-marker[data-action='closed'] {
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
}
.report-lifecycle-content {
    min-width: 0;
    padding-top: 0.25rem;
}
.report-lifecycle-event-heading h3 {
    margin: 0;
    font-size: var(--type-body);
}
.report-lifecycle-event-heading time {
    font-variant-numeric: tabular-nums;
}
.report-lifecycle-reason {
    margin-top: 0.5rem;
    padding: 0.625rem 0.75rem;
    background: var(--surface-subtle);
    border-radius: var(--layout-control-radius);
}
.report-lifecycle-reason dt {
    margin-bottom: 0.25rem;
    color: var(--muted-foreground);
    font-size: var(--type-caption);
}
.report-lifecycle-reason dd {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.report-panel-heading h2 {
    margin-bottom: 0.375rem;
}
.report-identity-data {
    display: grid;
    grid-template-columns:
        minmax(5rem, 0.6fr) minmax(0, 1.4fr) minmax(0, 1fr)
        minmax(0, 1.2fr);
    border-top: 1px solid var(--border-subtle);
    padding-top: 1rem;
    gap: 1rem;
}
.report-identity-data--historical {
    grid-template-columns:
        minmax(5rem, 0.6fr) minmax(0, 1.4fr) minmax(0, 1fr)
        minmax(0, 1.2fr) minmax(6rem, 1fr);
}
.report-followup .sip-tuntas-badge[data-status='BTL'] {
    color: var(--destructive-foreground);
    background: var(--destructive-surface);
    border-color: var(--destructive-border);
}
.report-identity-data > div {
    min-width: 0;
}
.report-identity-data dt,
.report-financial-data dt {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    margin-bottom: 0.375rem;
}
.report-identity-data dd {
    font-size: 0.9375rem;
    font-weight: 550;
    overflow-wrap: anywhere;
}
.report-source-mark {
    display: inline-flex;
    align-items: center;
    min-height: 2rem;
    padding: 0.25rem 0.625rem;
    border: 1px solid var(--border-subtle);
    border-radius: var(--layout-control-radius);
    background: var(--muted);
    color: var(--link);
    font-size: 0.8125rem;
    font-weight: 650;
}
.report-financial-data {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) minmax(10rem, 0.65fr);
    border: 1px solid var(--border-subtle);
    border-radius: 0.625rem;
    overflow: hidden;
}
.report-financial-data > div {
    min-width: 0;
    padding: 1rem;
}
.report-financial-data > div + div {
    border-left: 1px solid var(--border-subtle);
}
.report-financial-data > div:first-child {
    background: var(--surface-selected);
}
.report-financial-data dd {
    font-size: clamp(1.5rem, 2.5vw, 2.25rem) !important;
    line-height: 1.2;
    letter-spacing: -0.045em;
    font-weight: 550;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.report-financial-data small {
    font-weight: 400;
    letter-spacing: normal;
    line-height: 1.5;
    display: block;
    margin-top: 0.625rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.report-followup .report-count {
    margin-left: 0.5rem;
    vertical-align: middle;
    letter-spacing: normal;
}
.report-followup .report-findings-list {
    display: grid;
    gap: 0.75rem;
}
.report-followup .report-finding-record {
    padding: 1rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.625rem;
    transition: border-color 150ms;
}
.report-followup .report-finding-record:focus-within {
    border-color: var(--link);
}
.report-followup .report-record-number {
    display: grid;
    place-items: center;
    flex: 0 0 2rem;
    height: 2rem;
    padding: 0;
    border-radius: 0.375rem;
    background: var(--muted);
    color: var(--link);
    font-weight: 650;
}
.report-followup .report-record-title {
    display: inline-flex;
    align-items: baseline;
    gap: 0.75rem;
    min-height: 2.75rem;
    margin-block: -0.375rem;
    padding-block: 0.375rem;
    color: var(--foreground);
    text-decoration: none;
    font-size: 1rem;
}
.report-followup .report-record-title:hover {
    color: var(--link);
}
.report-record-arrow {
    flex-shrink: 0;
    color: var(--link);
}
.report-followup .report-record-details {
    margin-top: 0.875rem;
    padding-top: 0.875rem;
    border-top: 1px solid var(--border-subtle);
}
.report-followup .report-record-details dd {
    font-size: 0.875rem;
}
.report-followup .report-record-amount {
    font-weight: 650;
}
@media (max-width: 60rem) {
    .report-identity-data {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .report-financial-data {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .report-financial-data > div:last-child {
        grid-column: 1 / -1;
        border-left: 0;
        border-top: 1px solid var(--border-subtle);
    }
}
@media (max-width: 42rem) {
    .report-identity-data {
        gap: 0.875rem;
    }
    .report-financial-data {
        grid-template-columns: minmax(0, 1fr);
    }
    .report-financial-data > div {
        padding: 1rem;
    }
    .report-financial-data > div + div {
        border-left: 0;
        border-top: 1px solid var(--border-subtle);
    }
    .report-followup .report-finding-record {
        padding: 1rem;
    }
    .report-followup .report-count {
        margin-left: 0;
    }
}
@media (prefers-reduced-motion: reduce) {
    .report-followup .report-finding-record {
        transition: none;
    }
}
</style>
