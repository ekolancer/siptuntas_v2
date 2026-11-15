<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ReportPage from '@/components/sip-tuntas/ReportPage.vue';
import ActionButton from '@/components/sip-tuntas/ActionButton.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import DashboardPicOverview from '@/components/sip-tuntas/DashboardPicOverview.vue';
import DashboardStatusWidget from '@/components/sip-tuntas/DashboardStatusWidget.vue';
import DashboardQueueChart from '@/components/sip-tuntas/DashboardQueueChart.vue';
import DashboardAgeChart from '@/components/sip-tuntas/DashboardAgeChart.vue';
import DashboardEselonOverview from '@/components/sip-tuntas/DashboardEselonOverview.vue';
import DashboardUnitChart from '@/components/sip-tuntas/DashboardUnitChart.vue';
import { money, useAccess } from '@/composables/useAccess';

type Status = 'SS' | 'BSS' | 'BTL';
type Recap = {
    findings: number;
    recommendations: number;
    amount: string;
    statuses: Record<Status, { count: number; amount: string }>;
};
const props = withDefaults(
    defineProps<{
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
        globalAnalytics?: { units: (Recap & { unit_id: number; unit: string; findings: number; completed_percent: number; unfinished: number })[]; queues: Record<string, number>; ageBuckets: { name: string; range: string; value: number }[]; sla?: Record<string, number>; slaAlerts?: { finding_id: number; recommendation_id: number; sla_days: number; sla_status: string }[] } | null;
        unitAnalytics?: (Recap & { unit_id: number; unit: string; findings: number; completed_percent: number; unfinished: number })[] | null;
        unitAgeBuckets?: { name: string; range: string; value: number }[] | null;
        slaSettings?: Record<string, string | number> | null;
        slaAlerts?: { finding_id: number; recommendation_id: number; sla_days: number; sla_status: string }[] | null;
        picAnalytics?: { unit: string | null; queues: Record<string, number>; sla?: Record<string, number>; items: { finding_id: number; recommendation_id: number; source: string; stage: string; group: string; sla_days?: number; days_remaining?: number; sla_status?: string }[] } | null;
    }>(),
    { accessPending: false },
);
const { can } = useAccess();
const selection = ref({ year: '', source: '', unit: '', ...props.filters });
watch(
    () => props.filters,
    (value) => {
        selection.value = { year: '', source: '', unit: '', ...value };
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
const queueTotal = computed(() => Object.values(props.globalAnalytics?.queues ?? {}).reduce((sum, count) => sum + count, 0));
const total = computed(() => props.analytics?.totals.recommendations ?? 0);
const sortedGlobalUnits = computed(() => [...(props.globalAnalytics?.units ?? [])]
    .sort((a, b) => b.recommendations - a.recommendations));
const chartNumber = new Intl.NumberFormat('id-ID');
const percentage = (count: number) =>
    new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(
        total.value ? (count / total.value) * 100 : 0,
    );
const isEselon1 = computed(() => props.scope === 'audited_eselon1');
const isEselon2 = computed(() => props.scope === 'audited_eselon2');
const isAuditedUnit = computed(() => isEselon1.value || isEselon2.value);
function selectUnit(id: number) {
    const unit = id || props.eselon1Unit?.id;
    if (!unit) return;

    selection.value = { year: '', source: '', ...props.filters, unit: String(unit) };
    apply();
}
function apply(reset = false) {
    filterError.value = '';
    if (reset) selection.value = { year: '', source: '', unit: '' };
    router.get('/dasbor', isEselon2.value ? { ...selection.value, unit: '' } : selection.value, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => {
            busy.value = true;
        },
        onFinish: () => {
            busy.value = false;
        },
        onError: () => {
            filterError.value =
                'Filter tidak dapat diterapkan. Periksa pilihan Anda lalu coba kembali.';
        },
    });
}
</script>

<style scoped>
.dashboard-sla-summary { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0.75rem; margin-top: 0.875rem; }
.dashboard-sla-summary-item { display: flex; justify-content: space-between; gap: 0.5rem; padding: 0.75rem 1rem; border: 1px solid var(--border); border-radius: 0.625rem; background: var(--card); }
.dashboard-sla-summary-item strong { font-variant-numeric: tabular-nums; }
.dashboard-sla-alerts { margin-top: 0.875rem; padding: 1rem; border: 1px solid var(--border); border-radius: 0.75rem; background: var(--card); }
.dashboard-sla-alerts h2 { margin-bottom: 0.5rem; font-size: 1rem; font-weight: 650; }
.dashboard-sla-alerts ul { display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: 0.5rem 1rem; }
.dashboard-sla-alerts li { display: flex; justify-content: space-between; gap: 0.75rem; }
@media (max-width: 48rem) { .dashboard-sla-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<template>
    <ReportPage
        :title="scope === 'global' ? 'Dashboard Eksekutif' : 'Dashboard Ringkasan'"
        :description="isEselon1 ? eselon1Unit?.name ?? undefined : isEselon2 ? [picAnalytics?.unit, 'Tampilan PIC'].filter(Boolean).join(' · ') : 'Komposisi saran dan posisi nilai pemeriksaan dalam cakupan Anda.'"
        hide-context
    >
        <template #actions>
            <ActionButton
                v-if="can('reports.view')"
                as-child
                variant="secondary"
                ><Link href="/laporan">Daftar laporan</Link></ActionButton
            >
        </template>
        <section v-if="accessPending" class="dashboard-panel dashboard-empty">
            <h2>Penugasan akses belum tersedia</h2>
            <p>
                Hubungi pengelola akses untuk menetapkan peran dan cakupan
                penugasan akun Anda.
            </p>
        </section>
        <template v-else-if="analytics && filterOptions">
            <form
                class="dashboard-filters dashboard-panel"
                :class="{ 'dashboard-eselon-filters': isAuditedUnit, 'dashboard-pic-filters': isEselon2 }"
                @submit.prevent="apply()"
                :aria-busy="busy"
            >
                <div>
                    <label for="dashboard-year">Tahun audit</label
                    ><FormSelect id="dashboard-year" v-model="selection.year"
                        ><option value="">Semua tahun</option>
                        <option
                            v-for="year in filterOptions.years"
                            :key="year"
                            :value="String(year)"
                        >
                            {{ year }}
                        </option></FormSelect
                    >
                </div>
                <div>
                    <label for="dashboard-source">Sumber</label
                    ><FormSelect
                        id="dashboard-source"
                        v-model="selection.source"
                        ><option value="">Semua sumber</option>
                        <option
                            v-for="source in filterOptions.sources"
                            :key="source"
                            :value="source"
                        >
                            {{ source }}
                        </option></FormSelect
                    >
                </div>
                <div v-if="!isEselon2">
                    <label for="dashboard-unit">Unit diperiksa</label
                    ><FormSelect id="dashboard-unit" v-model="selection.unit"
                        ><option value="">Semua unit dalam cakupan</option>
                        <option
                            v-for="unit in filterOptions.units"
                            :key="unit.id"
                            :value="String(unit.id)"
                        >
                            {{ isEselon1 && unit.id === eselon1Unit?.id ? 'Langsung pada Eselon 1' : unit.name }}
                        </option></FormSelect
                    >
                </div>
                <div class="dashboard-filter-actions">
                    <ActionButton
                        type="submit"
                        variant="primary"
                        :disabled="busy"
                        >{{ busy ? 'Memuat…' : 'Terapkan' }}</ActionButton
                    ><ActionButton
                        type="button"
                        variant="secondary"
                        :disabled="busy"
                        @click="apply(true)"
                        >Reset</ActionButton
                    >
                </div>
            </form>
            <p v-if="filterError" class="sip-tuntas-notice danger" role="alert">
                {{ filterError }}
            </p>
            <p v-if="!isEselon1 || busy" class="dashboard-scope" role="status">
                {{
                    busy
                        ? 'Memperbarui rekapitulasi…'
                        : 'Seluruh widget mengikuti filter dan cakupan akses Anda.'
                }}
            </p>
            <dl class="dashboard-summary" :class="{ 'dashboard-summary-unit': isAuditedUnit }" aria-label="Ringkasan sesuai filter">
                <div>
                    <dt>{{ isAuditedUnit ? 'Temuan' : 'Total temuan' }}</dt>
                    <dd>{{ analytics.totals.findings }}</dd>
                    <small>Dalam cakupan terpilih</small>
                </div>
                <div>
                    <dt>Total saran</dt>
                    <dd>{{ total }}</dd>
                    <small>Keuangan dan nonkeuangan</small>
                </div>
                <div v-if="!isAuditedUnit">
                    <dt>Nilai saran</dt>
                    <dd class="dashboard-summary-money">
                        {{ money(analytics.totals.amount) }}
                    </dd>
                    <small>Nilai acuan berlaku</small>
                </div>
                <div class="dashboard-summary-completed">
                    <dt>{{ isAuditedUnit ? 'Saran selesai (SS)' : 'Saran sesuai (SS)' }}</dt>
                    <dd>
                        {{ percentage(analytics.totals.statuses.SS.count)
                        }}<span>%</span>
                    </dd>
                    <small
                        >{{ analytics.totals.statuses.SS.count }} dari
                        {{ total }} saran</small
                    >
                </div>
                <div v-if="isEselon2">
                    <dt>Nilai acuan keuangan</dt>
                    <dd class="dashboard-summary-money">{{ money(analytics.totals.amount) }}</dd>
                </div>
                <div v-if="isEselon1">
                    <dt>Belum selesai</dt>
                    <dd>{{ total - analytics.totals.statuses.SS.count }}</dd>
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
                @select-unit="selectUnit"
            />
            <div v-if="scope === 'global'" class="dashboard-charts" :aria-busy="busy">
                <DashboardStatusWidget
                    title="Persentase saran per status"
                    mode="count"
                    :items="statuses.map((s) => analytics!.totals.statuses[s])"
                />
                <DashboardStatusWidget
                    title="Nilai saran per status"
                    mode="amount"
                    :items="statuses.map((s) => analytics!.totals.statuses[s])"
                />
            </div>
            <DashboardPicOverview
                v-if="isEselon2 && picAnalytics"
                :queues="picAnalytics.queues"
                :items="picAnalytics.items"
                :stage-labels="stageLabels"
                :counts="statuses.map((status) => analytics!.totals.statuses[status].count)"
                :aria-busy="busy"
            />
            <section v-if="isEselon2 && picAnalytics?.sla" class="dashboard-sla-summary" aria-label="Ringkasan SLA PIC">
                <div v-for="(count, key) in picAnalytics.sla" :key="key" class="dashboard-sla-summary-item">
                    <span>{{ ({ normal: 'Normal', urgent: 'Segera', critical: 'Kritis', overdue: 'Lewat SLA', paused: 'Dijeda' } as Record<string, string>)[key] ?? key }}</span>
                    <strong>{{ count }}</strong>
                </div>
            </section>
            <section v-if="isEselon1 && slaAlerts?.length" class="dashboard-sla-alerts" aria-label="Saran membutuhkan perhatian">
                <h2>Perlu perhatian · Kritis dan Lewat SLA</h2>
                <ul>
                    <li v-for="item in slaAlerts" :key="item.recommendation_id">
                        <Link :href="`/temuan/${item.finding_id}`">S-{{ String(item.recommendation_id).padStart(3, '0') }}</Link>
                        <span>{{ item.sla_status }} · {{ item.sla_days }} hari</span>
                    </li>
                </ul>
            </section>
            <section v-if="scope === 'global' && globalAnalytics" class="dashboard-global-overview">
                <div class="dashboard-global-grid">
                    <section class="dashboard-chart-panel">
                        <header>
                            <h2>Antrean per tahap</h2>
                            <span class="dashboard-chart-total"><strong>{{ chartNumber.format(queueTotal) }}</strong> saran</span>
                        </header>
                        <DashboardQueueChart :values="globalAnalytics.queues" :labels="stageLabels" />
                    </section>
                    <section class="dashboard-chart-panel">
                        <header><h2>SLA PIC saran belum selesai</h2></header>
                <p>Hari kerja PIC, dimulai sejak saran dibuat; jeda saat menunggu pemeriksaan.</p>
                        <DashboardAgeChart :values="globalAnalytics.ageBuckets" />
                    </section>
                    <section class="dashboard-chart-panel dashboard-comparison">
                        <header><h2>{{ filters?.unit ? 'Perbandingan unit terpilih' : 'Perbandingan Eselon 1' }}</h2></header>
                        <DashboardUnitChart :rows="sortedGlobalUnits" :labels="labels" :filters="filters" />
                    </section>
                </div>
                <section v-if="globalAnalytics.sla" class="dashboard-sla-summary" aria-label="Ringkasan SLA PIC">
                    <div v-for="(count, key) in globalAnalytics.sla" :key="key" class="dashboard-sla-summary-item">
                        <span>{{ ({ normal: 'Normal', urgent: 'Segera', critical: 'Kritis', overdue: 'Lewat SLA', paused: 'Dijeda' } as Record<string, string>)[key] ?? key }}</span>
                        <strong>{{ count }}</strong>
                    </div>
                </section>
                <section v-if="globalAnalytics.slaAlerts?.length" class="dashboard-sla-alerts" aria-label="Saran membutuhkan perhatian">
                    <h2>Kritis dan Lewat SLA</h2>
                    <ul><li v-for="item in globalAnalytics.slaAlerts" :key="item.recommendation_id"><Link :href="`/temuan/${item.finding_id}`">S-{{ String(item.recommendation_id).padStart(3, '0') }}</Link><span>{{ item.sla_status }} · {{ item.sla_days }} hari</span></li></ul>
                </section>
            </section>
            <section v-if="!isAuditedUnit" class="dashboard-panel dashboard-recap">
                <header>
                    <div>
                        <h2>Pemantauan tindak lanjut hasil pengawasan</h2>
                    </div>
                    <span class="dashboard-unit-label"
                        >{{ analytics.totals.findings }} temuan</span
                    >
                </header>
                <div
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
                                <th rowspan="2" scope="col">No.</th>
                                <th rowspan="2" scope="col">Tahun audit</th>
                                <th rowspan="2" scope="col">
                                    Jumlah<br />temuan
                                </th>
                                <th rowspan="2" scope="col">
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
                        <tbody>
                            <tr
                                v-for="(row, index) in analytics.rows"
                                :key="row.year ?? 'unknown'"
                            >
                                <td>{{ index + 1 }}</td>
                                <th scope="row">
                                    {{ row.year ?? 'Belum diisi' }}
                                </th>
                                <td>{{ row.findings }}</td>
                                <td>{{ row.recommendations }}</td>
                                <td>
                                    {{
                                        money(row.amount).replace(/^Rp\s*/, '')
                                    }}
                                </td>
                                <template
                                    v-for="status in statuses"
                                    :key="status"
                                    ><td>{{ row.statuses[status].count }}</td>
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
                        <tfoot>
                            <tr>
                                <th colspan="2" scope="row">Jumlah</th>
                                <td>{{ analytics.totals.findings }}</td>
                                <td>{{ total }}</td>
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
                                    ><td>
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
                <p class="dashboard-note">
                    Status mengikuti keputusan final aktif; saran tanpa
                    keputusan final dihitung sebagai BTL. Nilai adalah nilai
                    acuan saran keuangan, bukan nilai pengembalian yang diakui.
                    Saran nonkeuangan tetap dihitung dalam jumlah. Tahun audit
                    yang belum dicatat ditampilkan terpisah.
                </p>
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
.dashboard-panel {
    border: 1px solid var(--border);
    border-radius: 0.875rem;
    background: var(--card);
    padding: var(--layout-section-padding);
    min-width: 0;
}
.dashboard-filters {
    display: grid;
    grid-template-columns:
        minmax(13rem, 1fr) minmax(13rem, 1fr) minmax(16rem, 1.5fr)
        auto;
    align-items: center;
    gap: 0.625rem;
    padding: 0.625rem 0.875rem;
}
.dashboard-filters > div:not(.dashboard-filter-actions) {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    min-width: 0;
}
.dashboard-filters label {
    flex-shrink: 0;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.dashboard-filters :deep([role='combobox']) {
    width: 100%;
    min-width: 0;
    min-height: var(--layout-control-height);
    border-color: transparent;
    background: var(--background);
    box-shadow: none;
    font-size: 0.8125rem;
}
.dashboard-filter-actions {
    display: flex;
    gap: 0.5rem;
}
.dashboard-filter-actions :deep(button) {
    min-height: var(--layout-control-height);
    padding-inline: 0.75rem;
    font-size: 0.8125rem;
}
.dashboard-scope {
    font-size: 0.75rem;
    color: var(--muted-foreground);
    margin: 0.625rem 0 1.25rem;
}
.dashboard-summary {
    display: grid;
    grid-template-columns: 1fr 1fr 1.5fr 1fr;
    gap: 0.625rem;
    margin-bottom: 0.75rem;
}
.dashboard-summary-unit { grid-template-columns: repeat(4, minmax(0, 1fr)); }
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
.dashboard-comparison { grid-column: 1 / -1; }
@container (width < 43rem) {
    .dashboard-global-grid { grid-template-columns: minmax(0, 1fr); }
}
:global(.report-workspace:has(.dashboard-filters) .report-title-block h1) {
    font-size: clamp(1.65rem, 2.8vw, 2.5rem);
    font-weight: 700;
}
:global(.report-workspace:has(.dashboard-eselon-filters) .report-description) {
    margin-top: 0.25rem;
    font-size: 1rem;
}
.dashboard-eselon-filters { margin-bottom: 1rem; }
.dashboard-pic-filters { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto; }
@media (max-width: 42rem) {
    .dashboard-pic-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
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
    text-align: right;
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
    text-align: left;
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
    text-align: left;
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
    .dashboard-filters {
        grid-template-columns: 1fr 1fr;
    }
    .dashboard-filters > div:not(.dashboard-filter-actions) {
        display: block;
    }
    .dashboard-filters label {
        display: block;
        margin-bottom: 0.375rem;
    }
    .dashboard-filter-actions {
        align-self: end;
    }
    .dashboard-charts {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 42rem) {
    .dashboard-panel {
        padding: 1rem;
    }
    .dashboard-filters {
        grid-template-columns: 1fr 1fr;
        gap: 0.75rem;
    }
    .dashboard-filters > div:nth-child(3) {
        grid-column: 1 / -1;
    }
    .dashboard-filter-actions {
        grid-column: 1 / -1;
    }
    .dashboard-filter-actions > * {
        flex: 1;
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
