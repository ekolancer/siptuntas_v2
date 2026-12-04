<script setup lang="ts">
import { vDashboardMotion } from '@/directives/dashboardMotion';
import { computed, ref } from 'vue';
import DashboardChart from './DashboardChart.vue';
import { money } from '@/composables/useAccess';
const props = defineProps<{
    title: string;
    mode: 'count' | 'amount';
    items: { count: number; amount: string }[];
}>();
const labels = ['Sesuai Saran', 'Belum Sesuai Saran', 'Belum Ditindaklanjuti'];
const codes = ['SS', 'BSS', 'BTL'];
const active = ref<number | null>(null);
const values = computed(() =>
    props.items.map((item) =>
        props.mode === 'amount' ? Number(item.amount) : item.count,
    ),
);
const total = computed(() =>
    values.value.reduce((sum, value) => sum + value, 0),
);
const percent = (value: number) =>
    new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(
        total.value ? (value / total.value) * 100 : 0,
    );
const compactMoney = (value: number) =>
    'Rp' +
    new Intl.NumberFormat('id-ID', {
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(value);
</script>

<template>
    <section class="status-widget">
        <header>
            <h2 class="dashboard-widget-title">{{ title }}</h2>
            <span>{{ mode === 'count' ? 'Jumlah saran' : 'Nilai acuan' }}</span>
        </header>
        <div class="status-plot">
            <div class="status-ring">
                <DashboardChart
                    v-if="total"
                    kind="doughnut"
                    :values="values"
                    :labels="labels"
                    :label="title"
                    :currency="mode === 'amount'"
                    :active-index="active"
                />
                <div v-else class="status-ring-empty" aria-hidden="true"></div>
                <div
                    v-dashboard-motion="total"
                    class="status-center"
                    aria-hidden="true"
                >
                    <strong>{{
                        mode === 'amount' ? compactMoney(total) : total
                    }}</strong
                    ><span>{{
                        mode === 'amount' ? 'Total nilai saran' : 'Total saran'
                    }}</span>
                </div>
            </div>
            <div class="status-legend" aria-label="Sorot status pada grafik">
                <button
                    v-for="(item, index) in items"
                    :key="codes[index]"
                    type="button"
                    :data-status="codes[index]"
                    :aria-pressed="active === index"
                    :aria-label="'Sorot ' + labels[index]"
                    @click="active = active === index ? null : index"
                >
                    <i aria-hidden="true"></i
                    ><span class="status-name"
                        >{{ codes[index]
                        }}<small>{{ labels[index] }}</small></span
                    ><span class="status-figure"
                        >{{ percent(values[index]) }}%<small>{{
                            mode === 'amount'
                                ? money(item.amount)
                                : item.count + ' saran'
                        }}</small></span
                    >
                </button>
            </div>
        </div>
        <footer>
            {{
                total
                    ? mode === 'amount'
                        ? 'Nilai acuan saran keuangan yang masih berlaku.'
                        : 'Seluruh saran aktif, termasuk saran nonkeuangan.'
                    : 'Belum ada ' +
                      (mode === 'amount' ? 'nilai saran keuangan' : 'saran') +
                      ' pada filter ini. Ubah filter untuk melihat data lainnya.'
            }}
        </footer>
    </section>
</template>

<style scoped>
.status-widget {
    min-width: 0;
    padding: 1.375rem;
    border: 1px solid var(--border);
    border-radius: 0.875rem;
    background: var(--card);
}
header {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 0.75rem;
}

header > span,
footer {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
header > span {
    white-space: nowrap;
}
.status-plot {
    display: grid;
    grid-template-columns: minmax(8rem, 0.85fr) minmax(0, 1.15fr);
    gap: 1.25rem;
    align-items: center;
    padding: 1.5rem 0;
}
.status-ring {
    position: relative;
    height: 12rem;
    min-width: 0;
}
.status-ring-empty {
    width: 10rem;
    height: 10rem;
    border: 1rem solid var(--muted);
    border-radius: 50%;
    margin: 1rem auto;
}
.status-center {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}
.status-center strong {
    font-size: 1.75rem;
    font-weight: 550;
    letter-spacing: -0.04em;
}
.status-center > span {
    font-size: 0.75rem;
    color: var(--muted-foreground);
    margin-top: 0.25rem;
}
.status-legend {
    min-width: 0;
}
.status-legend button {
    display: grid;
    grid-template-columns: 0.5rem minmax(0, 1fr) auto;
    align-items: baseline;
    gap: 0.5rem;
    width: 100%;
    text-align: left;
    padding: 0.8rem 0.5rem;
    min-height: 44px;
    border-bottom: 1px solid var(--border);
    border-radius: 0.375rem;
    cursor: pointer;
    transition: background 180ms ease;
}
.status-legend button:last-child {
    border-bottom-color: transparent;
}
.status-legend button:hover,
.status-legend button[aria-pressed='true'] {
    background: var(--muted);
}
button:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
i {
    height: 0.5rem;
    width: 0.5rem;
    border-radius: 50%;
    background: var(--chart-status-ss);
}
[data-status='BSS'] i {
    background: var(--chart-status-bss);
}
[data-status='BTL'] i {
    background: var(--chart-status-btl);
}
.status-name {
    font-size: 0.8125rem;
    font-weight: 600;
}
small {
    display: block;
    margin-top: 0.25rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
    font-weight: 400;
    line-height: 1.5;
}
.status-figure {
    text-align: right;
    font-size: 1rem;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}
.status-figure small {
    overflow-wrap: anywhere;
    max-width: 10rem;
}
footer {
    border-top: 1px solid var(--border);
    padding-top: 0.875rem;
    line-height: 1.6;
}
@media (max-width: 42rem) {
    .status-widget {
        padding: 1.125rem;
    }
    header {
        flex-wrap: wrap;
    }
    .status-plot {
        grid-template-columns: 1fr;
        gap: 0.5rem;
        padding: 1rem 0;
    }
    .status-ring {
        height: 11rem;
    }
    .status-legend button {
        padding: 0.75rem 0.5rem;
    }
}
@media (prefers-reduced-motion: reduce) {
    .status-legend button {
        transition: none;
    }
}
</style>
