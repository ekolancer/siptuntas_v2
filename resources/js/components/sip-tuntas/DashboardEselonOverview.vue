<script setup lang="ts">
import { ChevronRight, ChevronsUpDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import DashboardAgeChart from './DashboardAgeChart.vue';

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
const names = {
    SS: 'Sesuai Saran',
    BSS: 'Belum Sesuai Saran',
    BTL: 'Belum Ditindaklanjuti',
};
const columns = [
    { key: 'unit', label: 'Unit' },
    { key: 'recommendations', label: 'Total saran' },
    ...statuses.map((status) => ({ key: status, label: status })),
    { key: 'completed_percent', label: '% SS' },
    { key: 'unfinished', label: 'Belum selesai' },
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

const ringRadius = 54;
const circumference = 2 * Math.PI * ringRadius;
const segments = computed(() => {
    let offset = 0;
    return statuses.flatMap((status) => {
        const value = props.statusCounts[status].count;
        if (!value || !props.recommendations) return [];

        const fraction = value / props.recommendations;
        const angle = (offset + fraction / 2) * 2 * Math.PI;
        const right = Math.sin(angle) >= 0;
        const segment = {
            status,
            value,
            right,
            length: fraction * circumference,
            offset: -offset * circumference,
            x: 200 + 75 * Math.sin(angle),
            y: 94 - 75 * Math.cos(angle),
            elbowX: 200 + 84 * Math.sin(angle),
            elbowY: 94 - 84 * Math.cos(angle),
        };
        offset += fraction;
        return [segment];
    });
});
const callouts = computed(() =>
    [false, true].flatMap((right) => {
        const side = segments.value
            .filter((segment) => segment.right === right)
            .sort((a, b) => a.elbowY - b.elbowY);
        let previousY = -18;
        return side.map((segment, index) => {
            const maximumY = 163 - (side.length - index - 1) * 36;
            const y = Math.min(
                maximumY,
                Math.max(25, segment.elbowY, previousY + 36),
            );
            previousY = y;
            return {
                ...segment,
                labelY: y,
                labelX: right ? 385 : 15,
                bendX: right ? 291 : 109,
            };
        });
    }),
);
</script>

<template>
    <div class="eselon-overview" :aria-busy="busy">
        <div class="eselon-charts">
            <section class="eselon-panel eselon-composition">
                <h2 class="dashboard-widget-title">Komposisi status</h2>
                <svg
                    class="eselon-donut"
                    viewBox="0 0 400 190"
                    aria-hidden="true"
                >
                    <circle
                        class="donut-track"
                        cx="200"
                        cy="94"
                        :r="ringRadius"
                    />
                    <circle
                        v-for="segment in segments"
                        :key="segment.status"
                        class="donut-segment"
                        :data-status="segment.status"
                        cx="200"
                        cy="94"
                        :r="ringRadius"
                        :stroke-dasharray="`${segment.length} ${circumference}`"
                        :stroke-dashoffset="segment.offset"
                        transform="rotate(-90 200 94)"
                    />
                    <g
                        v-for="item in callouts"
                        :key="item.status"
                        :data-status="item.status"
                    >
                        <polyline
                            :points="`${item.x},${item.y} ${item.elbowX},${item.elbowY} ${item.bendX},${item.labelY} ${item.labelX},${item.labelY}`"
                        />
                        <text
                            class="donut-label"
                            :x="item.labelX"
                            :y="item.labelY - 5"
                            :text-anchor="item.right ? 'end' : 'start'"
                        >
                            {{ item.status }}
                        </text>
                        <text
                            class="donut-count"
                            :x="item.labelX"
                            :y="item.labelY + 15"
                            :text-anchor="item.right ? 'end' : 'start'"
                        >
                            {{ count.format(item.value) }}
                        </text>
                    </g>
                    <text
                        class="donut-total"
                        :style="{
                            fontSize:
                                recommendations >= 100000 ? '16px' : undefined,
                        }"
                        x="200"
                        y="94"
                        text-anchor="middle"
                        dominant-baseline="central"
                    >
                        {{ count.format(recommendations) }}
                    </text>
                </svg>
                <span class="sr-only"
                    >Total {{ count.format(recommendations) }} saran</span
                >
                <ul class="eselon-legend">
                    <li v-for="status in statuses" :key="status">
                        <i :data-status="status" aria-hidden="true"></i>
                        <abbr :title="names[status]">{{ status }}</abbr>
                        <strong>{{
                            count.format(statusCounts[status].count)
                        }}</strong>
                    </li>
                </ul>
            </section>

            <section class="eselon-panel">
                <h2 class="dashboard-widget-title">SLA PIC saran belum selesai</h2>
                <p class="eselon-chart-description">
                    Hari kerja PIC sejak saran dibuat, dijeda saat pemeriksaan.
                </p>
                <DashboardAgeChart :values="ages" />
            </section>
        </div>
        <section class="eselon-panel">
            <h2 class="dashboard-widget-title">Tindak lanjut per unit</h2>
            <div
                class="eselon-table-scroll"
                tabindex="0"
                role="region"
                aria-label="Tindak lanjut per unit"
            >
                <table>
                    <thead>
                        <tr>
                            <th
                                v-for="column in columns"
                                :key="column.key"
                                scope="col"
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
                    <tbody>
                        <tr v-for="row in sortedRows" :key="row.unit_id">
                            <th scope="row">
                                <button
                                    v-if="
                                        selectedUnit !==
                                            String(row.unit_id || parentId) &&
                                        (row.unit_id || parentId)
                                    "
                                    type="button"
                                    class="eselon-unit"
                                    :disabled="busy"
                                    :aria-label="`Filter dasbor untuk ${row.unit}`"
                                    @click="emit('selectUnit', row.unit_id)"
                                >
                                    <ChevronRight
                                        :size="16"
                                        aria-hidden="true"
                                    />{{ row.unit }}
                                </button>
                                <span v-else>{{ row.unit }}</span>
                            </th>
                            <td>{{ count.format(row.recommendations) }}</td>
                            <td v-for="status in statuses" :key="status">
                                {{ count.format(row.statuses[status].count) }}
                            </td>
                            <td>
                                {{ percent.format(row.completed_percent) }}%
                            </td>
                            <td>{{ count.format(row.unfinished) }}</td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td colspan="7" class="eselon-empty">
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
.eselon-panel h2 {
    margin-bottom: 0.875rem;
}
.eselon-table-scroll {
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 0.35rem;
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
.eselon-unit {
    display: flex;
    min-height: 2.75rem;
    align-items: center;
    gap: 0.375rem;
    color: var(--link);
    text-align: start;
    cursor: pointer;
}
.eselon-unit svg {
    flex: none;
}
.eselon-unit:hover {
    text-decoration: underline;
    text-underline-offset: 0.2em;
}
.eselon-empty {
    color: var(--muted-foreground);
    padding-block: 1rem;
}
.eselon-donut {
    display: block;
    width: 100%;
    max-width: 29rem;
    margin-inline: auto;
}
.eselon-donut circle {
    fill: none;
    stroke-width: 42;
}
.donut-track {
    stroke: var(--muted);
}
.eselon-donut [data-status='SS'] {
    color: var(--chart-status-ss);
}
.eselon-donut [data-status='BSS'] {
    color: var(--chart-status-bss);
}
.eselon-donut [data-status='BTL'] {
    color: var(--chart-status-btl);
}
.donut-segment,
.eselon-donut polyline {
    stroke: currentColor;
}
.eselon-donut polyline {
    fill: none;
    stroke-width: 1.15;
    stroke-linejoin: round;
}
.donut-label {
    fill: var(--muted-foreground);
    font-size: 15px;
}
.donut-count {
    fill: var(--foreground);
    font-size: 15px;
    font-weight: 650;
}
.donut-total {
    fill: var(--foreground);
    font-size: 25px;
    font-weight: 700;
    letter-spacing: -0.035em;
}
.eselon-legend [data-status='SS'] {
    background: var(--chart-status-ss);
}
.eselon-legend [data-status='BSS'] {
    background: var(--chart-status-bss);
}
.eselon-legend [data-status='BTL'] {
    background: var(--chart-status-btl);
}
.eselon-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 0.375rem 1rem;
    justify-content: center;
    margin-top: 0.875rem;
    font-size: 0.8125rem;
}
.eselon-legend li {
    display: flex;
    gap: 0.35rem;
    align-items: center;
}
.eselon-legend i {
    width: 0.625rem;
    height: 0.625rem;
    border-radius: 0.15rem;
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
