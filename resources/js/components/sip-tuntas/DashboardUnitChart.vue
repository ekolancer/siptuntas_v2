<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

const statuses = ['SS', 'BSS', 'BTL'] as const;
defineProps<{
    rows: {
        unit_id: number;
        unit: string;
        recommendations: number;
        completed_percent: number;
        statuses: Record<(typeof statuses)[number], { count: number }>;
    }[];
    labels: Record<(typeof statuses)[number], string>;
    filters?: { year: string; source: string };
}>();

const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
</script>

<template>
    <p v-if="!rows.length" class="unit-empty">
        Belum ada data unit dalam filter ini.
    </p>
    <template v-else>
        <ul class="unit-legend">
            <li v-for="status in statuses" :key="status" :data-status="status">
                <i aria-hidden="true"></i>{{ labels[status] }}
            </li>
        </ul>
        <ul class="unit-chart">
            <li v-for="row in rows" :key="row.unit_id" class="unit-row">
                <div class="unit-heading">
                    <Link
                        href="/dasbor"
                        :data="{
                            year: filters?.year,
                            source: filters?.source,
                            unit: row.unit_id,
                        }"
                        >{{ row.unit }}</Link
                    >
                    <strong
                        >{{ number.format(row.completed_percent) }}% SS</strong
                    >
                </div>
                <div class="unit-stack" aria-hidden="true">
                    <span
                        v-for="status in statuses"
                        :key="status"
                        :data-status="status"
                        :style="{ flexGrow: row.statuses[status].count }"
                    ></span>
                </div>
                <dl class="unit-counts">
                    <div v-for="status in statuses" :key="status">
                        <dt>{{ status }}</dt>
                        <dd>{{ number.format(row.statuses[status].count) }}</dd>
                    </div>
                    <div>
                        <dt>Total saran</dt>
                        <dd>{{ number.format(row.recommendations) }}</dd>
                    </div>
                </dl>
            </li>
        </ul>
    </template>
</template>

<style scoped>
.unit-legend,
.unit-chart {
    list-style: none;
    padding: 0;
    margin: 0;
}
.unit-legend {
    display: flex;
    flex-wrap: wrap;
    column-gap: 1rem;
    row-gap: 0.375rem;
    margin-block: 0.875rem 0.625rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.unit-legend li {
    display: flex;
    align-items: center;
    gap: 0.375rem;
}
.unit-legend i {
    width: 0.625rem;
    height: 0.625rem;
    border-radius: 0.1875rem;
}
.unit-legend [data-status='SS'] i,
.unit-stack [data-status='SS'] {
    background: var(--chart-status-ss);
}
.unit-legend [data-status='BSS'] i,
.unit-stack [data-status='BSS'] {
    background: var(--chart-status-bss);
}
.unit-legend [data-status='BTL'] i,
.unit-stack [data-status='BTL'] {
    background: var(--chart-status-btl);
}
.unit-row {
    display: grid;
    gap: 0.5rem;
    padding-block: 0.875rem;
    border-top: 1px solid var(--border);
    font-variant-numeric: tabular-nums;
}
.unit-row:last-child {
    padding-bottom: 0;
}
.unit-heading {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: baseline;
    gap: 0.625rem;
    font-size: 0.875rem;
}
.unit-heading a {
    width: fit-content;
    color: var(--link);
    font-weight: 600;
    overflow-wrap: anywhere;
    text-underline-offset: 0.2em;
}
.unit-heading a:hover {
    text-decoration: underline;
}
.unit-heading a:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 3px;
}
.unit-heading strong {
    white-space: nowrap;
}
.unit-stack {
    display: flex;
    overflow: hidden;
    height: 0.625rem;
    border-radius: 0.25rem;
    background: var(--muted);
}
.unit-stack span {
    flex-basis: 0;
}
.unit-counts {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem 0.875rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.unit-counts div {
    display: flex;
    gap: 0.3rem;
}
.unit-counts div:last-child {
    margin-inline-start: auto;
}
.unit-counts dd {
    color: var(--foreground);
    font-weight: 600;
}
.unit-empty {
    margin-top: 0.875rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
}
</style>
