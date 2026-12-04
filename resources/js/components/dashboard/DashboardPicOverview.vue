<script setup lang="ts">
import { vDashboardMotion } from '@/directives/dashboardMotion';
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import ActionButton from '@/components/shared/ActionButton.vue';

const props = defineProps<{
    queues: Record<string, number>;
    items: {
        finding_id: number;
        recommendation_id: number;
        report_number: string | null;
        source: string;
        stage: string;
        group: string;
        sla_days?: number;
        days_remaining?: number;
        days_overdue?: number;
        sla_status?: string;
    }[];
    stageLabels: Record<string, string>;
    counts: number[];
}>();

const stages = {
    awaiting_evidence: 'Belum diajukan',
    pic_revision: 'Perlu perbaikan',
    awaiting_verification: 'Menunggu pemeriksaan',
};
const statuses = ['SS', 'BSS', 'BTL'];
const active = ref<string | null>(null);
watch(
    () => props.items,
    () => {
        active.value = null;
    },
);
const matching = computed(() =>
    props.items.filter((item) => !active.value || item.group === active.value),
);
const shown = computed(() =>
    [...matching.value]
        .sort((a, b) => (a.days_remaining ?? 60) - (b.days_remaining ?? 60))
        .slice(0, 10),
);
const queueTotal = computed(() =>
    active.value
        ? (props.queues[active.value] ?? 0)
        : Object.values(props.queues).reduce((sum, value) => sum + value, 0),
);
const total = computed(() =>
    props.counts.reduce((sum, value) => sum + value, 0),
);
const number = new Intl.NumberFormat('id-ID');
const percentage = new Intl.NumberFormat('id-ID', {
    style: 'percent',
    maximumFractionDigits: 1,
});
const segments = computed(() => {
    let start = 0;
    return props.counts.map((value, index) => {
        const fraction = total.value ? value / total.value : 0;
        const segment = {
            status: statuses[index],
            value,
            fraction,
            start,
            end: start + fraction,
        };
        start += fraction;
        return segment;
    });
});
const ring = computed(() =>
    total.value
        ? `conic-gradient(${segments.value
              .map(
                  ({ status, start, end }) =>
                      `var(--chart-status-${status.toLowerCase()}) ${start * 100}% ${end * 100}%`,
              )
              .join(', ')})`
        : 'var(--muted)',
);
</script>

