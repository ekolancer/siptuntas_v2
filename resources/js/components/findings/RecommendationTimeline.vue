<script setup lang="ts">
import { computed } from 'vue';
import { Check } from '@lucide/vue';
import type { Recommendation } from '@/types/findings';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { dateTime } from '@/composables/useAccess';
const props = defineProps<{
    recommendation: Recommendation;
    history: Record<string, Record<string, unknown>[]>;
}>();
const steps = [
    {
        title: 'Kirim bukti',
        owner: 'PIC',
        description: 'Lengkapi tindak lanjut dan kirim bukti pendukung.',
    },
    {
        title: 'Verifikasi bukti',
        owner: 'Verifikator',
        description: 'Periksa bukti dan ajukan penilaian SS atau BSS.',
    },
    {
        title: 'Setujui penilaian',
        owner: 'Admin',
        description:
            'Setujui hasil verifikasi atau kembalikan untuk diperbaiki.',
    },
    {
        title: 'Selesai',
        owner: 'Hasil akhir',
        description: 'Saran selesai setelah hasil SS disetujui Admin.',
    },
];
const states: Record<
    string,
    { index: number; title: string; action: string; revision?: boolean }
> = {
    awaiting_evidence: {
        index: 0,
        title: 'Menunggu bukti PIC',
        action: 'PIC melengkapi tindak lanjut dan mengirim bukti untuk saran ini.',
    },
    pic_revision: {
        index: 0,
        title: 'PIC perlu memperbaiki bukti',
        action: 'PIC mengikuti arahan pengembalian, lalu mengirim ulang bukti. Verifikasi dan persetujuan dilakukan kembali.',
        revision: true,
    },
    awaiting_verification: {
        index: 1,
        title: 'Menunggu verifikasi bukti',
        action: 'Verifikator memeriksa pengajuan terbaru, lalu mengajukan hasil penilaian kepada Admin.',
    },
    verifier_revision: {
        index: 1,
        title: 'Verifikator perlu memperbaiki penilaian',
        action: 'Verifikator memperbaiki penilaian sesuai alasan pengembalian, lalu mengajukannya kembali kepada Admin.',
        revision: true,
    },
    awaiting_validation: {
        index: 2,
        title: 'Menunggu persetujuan Admin',
        action: 'Admin memeriksa hasil verifikasi. Hasil BSS dikembalikan ke PIC untuk perbaikan.',
    },
    completed: {
        index: 3,
        title: 'Tindak lanjut saran selesai',
        action: 'Hasil SS sudah disetujui. Tidak ada tindak lanjut yang menunggu pada saran ini.',
    },
};
const current = computed(() => states[props.recommendation.workflow_stage]);
const returned = computed(() => {
    const destination =
        props.recommendation.workflow_stage === 'pic_revision'
            ? 'pic'
            : 'verifier';
    return props.history.returns
        ?.filter(
            (event) =>
                event.destination === destination &&
                Array.isArray(event.recommendation_ids) &&
                event.recommendation_ids
                    .map(Number)
                    .includes(props.recommendation.id),
        )
        .sort((a, b) => Number(b.id ?? 0) - Number(a.id ?? 0))[0];
});
function stepState(index: number) {
    if (!current.value) return 'pending';
    if (index < current.value.index) return 'done';
    if (index === current.value.index)
        return current.value.revision
            ? 'revision'
            : index === 3
              ? 'complete'
              : 'active';
    return 'pending';
}
function stepLabel(index: number) {
    const state = stepState(index);
    if (state === 'done') return 'Sudah dilalui';
    if (state === 'complete') return 'SS disetujui';
    if (state === 'revision') return 'Perlu perbaikan';
    if (state === 'active') return 'Menunggu tindakan';
    return current.value?.revision
        ? 'Menunggu proses ulang'
        : 'Tahap berikutnya';
}
</script>
<template>
    <section
        class="recommendation-timeline"
        aria-label="Alur tindak lanjut saran"
    >
        <header
            class="workflow-current"
            :data-revision="current?.revision || undefined"
        >
            <div class="workflow-copy">
                <h3>
                    {{ current?.title ?? 'Tahap tindak lanjut belum tersedia' }}
                </h3>
                <p>
                    {{
                        current?.action ??
                        'Muat ulang halaman untuk memeriksa status terbaru saran ini.'
                    }}
                </p>
            </div>
            <div v-if="current" class="workflow-current-meta">
                <span class="workflow-position"
                    >Tahap {{ current.index + 1 }} dari {{ steps.length }}</span
                >
                <StatusBadge
                    v-if="recommendation.business_status === 'BTL'"
                    status="BTL"
                />
            </div>
        </header>
        <ol
            aria-label="Tahapan tindak lanjut saran"
            class="recommendation-steps"
        >
            <li
                v-for="(step, index) in steps"
                :key="step.title"
                :data-state="stepState(index)"
                :aria-current="index === current?.index ? 'step' : undefined"
                :title="step.description"
            >
                <div class="step-heading">
                    <span class="step-number" aria-hidden="true"
                        ><Check
                            v-if="stepState(index) === 'done'"
                            :size="14"
                            :stroke-width="3"
                        /><template v-else>{{ index + 1 }}</template></span
                    >
                    <div class="step-text">
                        <strong class="step-title">{{ step.title }}</strong>
                        <span class="step-meta"
                            ><span class="step-owner">{{ step.owner }}</span
                            ><span class="step-state">{{
                                stepLabel(index)
                            }}</span></span
                        >
                    </div>
                </div>
                <p class="step-description">{{ step.description }}</p>
            </li>
        </ol>
        <div
            v-if="current?.revision && returned"
            class="workflow-return"
            role="status"
        >
            <strong
                >Alasan pengembalian ke
                {{
                    recommendation.workflow_stage === 'pic_revision'
                        ? 'PIC'
                        : 'Verifikator'
                }}</strong
            >
            <p class="whitespace-pre-wrap">{{ returned.reason }}</p>
            <time v-if="returned.created_at" class="workflow-return-time">{{
                dateTime(String(returned.created_at))
            }}</time>
        </div>
    </section>
