<script setup lang="ts">
import { vDashboardMotion } from '@/directives/dashboardMotion';
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ReportPage from '@/components/shared/ReportPage.vue';
import ActionButton from '@/components/shared/ActionButton.vue';
import FormSelect from '@/components/shared/FormSelect.vue';
import DashboardPicOverview from '@/components/dashboard/DashboardPicOverview.vue';
import DashboardStatusWidget from '@/components/dashboard/DashboardStatusWidget.vue';
import DashboardQueueChart from '@/components/dashboard/DashboardQueueChart.vue';
import DashboardAgeChart from '@/components/dashboard/DashboardAgeChart.vue';
import DashboardEselonOverview from '@/components/dashboard/DashboardEselonOverview.vue';
import DashboardUnitChart from '@/components/dashboard/DashboardUnitChart.vue';
import { money } from '@/composables/useAccess';

type Status = 'SS' | 'BSS' | 'BTL';
type Recap = {
    findings: number;
    recommendations: number;
    amount: string;
    statuses: Record<Status, { count: number; amount: string }>;
};
const props = withDefaults(
    defineProps<{
        recap?: {
            asOf: string | null;
            available: boolean;
            sourceNote?: string | null;
            sources?: { global: string; units: string } | null;
            queuesAvailable?: boolean;
            agesAvailable?: boolean;
        };
        accessPending?: boolean;
        scope?: string;
        eselon1Unit?: { id: number; name: string | null } | null;
        analytics?: {
            rows: (Recap & { year: number | null })[];
            totals: Recap;
        };
        filters?: { year: string; source: string; unit: string };
        filterOptions?: {
            years: number[];
            sources: string[];
            units: { id: number; name: string }[];
        };
        globalAnalytics?: {
            units: (Recap & {
                unit_id: number;
                unit: string;
                findings: number;
                completed_percent: number;
                unfinished: number;
            })[];
            queues: Record<string, number>;
            ageBuckets: { name: string; range: string; value: number }[];
            sla?: Record<string, number>;
        } | null;
        unitAnalytics?:
            | (Recap & {
                  unit_id: number;
                  unit: string;
                  findings: number;
                  completed_percent: number;
                  unfinished: number;
              })[]
            | null;
        unitAgeBuckets?:
            | { name: string; range: string; value: number }[]
            | null;
        slaSettings?: Record<string, string | number> | null;
        picAnalytics?: {
            unit: string | null;
            queues: Record<string, number>;
            sla?: Record<string, number>;
            items: {
                finding_id: number;
                recommendation_id: number;
                report_number: string | null;
                source: string;
                stage: string;
                group: string;
                sla_days?: number;
                days_remaining?: number;
                sla_status?: string;
            }[];
        } | null;
    }>(),
    { accessPending: false },
);
const recapPending = computed(() => !!props.recap && !props.recap.available);
const recapPeriod = computed(() => {
    const years = (props.analytics?.rows ?? [])
        .map((row) => row.year)
        .filter((year): year is number => year !== null)
        .sort((a, b) => a - b);
    if (!years.length || recapPending.value) return 'Belum tersedia';
    return years[0] === years[years.length - 1]
        ? String(years[0])
        : `${years[0]}–${years[years.length - 1]}`;
});
const emptyFilters = { year: '', source: '', unit: '' };
const selection = ref({ ...emptyFilters, ...props.filters });
watch(
    () => props.filters,
    (value) => {
        selection.value = { ...emptyFilters, ...value };
    },
);
const busy = ref(false);
const filterError = ref('');
const statuses: Status[] = ['SS', 'BSS', 'BTL'];
const labels = {
    SS: 'Sesuai Saran',
    BSS: 'Belum Sesuai Saran',
    BTL: 'Belum Ditindaklanjuti',
};
const stageLabels: Record<string, string> = {
    awaiting_evidence: 'Belum diajukan',
    pic_revision: 'Perlu perbaikan oleh PIC',
    awaiting_verification: 'Menunggu pemeriksaan verifikator',
    awaiting_validation: 'Menunggu validasi admin',
    verifier_revision: 'Antrean pemeriksaan ulang',
};
const queueTotal = computed(() =>
    Object.values(props.globalAnalytics?.queues ?? {}).reduce(
        (sum, count) => sum + count,
        0,
    ),
);
const total = computed(() => props.analytics?.totals.recommendations ?? 0);
const sortedGlobalUnits = computed(() =>
    [...(props.globalAnalytics?.units ?? [])].sort(
        (a, b) => b.recommendations - a.recommendations,
    ),
);
const chartNumber = new Intl.NumberFormat('id-ID');
const percentage = (count: number) =>
    new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(
        total.value ? (count / total.value) * 100 : 0,
    );
