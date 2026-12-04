<script setup lang="ts">
import { CircleAlert, CircleCheck, Clock, Target, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { computed, onMounted, ref } from 'vue';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';

const props = defineProps<{
    preview?: boolean;
    summary: {
        critical_label: string;
        rows: {
            eselon1: string;
            eselon2: string;
            critical: number;
            overdue: number;
        }[];
        totals: { critical: number; overdue: number };
    } | null;
}>();

const open = ref(false);
function showModal() {
    open.value = true;
}

defineExpose({ showModal });
onMounted(() => {
    if (!props.preview) showModal();
});

const hasOverdue = computed(() => (props.summary?.totals.overdue ?? 0) > 0);

// Urutkan dari yang paling mendesak agar langkah pertama jelas.
const sortedRows = computed(() =>
    [...(props.summary?.rows ?? [])].sort(
        (a, b) => b.overdue - a.overdue || b.critical - a.critical,
    ),
);
const topRow = computed(() => {
    const row = sortedRows.value[0];
    return row && (row.overdue || row.critical) ? row : null;
});

const headline = computed(() =>
    hasOverdue.value
        ? `Ada Saran Sudah Lewat Batas Waktu`
        : `Ada Saran Kritis Menunggu Anda`,
);
const message = computed(() =>
    hasOverdue.value
        ? 'Saran-saran ini telah melewati batas waktu dan terus tercatat sebagai keterlambatan di unit Anda. Mulai dari yang paling mendesak.'
        : 'Batas waktu semakin dekat. Tindak lanjuti saran kritis sekarang, selagi masih tepat waktu.',
);
</script>

<template>
    <DialogRoot
        v-if="summary && (summary.totals.critical || summary.totals.overdue)"
        v-model:open="open"
    >
        <DialogPortal>
            <DialogOverlay class="sla-overlay" />
            <DialogContent class="sla-panel">
                <DialogClose as-child>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        class="sla-close"
                        aria-label="Tutup pengingat SLA"
                    >
                        <X :size="20" aria-hidden="true" />
                    </Button>
                </DialogClose>
                <!-- Sisi kiri: pesan utama + angka -->
                <aside class="sla-hero" :class="{ 'is-overdue': hasOverdue }">
                    <span class="sla-glow" aria-hidden="true" />

                    <div class="sla-badge">
                        <span class="sla-live" aria-hidden="true" />
                        Pengingat Penyelesaian Saran
                    </div>

                    <div class="sla-icon-wrap" aria-hidden="true">
                        <component
                            :is="hasOverdue ? CircleAlert : Clock"
                            class="sla-icon"
                        />
                    </div>

                    <DialogTitle class="sla-title">{{ headline }}</DialogTitle>
                    <DialogDescription class="sla-description">{{
                        message
                    }}</DialogDescription>

                    <dl class="sla-stats">
                        <div class="sla-stat sla-stat--overdue">
                            <dt>Lewat Batas Waktu</dt>
                            <dd>{{ summary.totals.overdue }}</dd>
                        </div>
                        <div class="sla-stat sla-stat--critical">
                            <dt>Kritis</dt>
                            <dd>{{ summary.totals.critical }}</dd>
                        </div>
                    </dl>

                    <p v-if="topRow" class="sla-next">
                        <Target class="sla-next-icon" aria-hidden="true" />
                        <span>Simulasi Data <strong>Dummy</strong></span>
                    </p>
                </aside>

                <!-- Sisi kanan: rincian -->
                <section class="sla-detail" aria-label="Rincian saran per unit">
                    <header class="sla-detail-heading">
                        <div>
                            <h3>Rincian per unit</h3>
                            <p>{{ summary.critical_label }}</p>
                        </div>
                    </header>

                    <div
                        class="sla-table-wrap"
                        tabindex="0"
                        role="region"
                        aria-label="Tabel rincian saran per unit"
                    >
                        <table class="sla-table">
                            <thead>
                                <tr>
                                    <th scope="col">Unit kerja</th>
                                    <th scope="col">Lewat Batas<br />Waktu</th>
                                    <th scope="col">Kritis</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="(row, index) in sortedRows"
                                    :key="index"
                                    :class="{
                                        'is-overdue': row.overdue,
                                        'is-critical':
                                            !row.overdue && row.critical,
                                    }"
                                >
                                    <th scope="row">
                                        <span>{{ row.eselon2 }}</span>
                                        <small>{{ row.eselon1 }}</small>
                                    </th>
                                    <td>
                                        <span
                                            class="sla-pill sla-pill--overdue"
                                            :class="{ 'is-zero': !row.overdue }"
                                            >{{ row.overdue }}</span
                                        >
                                    </td>
                                    <td>
                                        <span
                                            class="sla-pill sla-pill--critical"
                                            :class="{
                                                'is-zero': !row.critical,
                                            }"
                                            >{{ row.critical }}</span
                                        >
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p class="sla-hint">
                        <CircleCheck class="sla-hint-icon" aria-hidden="true" />
                        Setiap saran yang Anda selesaikan langsung mengurangi
                        daftar ini.
                    </p>
                </section>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>