</template>
<style scoped>
/* Responsif mengikuti lebar komponen (container query), bukan lebar layar,
   karena komponen ini berada di samping sidebar. */
.recommendation-timeline {
    container-type: inline-size;
    margin-block: 1rem;
    color: var(--foreground);
}

/* ---------- Ringkasan tahap saat ini ---------- */
.workflow-current {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 0.75rem;
    padding: 0.875rem 1.125rem 0.875rem 1.375rem;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: linear-gradient(100deg, var(--accent), var(--card) 65%);
}
.workflow-current-meta {
    display: flex;
    flex: none;
    align-items: center;
    gap: 0.5rem;
}
.workflow-current::before {
    content: '';
    position: absolute;
    inset: 0 auto 0 0;
    width: 4px;
    background: var(--primary);
}
.workflow-current[data-revision] {
    border-color: var(--warning-border);
    background: linear-gradient(
        100deg,
        var(--warning-surface),
        var(--card) 65%
    );
}
.workflow-current[data-revision]::before {
    background: var(--warning);
}
.workflow-copy {
    min-width: 0;
}
.workflow-current h3 {
    font-size: clamp(1rem, 2.2cqi, 1.1875rem);
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -0.02em;
}
.workflow-current p {
    margin-top: 0.25rem;
    max-width: 70ch;
    font-size: 0.8125rem;
    line-height: 1.55;
    color: var(--muted-foreground);
}
.workflow-position {
    flex-shrink: 0;
    padding: 0.25rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--card);
    font-size: 0.75rem;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
    color: var(--muted-foreground);
    white-space: nowrap;
}

