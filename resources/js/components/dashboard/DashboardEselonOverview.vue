<script setup lang="ts">
import { vDashboardMotion } from '@/directives/dashboardMotion';
import { ChevronsUpDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import DashboardAgeChart from './DashboardAgeChart.vue';
import DashboardStatusWidget from './DashboardStatusWidget.vue';

const statuses = ['SS', 'BSS', 'BTL'] as const;
type Status = (typeof statuses)[number];
type Counts = Record<Status, { count: number }>;
type Unit = {
    unit_id: number;
    unit: string;
    recommendations: number;
    completed_percent: number;
    unfinished: number;
    statuses: Counts;
};

const props = defineProps<{
    recommendations: number;
    statusCounts: Counts;
    rows: Unit[];
    ages: { name: string; range: string; value: number }[];
    busy: boolean;
    selectedUnit: string;
    parentId?: number;
}>();
const emit = defineEmits<{ selectUnit: [id: number] }>();

const count = new Intl.NumberFormat('id-ID');
const percent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
const columns = [
    { key: 'unit', label: 'Unit Kerja Eselon 2' },
    { key: 'recommendations', label: 'Total saran' },
    ...statuses.map((status) => ({ key: status, label: status })),
    { key: 'completed_percent', label: '% SS' },
] as const;
type SortKey = (typeof columns)[number]['key'];
const sort = ref<{ key: SortKey; descending: boolean } | null>(null);
const collator = new Intl.Collator('id-ID');

function cell(row: Unit, key: SortKey) {
    if (key === 'SS' || key === 'BSS' || key === 'BTL')
        return row.statuses[key].count;
    return row[key];
}

function sortBy(key: SortKey) {
    sort.value = {
        key,
        descending:
            sort.value?.key === key ? !sort.value.descending : key !== 'unit',
    };
}

const sortedRows = computed(() => {
    const order = sort.value;

    if (!order)
        return [...props.rows].sort(
            (a, b) =>
                Number(a.unit_id === 0) - Number(b.unit_id === 0) ||
                collator.compare(a.unit, b.unit),
        );

    return [...props.rows].sort((a, b) => {
        const first = cell(a, order.key);
        const second = cell(b, order.key);
        const comparison =
            typeof first === 'number'
                ? first - Number(second)
                : collator.compare(first, String(second));
        return comparison * (order.descending ? -1 : 1);
    });
});
</script>

<template>
    <div class="eselon-overview" :aria-busy="busy">
        <div class="eselon-charts">
            <DashboardStatusWidget
                title="Distribusi Saran Per Status"
                mode="count"
                :items="
                    statuses.map((status) => ({
                        count: statusCounts[status].count,
                        amount: '0',
                    }))
                "
            />

            <section class="eselon-panel">
                <h2 class="dashboard-widget-title">
                    Distribusi Saran Menurut Sisa Waktu
                </h2>
                <DashboardAgeChart :values="ages" />
            </section>
        </div>
        <section class="eselon-panel">
            <h2 class="dashboard-widget-title">
                Progres Tindak Lanjut Per Unit Kerja
            </h2>
            <div
                class="eselon-table-scroll"
                tabindex="0"
                role="region"
                aria-label="Progres Tindak Lanjut Per Unit Kerja"
            >
                <table>
                    <thead>
                        <tr>
                            <th
                                v-for="column in columns"
                                :key="column.key"
                                scope="col"
                                :class="{
                                    'eselon-table-centered':
                                        column.key !== 'unit',
                                }"
                                :aria-sort="
                                    sort?.key === column.key
                                        ? sort.descending
                                            ? 'descending'
                                            : 'ascending'
                                        : undefined
                                "
                            >
                                <button
                                    type="button"
                                    @click="sortBy(column.key)"
                                >
                                    {{ column.label }}
                                    <ChevronsUpDown
                                        :size="14"
                                        aria-hidden="true"
                                    />
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody v-dashboard-motion="sortedRows">
                        <tr v-for="row in sortedRows" :key="row.unit_id">
                            <th scope="row">
                                <span>{{ row.unit }}</span>
                            </th>
                            <td class="eselon-table-centered">
                                {{ count.format(row.recommendations) }}
                            </td>
                            <td
                                v-for="status in statuses"
                                :key="status"
                                class="eselon-table-centered"
                            >
                                {{ count.format(row.statuses[status].count) }}
                            </td>
                            <td class="eselon-table-centered">
                                {{ percent.format(row.completed_percent) }}%
                            </td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td :colspan="columns.length" class="eselon-empty">
                                Belum ada data unit dalam filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>

<style scoped>
.eselon-overview {
    display: grid;
    gap: 1rem;
    margin-bottom: 0.75rem;
    font-variant-numeric: tabular-nums;
    container-type: inline-size;
}
.eselon-charts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.875rem;
}
.eselon-panel {
    min-width: 0;
    padding: clamp(1rem, 2.4cqi, 1.5rem);
    border: 1px solid var(--border);
    border-radius: 0.875rem;
    background: var(--card);
}
.eselon-charts > .eselon-panel {
    display: flex;
    flex-direction: column;
}
.eselon-panel h2 {
    margin-bottom: 0.875rem;
}
.eselon-table-scroll {
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 0.35rem;
}
.eselon-table-centered {
    text-align: center;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8125rem;
}
th,
td {
    border-bottom: 1px solid var(--border-subtle);
}
thead th:not(:first-child) button {
    justify-content: center;
    width: 100%;
}
thead {
    background: var(--muted);
}
thead th {
    white-space: nowrap;
}
thead button {
    display: inline-flex;
    min-height: 2.75rem;
    align-items: center;
    gap: 0.35rem;
    padding-inline: 0.625rem;
    cursor: pointer;
}
thead svg {
    color: var(--muted-foreground);
}
thead th[aria-sort] button {
    color: var(--link);
}
tbody th {
    min-width: 11rem;
    padding-inline: 0.625rem;
    text-align: start;
}
thead th:first-child {
    text-align: start;
}
td {
    padding: 0.5rem 0.625rem;
    text-align: center;
}
tbody tr:last-child > * {
    border-bottom: 0;
}
tbody tr:hover {
    background: var(--surface-subtle);
}
.eselon-empty {
    color: var(--muted-foreground);
    padding-block: 1rem;
}
.eselon-chart-description {
    margin-top: -0.5rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
@container (width < 43rem) {
    .eselon-charts {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
