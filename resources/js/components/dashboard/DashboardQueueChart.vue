<script setup lang="ts">
import { vDashboardMotion } from '@/directives/dashboardMotion';
import { computed } from 'vue';

const props = defineProps<{
    values: Record<string, number>;
    labels: Record<string, string>;
}>();

const stages = [
    'awaiting_evidence',
    'pic_revision',
    'awaiting_verification',
    'awaiting_validation',
    'verifier_revision',
];

const number = new Intl.NumberFormat('id-ID');
const percent = new Intl.NumberFormat('id-ID', {
    style: 'percent',
    maximumFractionDigits: 1,
});
const rows = computed(() =>
    stages.map((stage) => ({
        stage,
        label: props.labels[stage],
        value: props.values[stage] ?? 0,
    })),
);
const total = computed(() =>
    rows.value.reduce((sum, row) => sum + row.value, 0),
);
const distribution = computed(() =>
    rows.value.map((row) => ({
        ...row,
        share: total.value ? row.value / total.value : 0,
    })),
);
</script>

<template>
    <div class="queue-chart">
        <div class="queue-summary">
            <div class="queue-total">
                <span>Total Saran Dalam Antrean</span>
                <strong v-dashboard-motion="total">{{
                    number.format(total)
                }}</strong>
            </div>
            <div
                v-if="total"
                v-dashboard-motion:horizontal="
                    distribution.map((row) => row.share).join(',')
                "
                class="queue-distribution"
                aria-hidden="true"
            >
                <span
                    v-for="row in distribution"
                    :key="row.stage"
                    class="queue-marker"
                    :data-stage="row.stage"
                    :style="{ inlineSize: `${row.share * 100}%` }"
                ></span>
            </div>
            <p v-else class="queue-empty">Belum ada saran dalam antrean.</p>
        </div>

        <table class="queue-table" aria-label="Rincian antrean saran per tahap">
            <thead>
                <tr>
                    <th scope="col">Tahap</th>
                    <th scope="col" class="queue-number">Jumlah</th>
                    <th v-if="total" scope="col" class="queue-number">Porsi</th>
                </tr>
            </thead>
            <tbody
                v-dashboard-motion="
                    distribution.map((row) => row.value).join(',')
                "
            >
                <tr v-for="row in distribution" :key="row.stage">
                    <th scope="row">
                        <span class="queue-stage">
                            <span
                                class="queue-marker"
                                :data-stage="row.stage"
                                aria-hidden="true"
                            ></span>
                            {{ row.label }}
                        </span>
                    </th>
                    <td class="queue-number queue-count">
                        {{ number.format(row.value) }}
                    </td>
                    <td v-if="total" class="queue-number queue-share">
                        {{ percent.format(row.share) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
.queue-chart {
    container-type: inline-size;
    display: flex;
    flex: 1;
    min-inline-size: 0;
    flex-direction: column;
    gap: 0.625rem;
    margin-block-start: 0.75rem;
    font-variant-numeric: tabular-nums;
}

.queue-summary {
    display: grid;
    gap: 0.5rem;
    padding: 0.625rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    background: var(--surface-subtle);
}

.queue-total {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.5rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    overflow-wrap: anywhere;
}

.queue-total strong {
    color: var(--foreground);
    font-size: 1rem;
    line-height: 1.25;
}

.queue-distribution {
    display: flex;
    block-size: 0.625rem;
    overflow: hidden;
    border-radius: 0.25rem;
    background: var(--muted);
}

.queue-marker {
    background: var(--chart-1);
}

.queue-marker[data-stage='pic_revision'] {
    background: var(--chart-4);
}

.queue-marker[data-stage='awaiting_verification'] {
    background: var(--chart-2);
}

.queue-marker[data-stage='awaiting_validation'] {
    background: var(--chart-3);
}

.queue-marker[data-stage='verifier_revision'] {
    background: var(--chart-5);
}

.queue-table {
    flex: 1;
    inline-size: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    font-size: 0.75rem;
    text-align: start;
}

.queue-table :is(th, td) {
    padding: 0.5rem 0.375rem;
    overflow-wrap: anywhere;
}

.queue-table th:first-child {
    text-align: start;
}

.queue-table thead {
    color: var(--muted-foreground);
}

.queue-table tbody tr {
    border-block-start: 1px solid var(--border);
}

.queue-stage {
    display: grid;
    grid-template-columns: 0.5rem minmax(0, 1fr);
    align-items: baseline;
    gap: 0.5rem;
    font-weight: 550;
}

.queue-stage .queue-marker {
    block-size: 0.5rem;
    border-radius: 0.125rem;
}

.queue-number {
    inline-size: clamp(3.25rem, 16cqi, 5rem);
    text-align: end;
}

.queue-count {
    color: var(--foreground);
    font-weight: 650;
}

.queue-share,
.queue-empty {
    color: var(--muted-foreground);
}

.queue-empty {
    font-size: 0.75rem;
}

@container (max-width: 18rem) {
    .queue-stage {
        gap: 0.375rem;
    }

    .queue-table :is(th, td) {
        padding-inline: 0.25rem;
    }
}
</style>