const isEselon1 = computed(() => props.scope === 'audited_eselon1');
const isEselon2 = computed(() => props.scope === 'audited_eselon2');
const isAuditedUnit = computed(() => isEselon1.value || isEselon2.value);
const hasFilters = computed(() => Object.values(selection.value).some(Boolean));
const allOption = 'all';

function changeFilter(field: keyof typeof emptyFilters, value: string) {
    selection.value[field] = value === allOption ? '' : value;
    apply();
}

function resetFilters() {
    selection.value = { ...emptyFilters };
    apply();
}

function apply() {
    filterError.value = '';
    router.get(
        '/dasbor',
        isEselon2.value ? { ...selection.value, unit: '' } : selection.value,
        {
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                busy.value = true;
            },
            onFinish: () => {
                busy.value = false;
            },
            onError: () => {
                selection.value = { ...emptyFilters, ...props.filters };
                filterError.value =
                    'Filter tidak dapat diterapkan. Periksa pilihan Anda lalu coba kembali.';
            },
        },
    );
}
</script>

<template>
    <ReportPage
        :title="
            recap
                ? 'Dashboard Rekapitulasi'
                : scope === 'global'
                  ? 'Dashboard Eksekutif'
                  : 'Dashboard Ringkasan'
        "
        :description="
            recap
                ? 'Rekapitulasi global hasil pemeriksaan dan tindak lanjut dari pencatatan manual.'
                : isEselon1
                  ? `Ringkasan hasil pemeriksaan dan tindak lanjut untuk ${eselon1Unit?.name ?? 'unit Anda'}.`
                  : isEselon2
                    ? `Pemantauan tindak lanjut hasil pemeriksaan untuk ${picAnalytics?.unit ?? 'unit Anda'}.`
                    : 'Ringkasan hasil pemeriksaan, rekomendasi, dan progres tindak lanjut.'
        "
        hide-context
    >
        <template v-if="recap" #actions>
            <Link href="/dasbor" class="recap-back">Kembali ke dashboard</Link>
        </template>
        <section
            v-if="recap"
            class="recap-context"
            aria-labelledby="recap-context-title"
        >
            <header class="recap-context-heading">
                <div>
                    <h2 id="recap-context-title">Data rekapitulasi manual</h2>
                    <p>
                        {{
                            recapPending
                                ? 'Data sedang disiapkan untuk ditampilkan pada dashboard ini.'
                                : 'Hasil pemeriksaan dan tindak lanjut yang dihimpun sebelum penggunaan aplikasi.'
                        }}
                    </p>
                </div>
                <span class="recap-data-type">Data statis</span>
            </header>
            <dl class="recap-metadata">
                <div>
                    <dt>Ringkasan global &amp; tahunan</dt>
                    <dd>
                        {{ recap.sources?.global ?? 'Sumber belum ditetapkan' }}
                    </dd>
                </div>
                <div>
                    <dt>Grafik per unit kerja</dt>
                    <dd>
                        {{ recap.sources?.units ?? 'Sumber belum ditetapkan' }}
                    </dd>
                </div>
                <div>
                    <dt>Tahun audit</dt>
                    <dd>{{ recapPeriod }}</dd>
                </div>
                <div>
                    <dt>Posisi data</dt>
                    <dd>{{ recap.asOf ?? 'Belum ditetapkan' }}</dd>
                </div>
            </dl>
            <footer class="recap-context-footer">
                <p>
                    Angka mengikuti dokumen rekapitulasi dan tidak diperbarui
                    otomatis dari aktivitas aplikasi.
                </p>
                <p v-if="recap.sourceNote" class="recap-source-note">
                    {{ recap.sourceNote }}
                </p>
            </footer>
        </section>
        <section v-if="accessPending" class="dashboard-panel dashboard-empty">
            <h2>Penugasan akses belum tersedia</h2>
            <p>
                Hubungi pengelola akses untuk menetapkan peran dan cakupan
                penugasan akun Anda.
            </p>
        </section>
        <template v-else-if="analytics && filterOptions">
            <div
                v-if="!recap"
                class="dashboard-filters dashboard-panel"
                :class="{
                    'dashboard-eselon-filters': isAuditedUnit,
                    'dashboard-pic-filters': isEselon2,
                }"
                role="group"
                aria-label="Filter dashboard"
                :aria-busy="busy"
            >
                <div class="dashboard-filter-field">
                    <label for="dashboard-year">Tahun audit</label>
                    <FormSelect
                        id="dashboard-year"
                        :model-value="selection.year || allOption"
                        :disabled="busy"
                        @update:model-value="changeFilter('year', $event)"
                    >
                        <option :value="allOption">Semua tahun</option>
                        <option
                            v-for="year in filterOptions.years"
                            :key="year"
                            :value="String(year)"
                        >
                            {{ year }}
                        </option>
                    </FormSelect>
                </div>
                <div class="dashboard-filter-field">
                    <label for="dashboard-source">Sumber</label>
                    <FormSelect
                        id="dashboard-source"
                        :model-value="selection.source || allOption"
                        :disabled="busy"
                        @update:model-value="changeFilter('source', $event)"
                    >
                        <option :value="allOption">Semua sumber</option>
                        <option
                            v-for="source in filterOptions.sources"
                            :key="source"
                            :value="source"
                        >
                            {{ source }}
                        </option>
                    </FormSelect>
                </div>
                <div
                    v-if="!isEselon2"
                    class="dashboard-filter-field dashboard-filter-unit"
                >
                    <label for="dashboard-unit">Unit Eselon 1</label>
                    <FormSelect
                        id="dashboard-unit"
                        :model-value="
                            filterOptions.units.some(
                                (unit) => String(unit.id) === selection.unit,
                            )
                                ? selection.unit
                                : allOption
                        "
                        :disabled="busy"
                        @update:model-value="changeFilter('unit', $event)"
                    >
                        <option :value="allOption">
                            Semua unit dalam cakupan
                        </option>
                        <option
                            v-for="unit in filterOptions.units"
                            :key="unit.id"
                            :value="String(unit.id)"
                        >
                            {{ unit.name }}
                        </option>
                    </FormSelect>
                </div>
                <ActionButton
                    class="dashboard-filter-reset"
                    type="button"
                    variant="secondary"
                    :disabled="busy || !hasFilters"
                    @click="resetFilters"
                >
                    Reset filter
                </ActionButton>
            </div>
            <p class="sr-only" role="status">
                {{ busy ? 'Memperbarui dashboard…' : '' }}
            </p>
            <p v-if="filterError" class="sip-tuntas-notice danger" role="alert">
                {{ filterError }}
            </p>
            <dl
                class="dashboard-summary"
                :class="{ 'dashboard-summary-unit': isAuditedUnit }"
                :aria-label="
                    recap
                        ? 'Ringkasan rekapitulasi manual'
                        : 'Ringkasan sesuai filter'
                "
            >
                <div>
                    <dt>Total Temuan</dt>
                    <dd v-dashboard-motion="analytics.totals.findings">
                        {{ recapPending ? '—' : analytics.totals.findings }}
                    </dd>
                    <small>{{
                        recap
                            ? 'Rekapitulasi seluruh unit'
                            : 'Dalam cakupan terpilih'
                    }}</small>
                </div>
                <div>
                    <dt>Total Saran</dt>
                    <dd v-dashboard-motion="total">
                        {{ recapPending ? '—' : total }}
                    </dd>
                    <small>Keuangan dan nonkeuangan</small>
                </div>
                <div v-if="!isAuditedUnit">
                    <dt>Total Nilai Acuan Saran</dt>
                    <dd
                        v-dashboard-motion="analytics.totals.amount"
                        class="dashboard-summary-money"
                    >
                        {{
                            recapPending ? '—' : money(analytics.totals.amount)
                        }}
                    </dd>
                    <small>Nilai acuan berlaku</small>
                </div>
                <div class="dashboard-summary-completed">
                    <dt>Persentase Saran Berstatus SS</dt>
                    <dd
                        v-dashboard-motion="
                            percentage(analytics.totals.statuses.SS.count)
                        "
                    >
                        {{
                            recapPending
                                ? '—'
                                : percentage(
                                      analytics.totals.statuses.SS.count,
                                  )
                        }}<span v-if="!recapPending">%</span>
                    </dd>
                    <small v-if="recapPending">Data belum tersedia</small>
                    <small v-else
                        >{{ analytics.totals.statuses.SS.count }} dari
                        {{ total }} saran</small
                    >
                </div>
                <div v-if="isEselon2">
                    <dt>Total Nilai Acuan Saran</dt>
                    <dd
                        v-dashboard-motion="analytics.totals.amount"
                        class="dashboard-summary-money"
                    >
                        {{ money(analytics.totals.amount) }}
                    </dd>
                </div>
                <div v-if="isEselon1">
                    <dt>Saran Belum Selesai</dt>
                    <dd
                        v-dashboard-motion="
                            total - analytics.totals.statuses.SS.count
                        "
                    >
                        {{ total - analytics.totals.statuses.SS.count }}
                    </dd>
                    <small>Jumlah saran yang belum selesai</small>
                </div>
            </dl>
            <DashboardEselonOverview
                v-if="isEselon1"
                :recommendations="total"
                :status-counts="analytics.totals.statuses"
                :rows="unitAnalytics ?? []"
                :ages="unitAgeBuckets ?? []"
                :busy="busy"
                :selected-unit="filters?.unit ?? ''"
                :parent-id="eselon1Unit?.id"
            />
            <div
                v-if="scope === 'global'"
                class="dashboard-charts"
                :aria-busy="busy"
            >
                <DashboardStatusWidget
                    v-if="!recapPending"
                    title="Distribusi Saran Per Status"
                    mode="count"
                    :items="statuses.map((s) => analytics!.totals.statuses[s])"
                />
                <section v-else class="dashboard-chart-panel">
                    <header><h2>Distribusi Saran Per Status</h2></header>
                    <p class="recap-empty">Data belum tersedia</p>
                </section>
                <DashboardStatusWidget
                    v-if="!recapPending"
                    title="Nilai Acuan Saran Per Status"
                    mode="amount"
                    :items="statuses.map((s) => analytics!.totals.statuses[s])"
                />
                <section v-else class="dashboard-chart-panel">
                    <header><h2>Nilai Acuan Saran Per Status</h2></header>
                    <p class="recap-empty">Data belum tersedia</p>
                </section>
            </div>
            <DashboardPicOverview
                v-if="isEselon2 && picAnalytics"
                :queues="picAnalytics.queues"
                :items="picAnalytics.items"
                :stage-labels="stageLabels"
                :counts="
                    statuses.map(
                        (status) => analytics!.totals.statuses[status].count,
                    )
                "
                :aria-busy="busy"
            />
            <section
                v-if="scope === 'global' && globalAnalytics"
                class="dashboard-global-overview"
            >
                <div class="dashboard-global-grid">
                    <section
                        v-if="!recap"
                        class="dashboard-chart-panel dashboard-queue-panel"
                    >
                        <header>
                            <h2>Antrean Saran Per Tahap</h2>
                        </header>
                        <DashboardQueueChart
                            :values="globalAnalytics.queues"
                            :labels="stageLabels"
                        />
                    </section>
                    <section
                        v-if="!recap"
                        class="dashboard-chart-panel dashboard-age-panel"
                    >
                        <header>
                            <h2>Distribusi Saran Menurut Sisa Waktu</h2>
                        </header>
                        <p>
                            Penyelesaian saran dihitung berdasarkan hari
                            kalender
                        </p>
                        <DashboardAgeChart
                            :values="globalAnalytics.ageBuckets"
                        />
                    </section>
                    <section class="dashboard-chart-panel dashboard-comparison">
                        <header>
                            <h2>
                                {{
                                    filters?.unit
                                        ? 'Status Saran Pada Unit Terpilih'
                                        : 'Status Saran Per Unit Kerja'
                                }}
                            </h2>
                        </header>
                        <p v-if="recapPending" class="recap-empty">
                            Data belum tersedia
                        </p>
                        <DashboardUnitChart
                            v-else
                            :rows="sortedGlobalUnits"
                            :labels="labels"
                            :filters="filters"
                        />
                    </section>
                </div>
            </section>
            <section
                v-if="!isAuditedUnit"
                class="dashboard-panel dashboard-recap"
            >
                <header>
                    <div>
                        <h2>Rekap Temuan Dan Saran Per Tahun Audit</h2>
                    </div>
                </header>
                <p v-if="recapPending" class="recap-empty">
                    Data belum tersedia
                </p>
                <div
                    v-else
                    class="dashboard-table-scroll"
                    tabindex="0"
                    role="region"
                    aria-label="Rekapitulasi per tahun audit, gulir untuk melihat seluruh kolom"
                >
                    <table>
                        <caption class="sr-only">
                            Jumlah temuan, saran, dan nilai saran per tahun
                            audit dan status
                        </caption>
                        <thead>
                            <tr>
                                <th
                                    rowspan="2"
                                    scope="col"
                                    class="dashboard-table-center dashboard-col-index"
                                >
                                    No.
                                </th>
                                <th
                                    rowspan="2"
                                    scope="col"
                                    class="dashboard-table-center dashboard-col-year"
                                >
                                    Tahun audit
                                </th>
                                <th
                                    rowspan="2"
                                    scope="col"
                                    class="dashboard-table-center"
                                >
                                    Jumlah<br />temuan
                                </th>
                                <th
                                    rowspan="2"
                                    scope="col"
                                    class="dashboard-table-center"
                                >
                                    Jumlah<br />saran
                                </th>
                                <th rowspan="2" scope="col">
                                    Nilai saran (Rp)
                                </th>
                                <th
                                    v-for="status in statuses"
                                    :key="status"
                                    colspan="2"
                                    scope="colgroup"
                                    :data-status="status"
                                >
                                    {{ labels[status] }}
                                    <span>{{ status }}</span>
                                </th>
                            </tr>
                            <tr>
                                <template
                                    v-for="status in statuses"
                                    :key="status"
                                    ><th scope="col">Jumlah</th>
                                    <th scope="col">Nilai (Rp)</th></template
                                >
                            </tr>
                        </thead>
                        <tbody v-dashboard-motion="analytics.rows">
                            <tr
                                v-for="(row, index) in analytics.rows"
                                :key="row.year ?? 'unknown'"
                            >
                                <td class="dashboard-table-center">
                                    {{ index + 1 }}
                                </td>
                                <th
                                    scope="row"
                                    class="dashboard-table-center dashboard-col-year"
                                >
                                    {{ row.year ?? 'Belum diisi' }}
                                </th>
                                <td class="dashboard-table-center">
                                    {{ row.findings }}
                                </td>
                                <td class="dashboard-table-center">
                                    {{ row.recommendations }}
                                </td>
                                <td>
                                    {{
                                        money(row.amount).replace(/^Rp\s*/, '')
                                    }}
                                </td>
                                <template
                                    v-for="status in statuses"
                                    :key="status"
                                    ><td class="dashboard-table-center">
                                        {{ row.statuses[status].count }}
                                    </td>
                                    <td>
                                        {{
                                            money(
                                                row.statuses[status].amount,
                                            ).replace(/^Rp\s*/, '')
                                        }}
                                    </td></template
                                >
                            </tr>
                            <tr v-if="!analytics.rows.length">
                                <td colspan="11" class="dashboard-empty">
                                    Tidak ada temuan dalam filter ini. Ubah
                                    filter untuk menampilkan rekapitulasi.
                                </td>
                            </tr>
                        </tbody>
                        <tfoot v-dashboard-motion="analytics.totals">
                            <tr>
                                <th colspan="2" scope="row">Jumlah</th>
                                <td class="dashboard-table-center">
                                    {{ analytics.totals.findings }}
                                </td>
                                <td class="dashboard-table-center">
                                    {{ total }}
                                </td>
                                <td>
                                    {{
                                        money(analytics.totals.amount).replace(
                                            /^Rp\s*/,
                                            '',
                                        )
                                    }}
                                </td>
                                <template
                                    v-for="status in statuses"
                                    :key="status"
                                    ><td class="dashboard-table-center">
                                        {{
                                            analytics.totals.statuses[status]
                                                .count
                                        }}
                                    </td>
                                    <td>
                                        {{
                                            money(
                                                analytics.totals.statuses[
                                                    status
                                                ].amount,
                                            ).replace(/^Rp\s*/, '')
                                        }}
                                    </td></template
                                >
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </template>
        <section v-else class="dashboard-panel dashboard-empty">
            <h2>Ruang kerja Anda</h2>
            <p>
                Gunakan menu yang tersedia sesuai peran dan penugasan akun Anda.
            </p>
        </section>
    </ReportPage>