<style scoped>
/* ---------- Overlay & panel ---------- */
.sla-overlay {
    position: fixed;
    inset: 0;
    z-index: 60;
    background:
        radial-gradient(
            60rem 30rem at 50% 110%,
            color-mix(in srgb, var(--brand-accent) 16%, transparent),
            transparent 70%
        ),
        var(--overlay);
}
.sla-overlay[data-state='open'] {
    animation: sla-fade 0.3s ease both;
}
.sla-overlay[data-state='closed'] {
    animation: sla-fade 0.2s ease reverse both;
}

.sla-panel {
    --sla-pad: clamp(1.25rem, 3.4vw, 2.25rem);
    position: fixed;
    inset: 0;
    z-index: 61;
    display: grid;
    grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.45fr);
    grid-template-rows: auto;
    width: min(63.8rem, calc(100% - 2rem));
    height: fit-content;
    max-height: calc(100dvh - 2rem);
    margin: auto;
    overflow: auto;
    overscroll-behavior: contain;
    border: 1px solid var(--border);
    border-radius: 1.5rem;
    background: var(--card);
    color: var(--foreground);
    box-shadow:
        var(--shadow-2xl),
        0 0 0 1px color-mix(in srgb, var(--foreground) 4%, transparent);
}
.sla-panel[data-state='open'] {
    animation: sla-in 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.sla-panel[data-state='closed'] {
    animation: sla-out 0.2s ease-in both;
}

.sla-close {
    position: sticky;
    inset-block-start: 0.75rem;
    z-index: 3;
    grid-area: 1 / 1 / -1 / -1;
    align-self: start;
    justify-self: end;
    margin: var(--sla-pad) var(--sla-pad) 0 0;
    width: 44px;
    height: 44px;
    background: var(--card);
    color: var(--foreground);
}

/* ---------- Hero ---------- */
.sla-hero {
    --sla-danger: color-mix(
        in srgb,
        var(--destructive) 55%,
        var(--inverse-foreground)
    );
    position: relative;
    isolation: isolate;
    display: flex;
    grid-area: 1 / 1;
    flex-direction: column;
    gap: 0;
    min-width: 0;
    padding: var(--sla-pad);
    overflow: hidden;
    background: var(--inverse);
    color: var(--inverse-foreground);
}
.sla-hero.is-overdue {
    --sla-tone: var(--sla-danger);
}

.sla-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: -1;
    background-image:
        linear-gradient(var(--inverse-border) 1px, transparent 1px),
        linear-gradient(90deg, var(--inverse-border) 1px, transparent 1px);
    background-size: 28px 28px;
    opacity: 0.4;
    mask-image: radial-gradient(120% 90% at 0% 0%, black, transparent 72%);
}
.sla-glow {
    position: absolute;
    top: -9rem;
    right: -8rem;
    z-index: -1;
    width: 22rem;
    height: 22rem;
    border-radius: 50%;
    background: radial-gradient(
        closest-side,
        color-mix(
            in srgb,
            var(--sla-tone, var(--brand-accent)) 55%,
            transparent
        ),
        transparent
    );
}

.sla-badge {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: 0.5rem;
    padding: 0.3rem 0.75rem;
    border: 1px solid var(--inverse-border);
    border-radius: 999px;
    background: color-mix(in srgb, var(--inverse-foreground) 7%, transparent);
    color: var(--inverse-muted);
    font-size: 0.75rem;
    font-weight: 650;
    letter-spacing: 0.04em;
}
.sla-live {
    flex: none;
    width: 0.5rem;
    height: 0.5rem;
    border-radius: 50%;
    background: var(--sla-tone, var(--brand-accent));
}
.sla-sample {
    padding-left: 0.5rem;
    border-left: 1px solid var(--inverse-border);
    font-weight: 500;
}

.sla-icon-wrap {
    position: relative;
    display: grid;
    place-items: center;
    width: 3.5rem;
    height: 3.5rem;
    margin-top: 1.5rem;
    border: 1px solid
        color-mix(
            in srgb,
            var(--sla-tone, var(--brand-accent)) 45%,
            transparent
        );
    border-radius: 1rem;
    background: color-mix(
        in srgb,
        var(--sla-tone, var(--brand-accent)) 16%,
        transparent
    );
    color: var(--sla-tone, var(--brand-accent));
}
.sla-icon {
    width: 1.75rem;
    height: 1.75rem;
}