<template>
    <div class="pic-overview">
        <div class="pic-widgets">
            <section class="pic-panel">
                <h2 class="dashboard-widget-title">
                    Antrean Tindak Lanjut PIC
                </h2>
                <ul class="pic-queues">
                    <li v-for="(label, stage) in stages" :key="stage">
                        <button
                            type="button"
                            :aria-pressed="active === stage"
                            @click="active = active === stage ? null : stage"
                        >
                            <span>{{ label }}</span>
                            <strong v-dashboard-motion="queues[stage]">{{
                                number.format(queues[stage] ?? 0)
                            }}</strong>
                            <ChevronRight :size="16" aria-hidden="true" />
                        </button>
                    </li>
                </ul>
            </section>
            <section class="pic-panel">
                <h2 class="dashboard-widget-title">
                    Distribusi Saran Per Status
                </h2>
                <div class="pic-status">
                    <div
                        v-dashboard-motion:ring="ring"
                        class="pic-ring"
                        :style="{ background: ring }"
                        aria-hidden="true"
                    >
                        <strong>{{ number.format(total) }}</strong>
                        <span
                            v-for="segment in segments.filter(
                                (item) => item.fraction >= 0.085,
                            )"
                            :key="segment.status"
                            :data-status="segment.status"
                            :style="{
                                left: `${50 + 37 * Math.sin(Math.PI * (segment.start + segment.end))}%`,
                                top: `${50 - 37 * Math.cos(Math.PI * (segment.start + segment.end))}%`,
                            }"
                            >{{ percentage.format(segment.fraction) }}</span
                        >
                    </div>
                    <dl
                        v-dashboard-motion="counts.join(',')"
                        class="pic-legend"
                        :aria-label="`Total ${number.format(total)} saran`"
                    >
                        <div v-for="segment in segments" :key="segment.status">
                            <dt>
                                <i
                                    :data-status="segment.status"
                                    aria-hidden="true"
                                ></i
                                >{{ segment.status }}
                            </dt>
                            <dd>{{ number.format(segment.value) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>
        <section class="pic-panel">
            <h2 class="dashboard-widget-title">
                Daftar Saran Untuk Tindak Lanjut
            </h2>
            <p
                v-if="active || queueTotal > shown.length"
                class="pic-result"
                role="status"
            >
                <span v-if="active"
                    >{{ stages[active as keyof typeof stages] }} ·
                </span>
                {{ number.format(shown.length) }} dari
                {{ number.format(queueTotal) }} saran
            </p>
            <div
                class="pic-table"
                role="region"
                aria-label="Daftar Saran Untuk Tindak Lanjut"
                tabindex="0"
            >
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Nomor laporan</th>
                            <th scope="col" class="pic-table-centered">
                                Sumber
                            </th>
                            <th scope="col" class="pic-table-centered">
                                Tahap
                            </th>
                            <th scope="col" class="pic-table-centered">
                                Tenggat Waktu
                            </th>
                            <th scope="col" class="pic-table-centered">Aksi</th>
                        </tr>
                    </thead>
                    <tbody v-dashboard-motion="shown">
                        <tr v-for="item in shown" :key="item.recommendation_id">
                            <th scope="row">
                                {{ item.report_number || 'Belum bernomor' }}
                            </th>
                            <td class="pic-table-centered">
                                {{ item.source }}
                            </td>
                            <td class="pic-table-centered">
                                {{ stageLabels[item.stage] ?? item.stage }}
                            </td>
                            <td class="pic-table-centered">
                                <span
                                    class="pic-sla-status"
                                    :data-status="item.sla_status ?? 'normal'"
                                >
                                    {{ item.sla_status ?? '—' }} ·
                                    {{
                                        (item.days_overdue ?? 0) > 0
                                            ? `Terlambat ${item.days_overdue} hari`
                                            : item.days_remaining === 0
                                              ? 'Tenggat hari ini'
                                              : `Sisa ${item.days_remaining ?? 60} hari`
                                    }}
                                </span>
                            </td>
                            <td class="pic-table-centered">
                                <ActionButton as-child variant="primary"
                                    ><Link
                                        :href="`/temuan/${item.finding_id}`"
                                        class="pic-open-action"
                                        :aria-label="`Buka laporan ${item.report_number || 'tanpa nomor'}`"
                                        ><span>Buka laporan</span
                                        ><ChevronRight
                                            :size="14"
                                            aria-hidden="true" /></Link
                                ></ActionButton>
                            </td>
                        </tr>
                        <tr v-if="!shown.length">
                            <td colspan="5">
                                Tidak ada saran yang memerlukan tindak lanjut.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>

<style scoped>
.pic-overview {
    container-type: inline-size;
    margin-top: 1rem;
}
.pic-widgets {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.875rem;
    margin-bottom: 0.875rem;
}
.pic-panel {
    min-width: 0;
    padding: var(--layout-section-padding);
    border: 1px solid var(--border);
    border-radius: 0.875rem;
    background: var(--card);
}
h2 {
    margin-bottom: 0.875rem;
}
.pic-queues {
    display: grid;
    gap: 0.5rem;
}
.pic-queues button {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto auto;
    align-items: center;
    gap: 0.625rem;
    width: 100%;
    min-height: 2.75rem;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    text-align: start;
    cursor: pointer;
    transition:
        background-color 150ms ease,
        border-color 150ms ease;
}
.pic-queues button svg {
    transition: rotate 180ms cubic-bezier(0.16, 1, 0.3, 1);
}
.pic-queues button[aria-pressed='true'] svg {
    rotate: 90deg;
}
@media (prefers-reduced-motion: reduce) {
    .pic-queues button svg {
        transition: none;
    }
}
.pic-queues button:hover,
.pic-queues button[aria-pressed='true'] {
    background: var(--surface-selected);
    border-color: var(--ring);
}
.pic-queues strong {
    min-width: 2.25rem;
    padding-inline: 0.375rem;
    border-radius: 0.3rem;
    background: var(--muted);
    text-align: center;
    font-variant-numeric: tabular-nums;
}
.pic-status {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(4rem, 1fr);
    align-items: center;
    gap: clamp(0.75rem, 3cqi, 2rem);
}
.pic-ring {
    position: relative;
    display: grid;
    place-items: center;
    width: min(100%, 13rem);
    aspect-ratio: 1;
    margin-inline: auto;
    border-radius: 50%;
    font-variant-numeric: tabular-nums;
}
.pic-ring strong {
    display: grid;
    place-items: center;
    width: 50%;
    aspect-ratio: 1;
    border-radius: 50%;
    background: var(--card);
    font-size: clamp(1rem, 3cqi, 1.75rem);
}
.pic-ring span {
    position: absolute;
    transform: translate(-50%, -50%);
    color: var(--primary-foreground);
    font-weight: 700;
    font-size: clamp(0.625rem, 1.4cqi, 0.875rem);
}
.pic-ring span[data-status='BSS'] {
    color: var(--foreground);
}
.pic-legend div,
.pic-legend dt {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.pic-legend div {
    justify-content: space-between;
    padding-block: 0.5rem;
    font-variant-numeric: tabular-nums;
}
.pic-legend div + div {
    border-top: 1px solid var(--border-subtle);
}
.pic-legend i {
    width: 0.75rem;
    height: 0.75rem;
    border-radius: 0.2rem;
}
.pic-legend [data-status='SS'] {
    background: var(--chart-status-ss);
}
.pic-legend [data-status='BSS'] {
    background: var(--chart-status-bss);
}
.pic-legend [data-status='BTL'] {
    background: var(--chart-status-btl);
}
.pic-result {
    margin-bottom: 0.5rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.pic-table {
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
}
.pic-table :deep(.sip-tuntas-button) {
    min-height: 1.875rem;
    height: 1.875rem;
    padding-inline: 0.625rem;
    border-radius: 0.4rem;
    font-size: 0.75rem;
    font-weight: 600;
    box-shadow: 0 1px 3px color-mix(in srgb, var(--primary) 16%, transparent);
    transition:
        background-color 150ms ease,
        box-shadow 150ms ease;
}
.pic-table :deep(.sip-tuntas-button:hover) {
    box-shadow: 0 2px 6px color-mix(in srgb, var(--primary) 22%, transparent);
}
.pic-open-action {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    text-decoration: none;
}
.pic-open-action:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 3px;
}
.pic-sla-status {
    display: inline-flex;
    align-items: center;
    min-height: 1.6rem;
    padding-inline: 0.55rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--muted);
    font-size: 0.75rem;
    white-space: nowrap;
}
.pic-sla-status[data-status='Kritis'] {
    border-color: color-mix(in srgb, var(--warning) 32%, var(--border));
    background: color-mix(in srgb, var(--warning) 10%, var(--card));
    color: var(--warning);
}
.pic-sla-status[data-status='Lewat SLA'] {
    border-color: color-mix(in srgb, var(--destructive) 32%, var(--border));
    background: color-mix(in srgb, var(--destructive) 10%, var(--card));
    color: var(--destructive);
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8125rem;
}
th,
td {
    padding: 0.5rem 0.75rem;
    text-align: start;
}
.pic-table .pic-table-centered {
    text-align: center;
}
tbody td.pic-table-centered {
    text-align: center;
}
tbody tr + tr {
    border-top: 1px solid var(--border-subtle);
}
tbody tr:hover {
    background: var(--surface-subtle);
}
tbody th[scope='row'] {
    max-width: 15rem;
    overflow-wrap: anywhere;
    font-weight: 650;
}
tbody td:last-child {
    width: 1%;
    white-space: nowrap;
}
thead {
    background: var(--muted);
}
thead tr,
tbody tr + tr {
    border-top: 1px solid var(--border-subtle);
}
th:first-child {
    white-space: nowrap;
}
@container (width < 42rem) {
    .pic-widgets {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