/* ---------- Stepper chevron ---------- */
.recommendation-steps {
    --a: 14px; /* kedalaman panah */
    --g: 4px; /* jarak antar chevron */
    --bw: 1.5px; /* tebal garis tepi */
    display: flex;
    padding: 0;
    margin: 0;
    list-style: none;
}
.recommendation-steps li {
    border-color: var(--border);
    --shape: polygon(
        0 0,
        calc(100% - var(--a)) 0,
        100% 50%,
        calc(100% - var(--a)) 100%,
        0 100%,
        var(--a) 50%
    );
    position: relative;
    isolation: isolate;
    display: flex;
    flex: 1 1 0;
    align-items: center;
    min-width: 0;
    min-height: 3.5rem;
    padding: 0.5rem calc(var(--a) + 0.5rem) 0.5rem calc(var(--a) + 0.875rem);
    color: var(--foreground);
    transition: filter 0.2s ease;
}
.recommendation-steps li + li {
    margin-left: calc(var(--g) - var(--a));
}
.recommendation-steps li:first-child {
    --shape: polygon(
        0 0,
        calc(100% - var(--a)) 0,
        100% 50%,
        calc(100% - var(--a)) 100%,
        0 100%
    );
    padding-left: 0.875rem;
}
.recommendation-steps li:last-child {
    --shape: polygon(0 0, 100% 0, 100% 100%, 0 100%, var(--a) 50%);
    flex-grow: 1.35;
    padding-right: 0.875rem;
}
/* dua lapis: garis tepi + isi */
.recommendation-steps li::before,
.recommendation-steps li::after {
    content: '';
    position: absolute;
    z-index: -1;
    border-radius: 0.625rem;
    clip-path: var(--shape);
    transition: background-color 0.2s ease;
}
.recommendation-steps li::before {
    inset: 0;
    background: var(--border);
}
.recommendation-steps li::after {
    inset: var(--bw);
    background: var(--card);
}

/* warna per status */
.recommendation-steps li[data-state='done'] {
    border-color: var(--inverse);
    color: var(--inverse-foreground);
}
.recommendation-steps li[data-state='done']::before,
.recommendation-steps li[data-state='done']::after {
    background: var(--inverse);
}
.recommendation-steps li[data-state='active'] {
    border-color: var(--primary);
    color: var(--link);
    z-index: 1;
    filter: drop-shadow(
        0 6px 12px color-mix(in srgb, var(--primary) 28%, transparent)
    );
}
.recommendation-steps li[data-state='active']::before {
    background: var(--primary);
}
.recommendation-steps li[data-state='revision'] {
    border-color: var(--warning);
    color: var(--warning-foreground);
    z-index: 1;
}
.recommendation-steps li[data-state='revision']::before {
    background: var(--warning);
}
.recommendation-steps li[data-state='revision']::after {
    background: var(--warning-surface);
}
.recommendation-steps li[data-state='complete'] {
    border-color: var(--success);
    color: var(--success-foreground);
    z-index: 1;
}
.recommendation-steps li[data-state='complete']::before {
    background: var(--success);
}
.recommendation-steps li[data-state='complete']::after {
    background: var(--success-surface);
}
:global(.dark) .recommendation-steps li[data-state='done'] {
    border-color: color-mix(in srgb, var(--primary) 28%, var(--card));
    color: var(--foreground);
}
:global(.dark) .recommendation-steps li[data-state='done']::before,
:global(.dark) .recommendation-steps li[data-state='done']::after {
    background: color-mix(in srgb, var(--primary) 28%, var(--card));
}