.sla-title {
    margin-top: 1.25rem;
    font-size: clamp(1.6rem, 3.2vw, 2.3rem);
    font-weight: 760;
    line-height: 1.08;
    letter-spacing: -0.04em;
    text-wrap: balance;
}
.sla-description {
    margin-top: 0.875rem;
    color: var(--inverse-muted);
    font-size: 0.875rem;
    line-height: 1.65;
    text-wrap: pretty;
}

.sla-stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
    margin-top: 1.5rem;
}
.sla-stat {
    padding: 0.875rem 1rem;
    border: 1px solid var(--inverse-border);
    border-radius: 1rem;
    background: color-mix(in srgb, var(--inverse-foreground) 6%, transparent);
}
.sla-stat dt {
    color: var(--inverse-muted);
    font-size: 0.75rem;
    font-weight: 650;
    letter-spacing: 0.02em;
}
.sla-stat dd {
    margin-top: 0.125rem;
    font-size: clamp(2.25rem, 5vw, 3.25rem);
    font-weight: 780;
    line-height: 1.05;
    letter-spacing: -0.04em;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.sla-stat--overdue dd {
    color: var(--sla-danger);
}
.sla-stat--critical dd {
    color: var(--brand-accent);
}

.sla-next {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 1.25rem;
    padding: 0.625rem 0.875rem;
    border-radius: 0.75rem;
    background: color-mix(
        in srgb,
        var(--sla-tone, var(--brand-accent)) 14%,
        transparent
    );
    color: var(--inverse-foreground);
    font-size: 0.8125rem;
    line-height: 1.4;
}
.sla-next-icon {
    width: 1rem;
    height: 1rem;
    flex-shrink: 0;
    color: var(--sla-tone, var(--brand-accent));
}

/* ---------- Detail ---------- */
.sla-detail {
    display: flex;
    grid-area: 1 / 2;
    flex-direction: column;
    gap: 1rem;
    min-width: 0;
    padding: var(--sla-pad);
}
.sla-detail-heading {
    min-height: 44px;
    padding-inline-end: 3.5rem;
}
.sla-detail-heading h3 {
    font-size: 1.125rem;
    font-weight: 720;
    letter-spacing: -0.01em;
}
.sla-detail-heading p {
    margin-top: 0.125rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
}
.sla-count {
    flex-shrink: 0;
    padding: 0.2rem 0.65rem;
    border-radius: 999px;
    background: var(--secondary);
    color: var(--secondary-foreground);
    font-size: 0.75rem;
    font-weight: 650;
}

.sla-table-wrap {
    max-height: min(42dvh, 22rem);
    overflow: auto;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--card);
}
.sla-table-wrap:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.sla-table {
    width: 100%;
    table-layout: auto;
    border-spacing: 0;
    font-size: 0.8125rem;
}
.sla-table thead th {
    position: sticky;
    top: 0;
    z-index: 1;
    padding: 0.65rem 0.875rem;
    border-bottom: 1px solid var(--border);
    background: var(--surface-subtle);
    color: var(--muted-foreground);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-align: left;
    text-transform: uppercase;
}
.sla-table tbody th,
.sla-table tbody td {
    padding: 0.7rem 0.875rem;
    border-bottom: 1px solid var(--border-subtle);
    text-align: left;
    overflow-wrap: anywhere;
}
.sla-table tbody tr:last-child > * {
    border-bottom: 0;
}
.sla-table tbody tr {
    transition: background-color 0.15s ease;
}
.sla-table tbody tr:hover {
    background: var(--surface-subtle);
}
.sla-table tbody th span {
    display: block;
    overflow-wrap: anywhere;
    font-weight: 650;
    line-height: 1.35;
}
.sla-table tbody th small {
    display: block;
    margin-top: 0.125rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 400;
}
.sla-table tr.is-overdue > th:first-child {
    box-shadow: inset 3px 0 0 var(--destructive);
}
.sla-table tr.is-critical > th:first-child {
    box-shadow: inset 3px 0 0 var(--warning);
}
.sla-table tr > :not(:first-child) {
    text-align: center;
    overflow-wrap: anywhere;
}
.sla-table tr > :not(:first-child) {
    width: 1%;
    white-space: nowrap;
    padding-inline: 0.625rem;
}
.sla-table tr > :first-child {
    width: auto;
}

