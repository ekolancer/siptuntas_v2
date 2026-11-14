<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{ values: Record<string, number> }>();
const ranges = ['0–90', '91–180', '181–365', '>365'];
const number = new Intl.NumberFormat('id-ID');
const percent = new Intl.NumberFormat('id-ID', {
    style: 'percent',
    maximumFractionDigits: 1,
});
const active = ref<string | null>(null);
const buckets = computed(() =>
    ranges.map((range) => ({
        range,
        value: props.values[`${range} hari`] ?? 0,
    })),
);
const total = computed(() =>
    buckets.value.reduce((sum, bucket) => sum + bucket.value, 0),
);
const activeBucket = computed(() =>
    buckets.value.find(
        (bucket) => bucket.range === active.value && bucket.value > 0,
    ),
);
const step = computed(() => {
    const target = Math.max(...buckets.value.map((bucket) => bucket.value)) / 4;
    if (target <= 1) return 1;

    const magnitude = 10 ** Math.floor(Math.log10(target));
    return (
        ([1, 2, 5, 10].find((factor) => factor * magnitude >= target) ?? 10) *
        magnitude
    );
});
const axisMax = computed(() => step.value * 4);
const ticks = computed(() =>
    [4, 3, 2, 1, 0].map((multiple) => number.format(multiple * step.value)),
);
</script>

<template>
    <div
        class="age-chart"
        role="group"
        aria-label="Jumlah saran belum selesai menurut umur"
    >
        <div class="age-axis" aria-hidden="true">
            <span v-for="tick in ticks" :key="tick">{{ tick }}</span>
        </div>
        <div class="age-plot">
            <div class="age-grid" aria-hidden="true">
                <span v-for="tick in ticks" :key="tick"></span>
            </div>
            <button
                v-for="bucket in buckets"
                :key="bucket.range"
                type="button"
                class="age-column"
                :aria-pressed="active === bucket.range && bucket.value > 0"
                :disabled="bucket.value === 0"
                @click="active = active === bucket.range ? null : bucket.range"
            >
                <span class="age-measure">
                    <span
                        class="age-bar"
                        :style="{
                            height: `${(bucket.value / axisMax) * 100}%`,
                        }"
                    >
                        <strong>{{ number.format(bucket.value) }}</strong>
                    </span>
                </span>
                <span class="age-label"
                    >{{ bucket.range }} <span>hari</span></span
                >
            </button>
        </div>
        <p class="age-note" aria-live="polite">
            <template v-if="activeBucket"
                >{{ activeBucket.range }} hari ·
                {{ percent.format(activeBucket.value / total) }} dari
                total</template
            >
            <template v-else-if="total"
                >{{ number.format(total) }} saran belum selesai</template
            >
            <template v-else>Tidak ada saran belum selesai.</template>
        </p>
    </div>
</template>

<style scoped>
.age-chart {
    --plot-height: 9.5rem;
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    gap: 0 0.625rem;
    padding-top: 1.85rem;
    font-variant-numeric: tabular-nums;
}
.age-axis,
.age-grid {
    display: flex;
    height: var(--plot-height);
    flex-direction: column;
    justify-content: space-between;
}
.age-axis {
    align-items: end;
    color: var(--muted-foreground);
    font-size: 0.6875rem;
    line-height: 0;
}
.age-plot {
    position: relative;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
}
.age-grid {
    position: absolute;
    inset: 0 0 auto;
    pointer-events: none;
}
.age-grid span {
    height: 0;
    border-top: 1px dashed var(--border);
}
.age-grid span:last-child {
    border-top-style: solid;
}
.age-column {
    position: relative;
    min-width: 0;
    border-radius: 0.5rem;
    cursor: pointer;
}
.age-column:disabled {
    cursor: default;
}
.age-column:not(:disabled):hover,
.age-column[aria-pressed='true'] {
    background: var(--surface-selected);
}
.age-column:focus-visible {
    outline: 2px solid var(--ring);
}
.age-measure {
    display: flex;
    height: var(--plot-height);
    align-items: end;
    justify-content: center;
}
.age-bar {
    position: relative;
    width: min(56%, 3.25rem);
    border-radius: 0.3rem 0.3rem 0 0;
    background: var(--chart-1);
}
.age-column:nth-of-type(2) .age-bar {
    background: var(--chart-3);
}
.age-column:nth-of-type(3) .age-bar {
    background: var(--chart-4);
}
.age-column:nth-of-type(4) .age-bar {
    background: var(--chart-5);
}
.age-bar strong {
    position: absolute;
    inset: auto auto calc(100% + 0.25rem) 50%;
    transform: translateX(-50%);
    font-size: 0.8125rem;
    font-weight: 650;
    color: var(--foreground);
}
.age-label {
    display: block;
    padding: 0.5rem 0.125rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.25;
}
.age-label span {
    display: block;
}
.age-note {
    grid-column: 1 / -1;
    margin-top: 0.6875rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
</style>