.step-heading {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    width: 100%;
    min-width: 0;
}
.step-number {
    position: relative;
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 1.625rem;
    height: 1.625rem;
    border: 1px solid color-mix(in srgb, currentColor 35%, transparent);
    border-radius: 50%;
    font-size: 0.75rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
[data-state='done'] .step-number {
    border-color: transparent;
    background: color-mix(in srgb, currentColor 18%, transparent);
}
[data-state='active'] .step-number {
    border-color: var(--primary);
    background: var(--primary);
    color: var(--primary-foreground);
}
[data-state='revision'] .step-number {
    border-color: var(--warning);
    background: var(--warning);
    color: var(--card);
}
[data-state='complete'] .step-number {
    border-color: var(--success);
    background: var(--success);
    color: var(--card);
}
[data-state='active'] .step-number::after {
    content: '';
    position: absolute;
    inset: -3px;
    border: 1.5px solid var(--primary);
    border-radius: 50%;
    animation: step-pulse 2s ease-out infinite;
}

.step-text {
    display: grid;
    flex: 1;
    min-width: 0;
    gap: 0.0625rem;
}
.step-title {
    overflow: hidden;
    font-size: 0.875rem;
    font-weight: 650;
    line-height: 1.35;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.step-meta {
    display: flex;
    min-width: 0;
    overflow: hidden;
    font-size: 0.75rem;
    line-height: 1.35;
    color: var(--muted-foreground);
    white-space: nowrap;
}
[data-state='done'] .step-meta,
[data-state='done'] .step-description {
    color: var(--inverse-muted);
}
:global(.dark) [data-state='done'] .step-meta,
:global(.dark) [data-state='done'] .step-description {
    color: var(--muted-foreground);
}
.step-owner {
    flex-shrink: 0;
}
.step-state {
    overflow: hidden;
    text-overflow: ellipsis;
}
.step-state::before {
    content: '\00a0·\00a0';
}
[data-state='active'] .step-meta {
    color: var(--muted-foreground);
}

/* deskripsi tetap ada untuk pembaca layar; tampil penuh pada tata letak vertikal */
.step-description {
    position: absolute;
    width: 1px;
    height: 1px;
    margin: -1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}

/* ---------- Alasan pengembalian ---------- */
.workflow-return {
    margin-top: 0.75rem;
    padding: 0.75rem 1rem 0.75rem 1.125rem;
    border: 1px solid var(--warning-border);
    border-left-width: 4px;
    border-radius: 0.75rem;
    background: var(--warning-surface);
    font-size: 0.8125rem;
    line-height: 1.6;
}
.workflow-return strong {
    color: var(--warning-foreground);
}
.workflow-return p {
    margin-top: 0.375rem;
    overflow-wrap: anywhere;
}
.workflow-return-time {
    display: block;
    margin-top: 0.5rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}

@keyframes step-pulse {
    0% {
        opacity: 0.7;
        transform: scale(0.9);
    }
    100% {
        opacity: 0;
        transform: scale(1.5);
    }
}

/* ---------- Responsif ---------- */
@container (max-width: 56rem) {
    .recommendation-steps {
        --a: 10px;
    }
    .recommendation-steps li {
        padding-left: calc(var(--a) + 0.625rem);
        padding-right: calc(var(--a) + 0.25rem);
    }
    .recommendation-steps li:first-child {
        padding-left: 0.625rem;
    }
    .recommendation-steps li:last-child {
        padding-right: 0.625rem;
    }
    .step-heading {
        gap: 0.5rem;
    }
    .step-number {
        width: 1.375rem;
        height: 1.375rem;
        font-size: 0.6875rem;
    }
    .step-title {
        font-size: 0.8125rem;
    }
    .step-meta {
        font-size: 0.6875rem;
    }
}
@container (max-width: 44rem) {
    .recommendation-steps {
        flex-direction: column;
        gap: 0.5rem;
    }
    .recommendation-steps li,
    .recommendation-steps li + li,
    .recommendation-steps li:first-child,
    .recommendation-steps li:last-child {
        flex: none;
        flex-direction: column;
        align-items: stretch;
        min-height: 0;
        margin: 0;
        padding: 0.75rem 0.875rem;
        border-width: 1px;
        border-style: solid;
        border-radius: 0.875rem;
        background: var(--card);
    }
    .recommendation-steps li[data-state='done'] {
        background: var(--inverse);
    }
    :global(.dark) .recommendation-steps li[data-state='done'] {
        background: color-mix(in srgb, var(--primary) 28%, var(--card));
    }
    .recommendation-steps li[data-state='revision'] {
        background: var(--warning-surface);
    }
    .recommendation-steps li[data-state='complete'] {
        background: var(--success-surface);
    }
    .recommendation-steps li::before,
    .recommendation-steps li::after {
        display: none;
    }
    .recommendation-steps li[data-state='active'] {
        filter: none;
        box-shadow:
            0 0 0 1px var(--primary),
            var(--shadow-sm);
    }
    .step-number {
        width: 1.625rem;
        height: 1.625rem;
        font-size: 0.75rem;
    }
    .step-title {
        font-size: 0.9375rem;
        white-space: normal;
    }
    .step-meta {
        flex-wrap: wrap;
        white-space: normal;
    }
    .step-description {
        position: static;
        width: auto;
        height: auto;
        margin: 0.5rem 0 0 2.125rem;
        overflow: visible;
        clip: auto;
        font-size: 0.8125rem;
        line-height: 1.55;
        color: var(--muted-foreground);
        white-space: normal;
    }
}
@container (max-width: 34rem) {
    .workflow-current {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.625rem;
        padding-block: 0.75rem;
    }
}

@media (prefers-reduced-motion: reduce) {
    [data-state='active'] .step-number::after {
        animation: none;
        display: none;
    }
    .recommendation-steps li,
    .recommendation-steps li::before,
    .recommendation-steps li::after {
        transition: none;
    }
}
</style>