.sla-pill {
    white-space: nowrap;
    display: inline-grid;
    place-items: center;
    max-width: 100%;
    min-width: min(2.25rem, 100%);
    padding: 0.2rem 0.375rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: 0.8125rem;
    font-weight: 750;
    font-variant-numeric: tabular-nums;
}
.sla-pill--overdue {
    border-color: var(--destructive-border);
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
}
.sla-pill--critical {
    border-color: var(--warning-border);
    background: var(--warning-surface);
    color: var(--warning-foreground);
}
.sla-pill.is-zero {
    border-color: transparent;
    background: transparent;
    color: var(--muted-foreground);
    font-weight: 500;
}

.sla-hint {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.45;
}
.sla-hint-icon {
    width: 1rem;
    height: 1rem;
    flex-shrink: 0;
    color: var(--success);
}

/* ---------- Animasi ---------- */
@keyframes sla-fade {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}
@keyframes sla-in {
    from {
        opacity: 0;
        transform: translateY(18px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes sla-out {
    from {
        opacity: 1;
        transform: none;
    }
    to {
        opacity: 0;
        transform: translateY(10px) scale(0.98);
    }
}
@keyframes sla-sheet-in {
    from {
        transform: translateY(100%);
    }
    to {
        transform: none;
    }
}
@keyframes sla-sheet-out {
    from {
        transform: none;
    }
    to {
        transform: translateY(100%);
    }
}

@media (max-width: 56rem) {
    .sla-panel {
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: auto auto;
        width: min(42rem, calc(100% - 2rem));
    }
    .sla-hero .sla-badge {
        max-inline-size: calc(100% - 3.5rem);
    }
    .sla-icon-wrap {
        display: none;
    }
    .sla-title {
        margin-top: 0.875rem;
    }
    .sla-detail {
        grid-area: 2 / 1;
    }
    .sla-detail-heading {
        min-height: 0;
        padding-inline-end: 0;
    }
    .sla-table-wrap {
        max-height: none;
        overflow: clip;
    }
    .sla-table thead th {
        position: static;
    }
}

/* ---------- Responsive: bottom sheet di layar kecil ---------- */
@media (width < 48rem) {
    .sla-panel {
        --sla-pad: clamp(1rem, 4vw, 1.5rem);
        inset: auto 0 0 0;
        width: 100%;
        max-height: 92dvh;
        margin: 0;
        border-inline: 0;
        border-bottom: 0;
        border-radius: 1.5rem 1.5rem 0 0;
    }
    .sla-panel[data-state='open'] {
        animation: sla-sheet-in 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    .sla-panel[data-state='closed'] {
        animation: sla-sheet-out 0.25s ease-in both;
    }
    .sla-stats {
        margin-top: 1.125rem;
    }
    .sla-stat {
        padding-inline: 0.625rem;
    }
    .sla-detail {
        padding-bottom: max(var(--sla-pad), env(safe-area-inset-bottom));
    }
    .sla-table :is(th, td) {
        padding-inline: 0.5rem;
    }
    .sla-table thead th:not(:first-child) {
        white-space: normal;
    }
    .sla-hint {
        display: none;
    }
}

/* Keep the reminder usable on narrow phones and short landscape windows. */
@media (width < 30rem) {
    .sla-hero .sla-badge {
        border: 0;
        border-radius: 0;
        padding: 0;
        background: transparent;
        letter-spacing: normal;
    }
    .sla-title {
        font-size: 1.5rem;
        line-height: 1.15;
    }
    .sla-table thead th {
        letter-spacing: 0.02em;
    }
    .sla-table tr > :not(:first-child) {
        padding-inline: 0.375rem;
    }
    .sla-pill {
        min-width: 1.75rem;
    }
}
@media (min-width: 48rem) and (max-height: 40rem) {
    .sla-panel {
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: auto auto;
    }
    .sla-hero {
        padding-block: 1.25rem;
    }
    .sla-icon-wrap {
        display: none;
    }
    .sla-title {
        margin-top: 0.75rem;
        font-size: 1.75rem;
    }
    .sla-hero .sla-badge {
        max-inline-size: calc(100% - 3.5rem);
    }
    .sla-detail {
        grid-area: 2 / 1;
    }
    .sla-detail-heading {
        padding-inline-end: 0;
        min-height: 0;
    }
    .sla-table-wrap {
        max-height: none;
    }
    .sla-table thead th {
        position: static;
    }
}

@media (prefers-reduced-motion: reduce) {
    .sla-panel,
    .sla-overlay {
        animation: none !important;
    }
    .sla-table tbody tr {
        transition: none;
    }
}
</style>
