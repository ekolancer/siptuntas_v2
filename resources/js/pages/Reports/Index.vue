<script setup lang="ts">
import ActionTooltip from '@/components/shared/ActionTooltip.vue';
import FormInput from '@/components/shared/FormInput.vue';
import FormSelect from '@/components/shared/FormSelect.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';
import ReportPage from '@/components/shared/ReportPage.vue';
import Pagination from '@/components/shared/Pagination.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import HistoricalFindingImport from '@/components/reports/HistoricalFindingImport.vue';
import {
    ArrowDown,
    ArrowUp,
    ClipboardPlus,
    CloudDownload,
    CloudUpload,
    LoaderCircle,
    RotateCcw,
} from '@lucide/vue';
import type {
    FindingInput,
    Unit,
} from '@/components/findings/FindingFields.vue';
import { useAccess } from '@/composables/useAccess';
import { apiErrorMessage, redirectedToLogin } from '@/lib/apiError';
type Report = {
    public_id: string;
    id: number;
    title: string;
    source: string;
    report_date: string;
    audit_year: number | null;
    report_number?: string;
    lifecycle_status: string;
    findings_count?: number;
    recommendations_count?: number;
};
const props = defineProps<{
    reports: { data: Report[]; links: [] };
    filters: {
        source?: string;
        q?: string;
        unit?: string;
        status?: string;
        year?: string;
        date_order?: 'asc' | 'desc';
    };
    years: number[];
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
const activeExportId = ref<string>();
let exportTimer: ReturnType<typeof setTimeout> | undefined;
let exportRequest: AbortController | undefined;
let exportDeadline: ReturnType<typeof setTimeout> | undefined;
onUnmounted(() => {
    clearTimeout(exportTimer);
    clearTimeout(exportDeadline);
    clearTimeout(filterTimer);
    exportRequest?.abort();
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
function stopExport() {
    clearTimeout(exportTimer);
    clearTimeout(exportDeadline);
    exporting.value = false;
}

function startExportCheck() {
    const request = new AbortController();
    exportRequest = request;
    exporting.value = true;
    exportError.value = '';
    exportDeadline = setTimeout(() => {
        request.abort();
        stopExport();
        exportError.value = activeExportId.value
            ? 'Ekspor masih diproses. Periksa status ekspor ini kembali.'
            : 'Status permintaan belum diketahui. Periksa daftar ekspor sebelum mengajukan ulang.';
    }, 120000);
    return request.signal;
}

async function pollExport(id: string, signal: AbortSignal) {
    try {
        const response = await fetch(`/ekspor/${id}`, {
            headers: { Accept: 'application/json' },
            signal,
        });
        if (redirectedToLogin(response)) {
            exportError.value =
                'Sesi Anda berakhir. Masuk kembali, lalu periksa status ekspor.';
            stopExport();
            return;
        }
        if (!response.ok) {
            const fallback =
                response.status === 401 || response.status === 419
                    ? 'Sesi Anda berakhir. Masuk kembali, lalu periksa status ekspor.'
                    : response.status === 403
                      ? 'Anda tidak dapat memeriksa ekspor ini. Periksa akses dan daftar ekspor.'
                      : response.status === 429
                        ? 'Terlalu banyak pemeriksaan. Tunggu sebentar sebelum mencoba lagi.'
                        : 'Status ekspor belum dapat diperiksa. Coba periksa ekspor ini kembali.';
            exportError.value = await apiErrorMessage(response, fallback);
            stopExport();
            return;
        }
        const job = await response.json();
        if (signal.aborted) return;
        if (job.status === 'completed') {
            activeExportId.value = undefined;
            stopExport();
            downloadExport(id);
        } else if (job.status === 'failed') {
            activeExportId.value = undefined;
            stopExport();
            exportError.value =
                'Ekspor gagal diproses. Ajukan ekspor baru untuk mencoba kembali.';
        } else {
            exportTimer = setTimeout(() => void pollExport(id, signal), 1500);
        }
    } catch {
        if (signal.aborted) return;
        stopExport();
        exportError.value =
            'Status ekspor belum dapat diperiksa. Coba periksa ekspor ini kembali.';
    }
}
async function queueExport() {
    if (exporting.value) return;
    if (activeExportId.value) {
        await checkExistingExport();
        return;
    }
    const signal = startExportCheck();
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
            signal,
        });
        if (redirectedToLogin(response)) {
            exportError.value =
                'Sesi Anda berakhir. Masuk kembali, lalu periksa daftar ekspor sebelum mencoba lagi.';
            stopExport();
            return;
        }
        if (!response.ok) {
            const fallback =
                response.status === 401 || response.status === 419
                    ? 'Sesi Anda berakhir. Masuk kembali, lalu periksa daftar ekspor sebelum mencoba lagi.'
                    : response.status === 403
                      ? 'Anda tidak memiliki akses untuk mengantrekan ekspor.'
                      : response.status === 429
                        ? 'Terlalu banyak permintaan ekspor. Tunggu sebentar sebelum mencoba lagi.'
                        : 'Ekspor belum dapat diantrekan. Periksa filter dan coba lagi.';
            exportError.value = await apiErrorMessage(response, fallback, [
                'source',
                'q',
            ]);
            stopExport();
            return;
        }
        const job = await response.json();
        if (signal.aborted) return;
        activeExportId.value = job.public_id;
        await pollExport(job.public_id, signal);
    } catch {
        if (signal.aborted) return;
        stopExport();
        exportError.value =
            'Status permintaan belum dapat dipastikan. Periksa daftar ekspor sebelum mengajukan ulang.';
    }
}
async function checkExistingExport() {
    if (!activeExportId.value || exporting.value) return;
    await pollExport(activeExportId.value, startExportCheck());
}
const q = ref(props.filters.q ?? '');
const source = ref(props.filters.source ?? '');
const unit = ref(props.filters.unit ?? '');
const status = ref(props.filters.status ?? '');
const year = ref(props.filters.year ?? '');
const dateOrder = ref(props.filters.date_order ?? 'desc');
let filterTimer: ReturnType<typeof setTimeout> | undefined;
let filterRequest = 0;
function applyFilters() {
    const request = ++filterRequest;
    router.get(
        '/laporan',
        {
            q: q.value.trim(),
            source: source.value,
            unit: unit.value,
            status: status.value,
            year: year.value,
            date_order: dateOrder.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                if (request === filterRequest) filterTimer = undefined;
            },
        },
    );
}
function scheduleFilters() {
    if (filterTimer) clearTimeout(filterTimer);
    filterTimer = setTimeout(applyFilters, 300);
}
function resetFilters() {
    if (filterTimer) clearTimeout(filterTimer);
    q.value = '';
    unit.value = '';
    status.value = '';
    year.value = '';
    dateOrder.value = 'desc';
    applyFilters();
}
watch([q, unit, status, year, dateOrder], scheduleFilters);
const historicalImport = ref<InstanceType<typeof HistoricalFindingImport>>();
watch(
    () => props.filters,
    (filters) => {
        q.value = filters.q ?? '';
        unit.value = filters.unit ?? '';
        status.value = filters.status ?? '';
        year.value = filters.year ?? '';
        dateOrder.value = filters.date_order ?? 'desc';
    },
    { deep: true },
);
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
            <button
                v-if="activeExportId"
                type="button"
                class="ml-2 underline"
                :disabled="exporting"
                @click="checkExistingExport"
            >
                Periksa ekspor yang sama
            </button>
        </p>
        <HistoricalFindingImport
            v-if="can('reports.historical_import')"
            ref="historicalImport"
        />
        <p v-if="exporting" class="sip-tuntas-muted mb-4" role="status">
            Ekspor diproses di latar belakang dan akan terunduh otomatis. Tetap
            buka halaman ini.
        </p>
        <section
            class="sip-tuntas-section report-registry report-register-list"
        >
            <div class="report-register-heading">
                <div>
                    <h2>Daftar Laporan</h2>
                </div>
                <div class="sip-tuntas-actions report-register-actions">
                    <ActionTooltip
                        label="Catat laporan"
                        v-if="can('reports.create') && can('findings.create')"
                        ><button
                            type="button"
                            class="sip-tuntas-button report-action-icon"
                            aria-label="Tambah laporan"
                            @click="router.get('/laporan/tambah')"
                        >
                            <ClipboardPlus
                                :size="18"
                                aria-hidden="true"
                            /></button
                    ></ActionTooltip>
                    <ActionTooltip
                        label="Ekspor CSV"
                        v-if="can('reports.export')"
                        ><button
                            type="button"
                            class="sip-tuntas-button secondary report-action-icon"
                            aria-label="Ekspor CSV"
                            :disabled="exporting"
                            :aria-busy="exporting"
                            @click="queueExport"
                        >
                            <LoaderCircle
                                v-if="exporting"
                                :size="18"
                                class="motion-safe:animate-spin"
                                aria-hidden="true"
                            />
                            <CloudDownload
                                v-else
                                :size="18"
                                aria-hidden="true"
                            /></button
                    ></ActionTooltip>
                    <ActionTooltip
                        label="Impor data temuan"
                        v-if="can('reports.historical_import')"
                        ><button
                            type="button"
                            class="sip-tuntas-button secondary report-action-icon report-import-trigger"
                            aria-haspopup="dialog"
                            aria-label="Impor data temuan"
                            @click="historicalImport?.showModal()"
                        >
                            <CloudUpload
                                :size="18"
                                aria-hidden="true"
                            /></button
                    ></ActionTooltip>
                </div>
            </div>
            <form class="report-filter report-filter-toolbar" @submit.prevent>
                <div class="sip-tuntas-field report-filter-search">
                    <label for="search">Cari</label
                    ><FormInput
                        id="search"
                        v-model="q"
                        type="search"
                        placeholder="Judul atau nomor laporan"
                    />
                </div>
                <div class="sip-tuntas-field">
                    <label for="filter-year">Tahun Audit</label>
                    <FormSelect id="filter-year" v-model="year">
                        <option value="">Semua tahun</option>
                        <option
                            v-for="item in years"
                            :key="item"
                            :value="String(item)"
                        >
                            {{ item }}
                        </option>
                    </FormSelect>
                </div>
                <div class="sip-tuntas-field report-filter-unit">
                    <label for="filter-unit">Unit Kerja</label>
                    <FormSelect id="filter-unit" v-model="unit">
                        <option value="">Semua unit kerja</option>
                        <option
                            v-for="item in units"
                            :key="item.id"
                            :value="String(item.id)"
                        >
                            {{ item.name }}
                        </option>
                    </FormSelect>
                </div>
                <div class="sip-tuntas-field report-filter-status">
                    <label for="filter-status">Status</label>
                    <FormSelect id="filter-status" v-model="status">
                        <option value="">Semua status</option>
                        <option value="open">Terbuka</option>
                        <option value="closed">Ditutup</option>
                    </FormSelect>
                </div>
                <div class="report-filter-reset">
                    <button
                        type="button"
                        class="sip-tuntas-button secondary"
                        aria-label="Reset filter"
                        title="Reset filter"
                        @click="resetFilters"
                    >
                        <RotateCcw :size="18" aria-hidden="true" />
                    </button>
                </div>
            </form>
            <button
                class="report-date-sort report-mobile-sort"
                type="button"
                @click="dateOrder = dateOrder === 'asc' ? 'desc' : 'asc'"
            >
                Tahun Audit:
                {{ dateOrder === 'desc' ? 'terbaru dahulu' : 'terlama dahulu' }}
                <ArrowDown
                    v-if="dateOrder === 'desc'"
                    :size="14"
                    aria-hidden="true"
                /><ArrowUp v-else :size="14" aria-hidden="true" />
            </button>
            <div class="report-register-results">
                <span
                    >{{ reports.data.length }} dari
                    {{ summary.reports }} laporan ditampilkan</span
                ><span>Total mengikuti filter dan cakupan akses Anda</span>
            </div>
            <div
                class="sip-tuntas-table-wrap"
                role="region"
                aria-label="Register laporan"
            >
                <table class="sip-tuntas-table">
                    <caption class="sr-only">
                        Laporan dalam cakupan akses Anda
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Laporan</th>
                            <th scope="col">Sumber</th>
                            <th
                                scope="col"
                                :aria-sort="
                                    dateOrder === 'asc'
                                        ? 'ascending'
                                        : 'descending'
                                "
                            >
                                <button
                                    type="button"
                                    class="report-date-sort"
                                    :title="
                                        dateOrder === 'asc'
                                            ? 'Urutkan tahun audit terbaru dahulu'
                                            : 'Urutkan tahun audit terlama dahulu'
                                    "
                                    @click="
                                        dateOrder =
                                            dateOrder === 'asc' ? 'desc' : 'asc'
                                    "
                                >
                                    Tahun Audit
                                    <ArrowUp
                                        v-if="dateOrder === 'asc'"
                                        :size="14"
                                        aria-hidden="true"
                                    />
                                    <ArrowDown
                                        v-else
                                        :size="14"
                                        aria-hidden="true"
                                    />
                                </button>
                            </th>
                            <th scope="col">Status</th>
                            <th scope="col">Total Temuan</th>
                            <th scope="col">Total Saran</th>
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
                            <td data-label="Sumber">
                                <span class="report-source">{{
                                    report.source
                                }}</span>
                            </td>
                            <td data-label="Tahun Audit">
                                {{ report.audit_year ?? 'Belum diisi' }}
                            </td>
                            <td data-label="Status">
                                <StatusBadge
                                    :status="report.lifecycle_status"
                                    :label="
                                        report.lifecycle_status === 'closed'
                                            ? 'Ditutup'
                                            : 'Terbuka'
                                    "
                                />
                            </td>
                            <td
                                data-label="Total Temuan"
                                class="report-register-finding-count"
                            >
                                {{ report.findings_count ?? 0 }}
                            </td>
                            <td
                                data-label="Total Saran"
                                class="report-register-finding-count"
                            >
                                {{ report.recommendations_count ?? 0 }}
                            </td>
                        </tr>
                        <tr v-if="!reports.data.length">
                            <td colspan="6" class="sip-tuntas-empty">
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
.report-register-actions .report-action-icon {
    inline-size: var(--layout-control-height);
    padding-inline: 0;
}
.report-workspace
    .report-register-actions
    .report-import-trigger:not(:disabled):hover {
    background: var(--card);
    border-color: var(--input);
}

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
    grid-template-columns:
        minmax(0, 1.35fr) minmax(7rem, 0.6fr) minmax(0, 1fr)
        minmax(0, 0.8fr) auto;
    align-items: end;
    gap: 1rem;
    padding: 0.9rem 1rem;
    margin-bottom: 1rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.75rem;
    background: var(--background);
}
.report-register-list .report-filter .sip-tuntas-field {
    gap: 0.45rem;
}
.report-register-list .report-filter .sip-tuntas-field > label {
    color: var(--foreground);
    font-size: 0.8125rem;
    line-height: 1.25rem;
}
.report-register-list .report-filter :deep(input:not([type='checkbox'])),
.report-register-list .report-filter :deep(select) {
    box-sizing: border-box;
    width: 100%;
    min-width: 0;
    min-height: 2.75rem;
    border-radius: 0.625rem;
    background: var(--background);
}
.report-register-list .report-filter :deep([role='combobox']) {
    width: 100%;
    min-width: 0;
    min-height: 2.75rem;
    justify-content: space-between;
    border-radius: 0.625rem;
}
.report-register-list .report-filter-reset {
    display: flex;
    align-items: end;
}
.report-register-list .report-filter-reset > button {
    display: grid;
    width: 2.75rem;
    min-width: 2.75rem;
    height: 2.75rem;
    min-height: 2.75rem;
    flex: 0 0 2.75rem;
    place-items: center;
    padding: 0;
    border-radius: 0.625rem;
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
.report-register-list {
    container-type: inline-size;
}
.report-mobile-sort {
    display: none;
}
.report-register-list .sip-tuntas-table {
    width: 100%;
    min-width: 0;
    table-layout: fixed;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(1) {
    width: 44%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(2) {
    width: 9%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(3) {
    width: 12%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(4) {
    width: 15%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(5) {
    width: 10%;
}
.report-register-list .sip-tuntas-table :is(th, td):nth-child(6) {
    width: 10%;
}
.report-register-list .sip-tuntas-table :is(th, td) {
    min-width: 0;
    white-space: normal;
    overflow-wrap: anywhere;
    padding-inline: 0.625rem;
}
.report-register-list .sip-tuntas-table td:first-child {
    min-width: 0;
}
.report-register-list .sip-tuntas-table th {
    padding-block: 0.55rem;
    font-weight: 550;
    vertical-align: middle;
    line-height: 1.4;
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
.report-register-list .sip-tuntas-table :is(th, td):nth-child(n + 3) {
    text-align: center;
}
.report-date-sort {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.375rem;
    min-height: 2rem;
    cursor: pointer;
}
.report-date-sort:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
@media (max-width: 60rem) {
    .report-register-list .report-filter {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
    }
    .report-register-list .report-filter-search {
        grid-column: 1 / -1;
    }
    .report-register-list .report-filter-reset {
        justify-content: end;
    }
}
@media (max-width: 42rem) {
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
        grid-template-columns: minmax(0, 1fr);
        gap: 0.75rem;
        padding: 0.875rem;
    }
    .report-register-list .report-filter-search {
        grid-column: auto;
    }
    .report-register-list .report-filter-reset > button {
        width: 100%;
        min-width: 0;
    }
    .report-register-heading .report-register-actions {
        width: 100%;
    }
}

@container (max-width: 42rem) {
    .report-mobile-sort {
        display: inline-flex;
        margin-bottom: 0.75rem;
    }
    .report-register-list .sip-tuntas-table thead {
        display: none;
    }
    .report-register-list .sip-tuntas-table,
    .report-register-list .sip-tuntas-table tbody {
        display: block;
    }
    .report-register-list .sip-tuntas-table tbody tr {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 0.875rem;
        gap: 0.75rem 1rem;
        border-bottom: 1px solid var(--border-subtle);
    }
    .report-register-list .sip-tuntas-table tbody tr:last-child {
        border-bottom: 0;
    }
    .report-register-list .sip-tuntas-table :is(th, td):nth-child(n) {
        width: auto;
        min-width: 0;
        padding: 0;
        border: 0;
        text-align: left;
    }
    .report-register-list .sip-tuntas-table td:first-child,
    .report-register-list .sip-tuntas-table .sip-tuntas-empty {
        grid-column: 1 / -1;
    }
    .report-register-list .sip-tuntas-table td[data-label]::before {
        content: attr(data-label);
        display: block;
        margin-bottom: 0.25rem;
        color: var(--muted-foreground);
        font-size: 0.75rem;
        font-weight: 500;
    }
    .report-register-list .report-record-title {
        min-width: 0;
    }
}
</style>
