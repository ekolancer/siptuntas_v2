<script setup lang="ts">
import { computed, ref } from 'vue';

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
const selected = ref<string | null>(null);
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
const maximum = computed(() =>
    Math.max(1, ...rows.value.map((row) => row.value)),
);
</script>

<template>
    <ul class="queue-chart">
        <li v-for="row in rows" :key="row.stage" :data-stage="row.stage">
            <button
                type="button"
                class="queue-row"
                :aria-pressed="selected === row.stage && row.value > 0"
                :disabled="row.value === 0"
                @click="selected = selected === row.stage ? null : row.stage"
            >
                <span>{{ row.label }}</span>
                <strong>{{ number.format(row.value) }}</strong>
                <span class="queue-track" aria-hidden="true"
                    ><i
                        :style="{ width: `${(row.value / maximum) * 100}%` }"
                    ></i
                ></span>
                <small v-if="selected === row.stage && row.value"
                    >{{ percent.format(row.value / total) }} dari total
                    antrean</small
                >
            </button>
        </li>
    </ul>
</template>

<style scoped>
.queue-chart {
    display: grid;
    gap: 0.25rem;
    margin: 0.75rem -0.5rem 0;
    padding: 0;
    list-style: none;
}
.queue-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: baseline;
    gap: 0.375rem 0.75rem;
    width: 100%;
    min-height: 2.75rem;
    padding: 0.375rem 0.5rem;
    border-radius: 0.5rem;
    text-align: start;
    font-size: 0.8125rem;
    line-height: 1.35;
    cursor: pointer;
}
.queue-row:disabled {
    cursor: default;
}
.queue-row:not(:disabled):hover,
.queue-row[aria-pressed='true'] {
    background: var(--surface-selected);
}
.queue-row:focus-visible {
    outline: 2px solid var(--ring);
}
.queue-row strong {
    font-size: 0.9375rem;
    font-variant-numeric: tabular-nums;
}
.queue-track {
    grid-column: 1 / -1;
    display: block;
    overflow: hidden;
    height: 0.4375rem;
    border-radius: 0.25rem;
    background: var(--muted);
}
.queue-track i {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--chart-1);
}
[data-stage='awaiting_verification'] .queue-track i,
[data-stage='awaiting_validation'] .queue-track i {
    background: var(--chart-3);
}
[data-stage='pic_revision'] .queue-track i,
[data-stage='verifier_revision'] .queue-track i {
    background: var(--chart-4);
}
.queue-row small {
    grid-column: 1 / -1;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
</style>
