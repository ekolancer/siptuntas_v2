<script setup lang="ts">
import { vDashboardMotion } from '@/directives/dashboardMotion';
import { computed } from 'vue';

const props = defineProps<{
    values: { name: string; range: string; value: number }[];
}>();

const number = new Intl.NumberFormat('id-ID');
const total = computed(() =>
    props.values.reduce((sum, bucket) => sum + bucket.value, 0),
);
const maximum = computed(() =>
    Math.max(1, ...props.values.map((bucket) => bucket.value)),
);
</script>

<template>
    <div class="age-chart">
        <div class="age-summary">
            <span>Total Saran Belum Selesai</span>
            <strong v-dashboard-motion="total">{{
                number.format(total)
            }}</strong>
        </div>

        <ul
            v-if="values.length"
            class="age-columns"
            role="list"
            aria-label="Rincian menurut sisa waktu"
            :style="{
                gridTemplateColumns: `repeat(${values.length}, minmax(0, 1fr))`,
            }"
        >
            <li
                v-for="(bucket, index) in values"
                :key="index"
                class="age-column"
            >
                <div class="age-plot">
                    <div class="age-scale">
                        <div
                            class="age-measure"
                            :style="{
                                blockSize: `${(bucket.value / maximum) * 100}%`,
                            }"
                        >
                            <span
                                v-if="bucket.value"
                                v-dashboard-motion:vertical="
                                    bucket.value / maximum
                                "
                                class="age-bar"
                                aria-hidden="true"
                            ></span>
                            <strong class="age-value">{{
                                number.format(bucket.value)
                            }}</strong>
                        </div>
                    </div>
                </div>

                <div class="age-category">
                    <strong>{{ bucket.name }}</strong>
                    <span v-if="bucket.range">{{
                        bucket.range.replace(/\s+–\s+/g, '–')
                    }}</span>
                </div>
            </li>
        </ul>
        <p v-else class="age-empty">Belum ada data sisa waktu.</p>
    </div>
</template>

<style scoped>
.age-chart {
    container-type: inline-size;
    display: flex;
    flex: 1;
    min-inline-size: 0;
    flex-direction: column;
    gap: 0.75rem;
    font-variant-numeric: tabular-nums;
}

.age-summary {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    background: var(--surface-subtle);
    color: var(--muted-foreground);
    font-size: 0.75rem;
}

.age-summary strong {
    color: var(--foreground);
    font-size: 1rem;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

.age-columns {
    display: grid;
    flex: 1;
    grid-template-rows: minmax(8rem, 1fr) auto auto;
    margin: 0;
    padding: 0;
    list-style: none;
}

.age-column {
    display: grid;
    min-inline-size: 0;
    grid-row: 1 / -1;
    grid-template-rows: subgrid;
    text-align: center;
}

.age-plot {
    position: relative;
    border-block-end: 1px solid var(--border);
}

.age-scale {
    position: absolute;
    inset: 1.625rem 0 0;
    display: flex;
    align-items: end;
    justify-content: center;
}

.age-measure {
    position: relative;
    display: grid;
    inline-size: 100%;
    justify-items: center;
}

.age-bar {
    inline-size: min(60%, 3.5rem);
    border-radius: 0.375rem 0.375rem 0 0;
    background: var(--chart-2);
}

.age-column:nth-child(2) .age-bar {
    background: var(--chart-4);
}

.age-column:nth-child(3) .age-bar {
    background: var(--chart-3);
}

.age-column:nth-child(4) .age-bar {
    background: var(--destructive);
}

.age-value {
    position: absolute;
    inset-block-end: calc(100% + 0.25rem);
    inset-inline: 0.125rem;
    color: var(--foreground);
    font-size: 0.875rem;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

.age-category {
    display: grid;
    grid-row: span 2;
    grid-template-rows: subgrid;
    row-gap: 0.125rem;
    padding: 0.5rem 0.25rem 0;
    overflow-wrap: anywhere;
    font-size: 0.75rem;
    line-height: 1.3;
}

.age-category strong {
    color: var(--foreground);
    font-weight: 650;
}

.age-category span,
.age-empty {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}

@container (max-width: 18rem) {
    .age-category {
        padding-inline: 0.125rem;
    }

    .age-value {
        font-size: 0.75rem;
    }
}
</style>
