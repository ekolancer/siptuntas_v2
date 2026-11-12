<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';
import ReportPage from '@/components/sip-tuntas/ReportPage.vue';
import WorkspaceDialog from '@/components/sip-tuntas/WorkspaceDialog.vue';
import Pagination from '@/components/sip-tuntas/Pagination.vue';
import FindingFields from '@/components/sip-tuntas/FindingFields.vue';
import StatusBadge from '@/components/sip-tuntas/StatusBadge.vue';
import type {
    FindingInput,
    Unit,
} from '@/components/sip-tuntas/FindingFields.vue';
import { useAccess } from '@/composables/useAccess';
type Report = {
    public_id: string;
    id: number;
    title: string;
    source: string;
    report_date: string;
    report_number?: string;
    lifecycle_status: string;
    findings_count?: number;
};
const props = defineProps<{
    reports: { data: Report[]; links: [] };
    filters: { source?: string; q?: string };
    units: Unit[];
    summary: {
        reports: number;
        findings: number;
        recommendations: number;
        open_reports: number;
    };
}>();
const { can } = useAccess();
const sourceScope = computed(() => props.filters.source ?? '');
const exporting = ref(false);
const exportError = ref('');
let exportTimer: ReturnType<typeof setTimeout> | undefined;
const exportRequest = new AbortController();
onUnmounted(() => {
    clearTimeout(exportTimer);
    exportRequest.abort();
});
function downloadExport(id: string) {
    const link = document.createElement('a');
    link.href = `/ekspor/${id}/unduh`;
    link.download = 'sip-tuntas-laporan.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();
    exporting.value = false;
}
async function pollExport(id: string) {
    try {
        const response = await fetch(`/ekspor/${id}`, {
            headers: { Accept: 'application/json' },
            signal: exportRequest.signal,
        });
        if (!response.ok) throw new Error('status');
        const job = await response.json();
        if (job.status === 'completed') {
            downloadExport(id);
        } else if (job.status === 'failed') {
            throw new Error('failed');
        } else {
            exportTimer = setTimeout(() => void pollExport(id), 1500);
        }
    } catch {
        if (exportRequest.signal.aborted) return;
        exporting.value = false;
        exportError.value =
            'Ekspor belum berhasil diunduh. Silakan coba kembali.';
    }
}
async function queueExport() {
    if (exporting.value) return;
    exporting.value = true;
    exportError.value = '';
    try {
        const token =
            document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
                ?.slice('XSRF-TOKEN='.length) ?? '';
        const response = await fetch('/ekspor', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(token),
            },
            body: JSON.stringify({ source: source.value, q: q.value }),
            signal: exportRequest.signal,
        });
        if (!response.ok) throw new Error('queue');
        const job = await response.json();
        await pollExport(job.public_id);
    } catch {
        if (exportRequest.signal.aborted) return;
        exporting.value = false;
        exportError.value =
            'Ekspor tidak dapat dimulai. Muat ulang halaman dan coba kembali.';
    }
}
const q = ref(props.filters.q ?? '');
const source = ref(props.filters.source ?? '');
const createDialog = ref<InstanceType<typeof WorkspaceDialog>>();
const blankFinding = (): FindingInput => ({
    title: '',
    description: '',
    audited_unit_id: '',
    handling_unit_id: '',
    recommendations: [{ content: '', kind: 'financial', amount: '' }],
});
const form = useForm({
    source: sourceScope.value || 'APIP',
    report_date: '',
    title: '',
    report_number: '',
    issuer: '',
    audit_year: '',
    report_link: '',
    assignment_link: '',
    findings: [blankFinding()],
});
watch(sourceScope, (value) => {
    if (value) form.source = value;
});
function search() {
    router.get(
        '/laporan',
        { q: q.value, source: source.value },
        { preserveState: true, replace: true },
    );
}
function submit() {
    form.post('/laporan', {
        onSuccess: () => {
            createDialog.value?.close();
            form.reset();
            form.source = sourceScope.value || 'APIP';
        },
    });
}
</script>
<template>
    <ReportPage
        title="Daftar Laporan dan Temuan"
        description="Telusuri hasil pemeriksaan, pantau temuan, dan kelola tindak lanjut dalam cakupan Anda."
        hide-context
        header-surface
    >
        <dl
            class="report-summary report-summary-four report-register-summary"
            aria-label="Total sesuai filter dan cakupan akses"
        >
            <div>
                <dt>Total Laporan</dt>
                <dd>{{ summary.reports }}</dd>
            </div>
            <div>
                <dt>Total Temuan</dt>
                <dd>{{ summary.findings }}</dd>
            </div>
            <div>
                <dt>Total Saran</dt>
                <dd>{{ summary.recommendations }}</dd>
            </div>
            <div>
                <dt>Total Laporan Terbuka</dt>
                <dd>{{ summary.open_reports }}</dd>
            </div>
        </dl>
        <p v-if="exportError" class="sip-tuntas-notice danger" role="alert">
            {{ exportError }}
        </p>
        <p v-if="exporting" class="sip-tuntas-muted mb-4" role="status">
            Ekspor diproses di latar belakang dan akan terunduh otomatis. Tetap
            buka halaman ini.
        </p>
        <WorkspaceDialog
            ref="createDialog"
            title="Catat laporan"
            :show-close="!form.processing"
        >
            <div
                v-if="Object.keys(form.errors).length"
                class="sip-tuntas-notice danger mb-4"
                role="alert"
                tabindex="-1"
            >
                <strong>Periksa kembali data laporan.</strong>
                <ul>
                    <li v-for="(error, key) in form.errors" :key="key">
                        {{ error }}
                    </li>
                </ul>
            </div>
            <form @submit.prevent="submit">
                <div class="sip-tuntas-form-grid">
                    <div class="sip-tuntas-field">
                        <label for="source">Sumber pemeriksaan</label
                        ><FormSelect
                            v-if="!sourceScope"
                            id="source"
                            v-model="form.source"
                        >
                            <option>APIP</option>
                            <option>BPK</option>
                            <option>BPKP</option>
                        </FormSelect>
                        <div v-else class="sip-tuntas-readonly-field">
                            {{ sourceScope }}
                        </div>
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="report-date">Tanggal laporan</label
                        ><FormInput
                            id="report-date"
                            v-model="form.report_date"
                            type="date"
                            required
                        />
                    </div>
                    <div class="sip-tuntas-field wide">
                        <label for="report-title">Judul laporan</label
                        ><FormInput
                            id="report-title"
                            v-model="form.title"
                            required
                            maxlength="500"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="report-number">Nomor laporan</label
                        ><FormInput
                            id="report-number"
                            v-model="form.report_number"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="issuer">Penerbit</label
                        ><FormInput id="issuer" v-model="form.issuer" />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="audit-year">Tahun audit</label
                        ><FormInput
                            id="audit-year"
                            v-model="form.audit_year"
                            type="number"
                            min="1900"
                            max="2200"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="report-link">Tautan LHP</label
                        ><FormInput
                            id="report-link"
                            v-model="form.report_link"
                            type="url"
                        />
                    </div>
                    <div class="sip-tuntas-field wide">
                        <label for="assignment-link">Tautan surat tugas</label
                        ><FormInput
                            id="assignment-link"
                            v-model="form.assignment_link"
                            type="url"
                        />
                    </div>
                </div>
                <section
                    v-for="(finding, index) in form.findings"
                    :key="index"
                    class="sip-tuntas-item"
                >
                    <div class="sip-tuntas-heading">
                        <h3>Temuan {{ index + 1 }}</h3>
                        <button
                            v-if="form.findings.length > 1"
                            type="button"
                            class="sip-tuntas-button secondary"
                            @click="form.findings.splice(index, 1)"
                        >
                            Hapus temuan
                        </button>
                    </div>
                    <FindingFields
                        v-model="form.findings[index]"
                        :units="units"
                        :prefix="'new-' + index + '-'"
                    />
                </section>
                <div class="sip-tuntas-actions mt-6">
                    <button
                        type="button"
                        class="sip-tuntas-button secondary"
                        @click="form.findings.push(blankFinding())"
                    >
                        Tambah temuan</button
                    ><button
                        type="button"
                        class="sip-tuntas-button secondary"
                        :disabled="form.processing"
                        @click="createDialog?.close()"
                    >
                        Batal</button
                    ><button
                        class="sip-tuntas-button"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? 'Menyimpan…'
                                : 'Simpan laporan dan temuan'
                        }}
                    </button>
                </div>
            </form>
        </WorkspaceDialog>
        <section
            class="sip-tuntas-section report-registry report-register-list"
        >
            <div class="report-register-heading">
                <div>
                    <h2>Daftar Laporan</h2>
                </div>
                <div class="sip-tuntas-actions report-register-actions">
                    <button
                        v-if="can('reports.create') && can('findings.create')"
                        class="sip-tuntas-button"
                        aria-haspopup="dialog"
                        @click="createDialog?.showModal()"
                    >
                        Catat laporan</button
                    ><button
                        v-if="can('reports.export')"
                        class="sip-tuntas-button secondary"
                        :disabled="exporting"
                        @click="queueExport"
                    >
                        {{ exporting ? 'Menyiapkan unduhan…' : 'Ekspor CSV' }}
                    </button>
                </div>
            </div>
            <form class="report-filter" @submit.prevent="search">
                <div class="sip-tuntas-field">
                    <label for="search">Cari judul atau nomor laporan</label
                    ><FormInput
                        id="search"
                        v-model="q"
                        type="search"
                        placeholder="Judul atau nomor laporan…"
                    />
                </div>
                <div class="sip-tuntas-field">
                    <label for="filter-source">Sumber</label>
                    <div class="sip-tuntas-actions">
                        <FormSelect
                            id="filter-source"
                            v-model="source"
                            class="min-w-0 flex-1"
                        >
                            <option value="">Semua sumber</option>
                            <option>APIP</option>
                            <option>BPK</option>
                            <option>BPKP</option></FormSelect
                        ><button class="sip-tuntas-button secondary">
                            Terapkan
                        </button>
                    </div>
                </div>
            </form>
            <div class="report-register-results">
                <span
                    >{{ reports.data.length }} dari
                    {{ summary.reports }} laporan ditampilkan</span
                ><span>Total mengikuti filter dan cakupan akses Anda</span>
            </div>
            <div
                class="sip-tuntas-table-wrap"
                tabindex="0"
                role="region"
                aria-label="Register laporan, gulir untuk melihat seluruh kolom"
            >
                <table class="sip-tuntas-table">
                    <caption class="sr-only">
                        Laporan dalam cakupan akses Anda
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Laporan</th>
                            <th scope="col">Sumber</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Status</th>
                            <th scope="col">Temuan terlihat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="report in reports.data" :key="report.id">
                            <td>
                                <Link
                                    :href="'/laporan/' + report.public_id"
                                    class="sip-tuntas-link report-record-title"
                                    ><span>{{ report.title }}</span
                                    ><span
                                        class="report-register-arrow"
                                        aria-hidden="true"
                                        >→</span
                                    ></Link
                                >
                                <p class="sip-tuntas-muted mt-1">
                                    {{
                                        report.report_number ||
                                        'Nomor belum dicatat'
                                    }}
                                </p>
                            </td>
                            <td>
                                <span class="report-source">{{
                                    report.source
                                }}</span>
                            </td>
                            <td>{{ report.report_date.slice(0, 10) }}</td>
                            <td>
                                <StatusBadge
                                    :status="report.lifecycle_status"
                                    :label="
                                        report.lifecycle_status === 'closed'
                                            ? 'Ditutup'
                                            : 'Terbuka'
                                    "
                                />
                            </td>
                            <td class="report-register-finding-count">
                                {{ report.findings_count ?? 0 }}
                            </td>
                        </tr>
                        <tr v-if="!reports.data.length">
                            <td colspan="5" class="sip-tuntas-empty">
                                Belum ada laporan yang sesuai pencarian dan
                                cakupan akses Anda.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="reports.links" />
        </section>
    </ReportPage>