</template>

<style scoped>
.recap-context {
    margin-bottom: 1.25rem;
    border: 1px solid var(--border);
    border-radius: 0.875rem;
    background: var(--card);
    overflow: hidden;
}
.recap-context-heading {
    display: flex;
    justify-content: space-between;
    align-items: start;
    gap: 1rem;
    padding: 1.25rem 1.25rem 0;
}
.recap-context-heading h2 {
    font-size: var(--type-section-title);
    font-weight: 650;
    line-height: 1.4;
    letter-spacing: -0.025em;
}
.recap-context-heading p {
    max-width: 70ch;
    margin-top: 0.375rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.65;
}
.recap-data-type {
    flex-shrink: 0;
    padding: 0.25rem 0.5rem;
    border: 1px solid var(--border);
    border-radius: 0.375rem;
    background: var(--muted);
    font-size: 0.6875rem;
    font-weight: 550;
    line-height: 1.5;
}
.recap-metadata {
    display: grid;
    grid-template-columns:
        minmax(0, 1.5fr) minmax(0, 1.5fr) minmax(0, 0.7fr)
        minmax(0, 1fr);
    gap: 1.25rem;
    padding: 1.25rem;
}
.recap-metadata dt {
    margin-bottom: 0.375rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.5;
}
.recap-metadata dd {
    font-size: 0.8125rem;
    font-weight: 550;
    line-height: 1.6;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.recap-context-footer {
    border-top: 1px solid var(--border);
    padding: 0.75rem 1.25rem;
    background: var(--muted);
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.7;
}
.recap-source-note {
    margin-top: 0.5rem;
}
@media (max-width: 64rem) {
    .recap-metadata {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 30rem) {
    .recap-context-heading {
        flex-wrap: wrap;
    }
    .recap-metadata {
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
    }
}
.recap-back {
    padding: 0.625rem 0.875rem;
    border: 1px solid var(--border);
    border-radius: 0.625rem;
    background: var(--card);
    font-size: 0.875rem;
    font-weight: 600;
}
.recap-back:hover {
    background: var(--muted);
}
.recap-back:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 3px;
}
.dashboard-chart-panel > .recap-empty,
.recap-empty {
    display: grid;
    place-items: center;
    min-height: 13rem;
    color: var(--muted-foreground);
    font-size: 0.875rem;
}
:global(.report-workspace:has(.recap-context) .report-title-block h1) {
    font-size: clamp(1.65rem, 2.8vw, 2.5rem);
    font-weight: 700;
}
.dashboard-panel {
    border: 1px solid var(--border);
    border-radius: 0.875rem;
    background: var(--card);
    padding: var(--layout-section-padding);
    min-width: 0;
}
.dashboard-filters {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1.6fr) auto;
    align-items: end;
    gap: 0.75rem;
    padding: 0.875rem;
    margin-bottom: 1rem;
}
.dashboard-filter-field {
    display: grid;
    gap: 0.375rem;
    min-width: 0;
}
.dashboard-filters label {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--foreground);
}
.dashboard-filters :deep([role='combobox']) {
    width: 100%;
    min-width: 0;
    min-height: var(--layout-control-height);
    border-color: var(--border);
    background: var(--background);
    box-shadow: none;
    font-size: 0.8125rem;
}
.dashboard-filters :deep([role='combobox']:not(:disabled):hover),
.dashboard-filters :deep([role='combobox'][data-state='open']) {
    border-color: var(--primary);
}
.dashboard-filters :deep([role='combobox']:focus-visible) {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.dashboard-filter-reset {
    min-height: var(--layout-control-height);
    white-space: nowrap;
}
.dashboard-summary {
    display: grid;
    grid-template-columns: 1fr 1fr 1.5fr 1fr;
    gap: 0.625rem;
    margin-bottom: 0.75rem;
}
.dashboard-summary-unit {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}
.dashboard-summary > div {
    min-width: 0;
    padding: 0.625rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: 0.75rem;
    background: var(--card);
}
.dashboard-summary dt {
    font-size: 0.8125rem;
    color: var(--muted-foreground);
}
.dashboard-summary dd {
    font-size: 1.5rem;
    line-height: 1.2;
    font-weight: 550;
    letter-spacing: -0.04em;
    margin: 0.25rem 0 0.125rem;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.dashboard-summary small {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.dashboard-summary .dashboard-summary-money {
    font-size: 1.5rem;
    min-height: 2.25rem;
    display: flex;
    align-items: center;
}
.dashboard-summary-completed {
    background: var(--surface-selected) !important;
}
.dashboard-summary-completed dd {
    color: var(--link);
}
.dashboard-summary-completed dd span {
    font-size: 1rem;
    margin-left: 0.125rem;
}
.dashboard-charts {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
    margin-bottom: 1rem;
}
.dashboard-global-overview {
    container-type: inline-size;
    margin-bottom: 1rem;
}
.dashboard-global-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.875rem;
}
.dashboard-chart-panel {
    min-width: 0;
    padding: clamp(1rem, 2.4cqi, 1.5rem);
    border: 1px solid var(--border);
    border-radius: 0.875rem;
    background: var(--card);
}
.dashboard-queue-panel,
.dashboard-age-panel {
    display: flex;
    flex-direction: column;
}
.dashboard-age-panel > p {
    margin-bottom: 0.75rem;
}
.dashboard-chart-panel header {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 0.5rem 0.875rem;
    flex-wrap: wrap;
}
.dashboard-chart-panel h2,
:deep(.dashboard-widget-title) {
    font-family: inherit;
    font-size: var(--type-section-title);
    font-weight: 650;
    line-height: 1.35;
    letter-spacing: -0.025em;
}
.dashboard-chart-panel > p {
    margin-top: 0.375rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.dashboard-chart-total {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.dashboard-chart-total strong {
    color: var(--foreground);
    font-size: 1rem;
}
.dashboard-comparison {
    grid-column: 1 / -1;
}
@container (width < 43rem) {
    .dashboard-global-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
:global(.report-workspace:has(.dashboard-filters) .report-title-block h1) {
    font-size: clamp(1.65rem, 2.8vw, 2.5rem);
    font-weight: 700;
}
:global(.report-workspace:has(.dashboard-eselon-filters) .report-description) {
    margin-top: 0.25rem;
    font-size: 1rem;
}
.dashboard-pic-filters {
    grid-template-columns: repeat(2, minmax(0, 1fr)) auto;
}
.dashboard-panel header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    gap: 1rem;
    margin-bottom: 0.75rem;
}
.dashboard-panel h2 {
    font-size: var(--type-section-title);
    font-weight: 600;
    letter-spacing: -0.025em;
    line-height: 1.5;
}
.dashboard-unit-label {
    font-size: 0.75rem;
    color: var(--muted-foreground);
    white-space: nowrap;
    padding-top: 0.2rem;
}
.dashboard-table-scroll {
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 0.625rem;
    scrollbar-color: var(--border) transparent;
    scrollbar-width: thin;
}
.dashboard-table-scroll:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 3px;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.75rem;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
th,
td {
    padding: 0.5rem 0.625rem;
    border-bottom: 1px solid var(--border);
    text-align: center;
}
.dashboard-recap .dashboard-col-index {
    width: 3.5rem;
}
.dashboard-recap .dashboard-col-year {
    width: 7.5rem;
    min-width: 7.5rem;
}
thead th {
    background: var(--background);
    font-weight: 550;
    text-align: center;
}
thead th[colspan] {
    border-left: 1px solid var(--border);
}
thead th span {
    display: inline-block;
    margin-left: 0.375rem;
    color: var(--muted-foreground);
}
tbody th {
    text-align: center;
    font-weight: 550;
}
tbody tr {
    transition: background 150ms ease;
}
tbody tr:hover {
    background: var(--muted);
}
tfoot {
    background: var(--muted);
    font-weight: 600;
}
tfoot th {
    text-align: center;
}
tfoot td,
tfoot th {
    border-bottom: 0;
}
.dashboard-note {
    margin-top: 1rem;
    font-size: 0.75rem;
    line-height: 1.8;
    color: var(--muted-foreground);
    max-width: 85rem;
}
.dashboard-empty {
    padding-block: 2rem;
    text-align: center;
    color: var(--muted-foreground);
}
@media (max-width: 75rem) {
    .dashboard-charts {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 42rem) {
    .dashboard-panel {
        padding: 1rem;
    }
    .dashboard-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .dashboard-filter-unit,
    .dashboard-filter-reset {
        grid-column: 1 / -1;
    }
    .dashboard-filter-reset {
        justify-self: end;
    }
    .dashboard-summary,
    .dashboard-summary-unit {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.625rem;
    }
    .dashboard-summary > div {
        padding: 0.625rem 0.75rem;
    }
    .dashboard-summary dd {
        font-size: 1.5rem;
    }
    .dashboard-summary .dashboard-summary-money {
        font-size: 1.125rem;
        min-height: 1.8rem;
    }
    .dashboard-summary small {
        line-height: 1.5;
        display: block;
    }
    .dashboard-panel header {
        flex-wrap: wrap;
    }
}
@media (prefers-reduced-motion: reduce) {
    tbody tr {
        transition: none;
    }
}
</style>