</template>

<style scoped>
.report-register-summary {
    gap: var(--layout-section-gap);
    border: 0;
    background: transparent;
}
.report-register-summary > div {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    grid-template-rows: auto 1fr;
    align-items: end;
    min-height: 4.5rem;
    padding: 0.55rem 0.75rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.75rem;
    background: var(--card);
    box-shadow: 0 1px 0 var(--shadow-soft);
    overflow: hidden;
}
.report-register-summary > div::before {
    content: '';
    position: absolute;
    inset: 0 auto 0 0;
    width: 0.2rem;
    background: var(--border-accent);
}
.report-register-summary > div:first-child {
    background: var(--surface-selected);
    border-color: var(--surface-selected);
}
.report-register-summary > div:first-child::before {
    background: var(--primary);
}
.report-register-summary > div:last-child {
    border: 1px solid var(--border-subtle);
}
.report-register-summary dt {
    grid-column: 1 / -1;
    line-height: 1.5;
    min-height: 0;
    font-size: 0.75rem;
    font-weight: 550;
    letter-spacing: 0.045em;
    text-transform: uppercase;
}
.report-register-summary dd {
    margin-top: 0.2rem;
    font-size: clamp(1.5rem, 2vw, 1.875rem);
    font-weight: 550;
    line-height: 1;
    letter-spacing: -0.06em;
}
.report-register-summary > div:last-child dt::before {
    content: '';
    display: inline-block;
    width: 0.375rem;
    height: 0.375rem;
    background: var(--primary);
    border-radius: 50%;
    margin-right: 0.5rem;
    vertical-align: middle;
}
.report-register-heading {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: start;
    gap: 1rem 2rem;
    margin-bottom: 0.75rem;
}
.report-register-heading .report-register-actions {
    margin: 0;
}
.report-register-list .report-filter {
    grid-template-columns: minmax(0, 1.6fr) minmax(16rem, 1fr);
    border: 1px solid var(--border-subtle);
    padding: 0.625rem 0.75rem;
    border-radius: 0.625rem;
    gap: 0.75rem;
    background: var(--background);
}
.report-register-results {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 0.5rem 1rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
    margin-bottom: 0.75rem;
}
.report-register-list .sip-tuntas-table-wrap {
    border: 1px solid var(--border-subtle);
    border-radius: 0.625rem;
}
.report-register-list .sip-tuntas-table {
    table-layout: fixed;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(1) {
    width: 48%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(2) {
    width: 12%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(3) {
    width: 15%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(4) {
    width: 13%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(5) {
    width: 12%;
}
.report-register-list .sip-tuntas-table th {
    padding-block: 0.55rem;
    font-weight: 550;
}
.report-register-list .sip-tuntas-table td {
    padding-block: 0.625rem;
    vertical-align: middle;
}
.report-register-list .report-record-title {
    display: inline-flex;
    align-items: baseline;
    gap: 0.75rem;
    color: var(--foreground);
    min-height: var(--layout-control-height);
    padding-block: 0.375rem;
    margin-block: -0.375rem;
    font-size: 0.875rem;
    text-decoration: none;
}
.report-register-list .report-record-title:hover {
    color: var(--link);
}
.report-register-arrow {
    color: var(--link);
    flex-shrink: 0;
}
.report-register-list .report-source {
    display: inline-flex;
    padding: 0.25rem 0.625rem;
    border-left: 2px solid var(--primary);
    background: var(--muted);
    border-radius: 0 0.25rem 0.25rem 0;
}
.report-register-list .report-register-finding-count {
    font-size: 1.125rem;
    font-weight: 550;
    font-variant-numeric: tabular-nums;
}
@media (max-width: 60rem) {
    .report-register-list .report-filter {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 42rem) {
    .report-register-list .sip-tuntas-table {
        min-width: 48rem;
        table-layout: auto;
    }
    .report-register-summary {
        gap: 0.625rem;
    }
    .report-register-summary > div {
        min-height: 4.25rem;
        padding: 0.5rem 0.625rem;
    }
    .report-register-summary dt {
        font-size: 0.75rem;
    }
    .report-register-summary > div:nth-child(2) {
        border-inline-end: 1px solid var(--border-subtle);
    }
    .report-register-list .report-filter {
        padding: 0.875rem;
    }
    .report-register-heading .report-register-actions {
        width: 100%;
    }
}
</style>
