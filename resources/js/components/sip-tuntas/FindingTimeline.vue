<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    Check,
    ClipboardCheck,
    FileCheck,
    FileText,
    Flag,
    Upload,
} from '@lucide/vue';
import StatusBadge from './StatusBadge.vue';
import type { Finding } from './domain';
import { dateTime } from '@/composables/useAccess';

type EventRecord = Record<string, unknown>;
const props = defineProps<{
    finding: Finding & {
        current_submission_id?: number | null;
        current_review_id?: number | null;
        current_finalization_id?: number | null;
    };
    history: Record<string, EventRecord[]>;
    historicallyComplete: boolean;
}>();
const steps = [
    { id: 'recorded', label: 'Temuan dicatat', icon: FileText },
    { id: 'evidence', label: 'Pengajuan bukti', icon: Upload },
    { id: 'verification', label: 'Verifikasi', icon: ClipboardCheck },
    { id: 'validation', label: 'Validasi', icon: FileCheck },
    { id: 'complete', label: 'Selesai', icon: Flag },
] as const;
type Step = (typeof steps)[number]['id'];

const workflow: Record<string, { step: Step; label: string; revision?: boolean }> = {
    awaiting_evidence: { step: 'evidence', label: 'Menunggu bukti dari PIC' },
    pic_revision: { step: 'evidence', label: 'Menunggu perbaikan bukti dari PIC', revision: true },
    awaiting_verification: { step: 'verification', label: 'Menunggu penilaian Verifikator' },
    verifier_revision: { step: 'verification', label: 'Menunggu perbaikan penilaian Verifikator', revision: true },
    awaiting_validation: { step: 'validation', label: 'Menunggu validasi Admin' },
    completed: { step: 'complete', label: 'Tindak lanjut selesai' },
};
const current = computed(() => props.historicallyComplete
    ? { step: 'complete' as const, label: 'Selesai berdasarkan data historis', revision: false }
    : workflow[props.finding.workflow_stage ?? '']
        ?? { step: 'recorded' as const, label: 'Status workflow belum tersedia', revision: false },
);
const currentIndex = computed(() => steps.findIndex(({ id }) => id === current.value.step));
const selected = ref<Step>(current.value.step);
watch(current, ({ step }) => { selected.value = step; });

function stepState(index: number) {
    if (index === currentIndex.value) {
        return current.value.revision ? 'revision' : current.value.step === 'complete' ? 'complete' : 'current';
    }
    if (props.historicallyComplete && index > 0) return 'skipped';
    return index < currentIndex.value ? 'done' : 'pending';
}

const stateLabels = {
    done: 'Sudah dilalui',
    current: 'Sedang diproses',
    revision: 'Perlu perbaikan',
    complete: 'Selesai',
    skipped: 'Dilewati melalui impor',
    pending: 'Tahap berikutnya',
};

const kinds = {
    versions: {
        title: 'Substansi temuan dicatat',
        step: 'recorded',
    },
    submissions: {
        title: 'Bukti diajukan',
        step: 'evidence',
    },
    reviews: {
        title: 'Penilaian Verifikator',
        step: 'verification',
    },
    finalizations: {
        title: 'Persetujuan Admin',
        step: 'validation',
    },
    returns: {
        title: 'Dikembalikan untuk perbaikan',
        step: 'evidence',
    },
    invalidations: {
        title: 'Penilaian dibatalkan',
        step: 'validation',
    },
    assignments: {
        title: 'Penanggung jawab dialihkan',
        step: 'recorded',
    },
};
function text(value: unknown) {
    return typeof value === 'string' || typeof value === 'number'
        ? String(value)
        : '';
}
function items(event: EventRecord): EventRecord[] {
    return Array.isArray(event.items)
        ? event.items.filter(
              (item): item is EventRecord => !!item && typeof item === 'object',
          )
        : [];
}
const events = computed(() =>
    Object.entries(kinds)
        .flatMap(([kind, info]) =>
            (props.history[kind] ?? []).map((event) => {
                const timestamp = text(
                    event.submitted_at ??
                        event.reviewed_at ??
                        event.finalized_at ??
                        event.created_at,
                );
                const currentId =
                    kind === 'submissions'
                        ? props.finding.current_submission_id
                        : kind === 'reviews'
                          ? props.finding.current_review_id
                          : kind === 'finalizations'
                            ? props.finding.current_finalization_id
                            : null;
                return {
                    ...info,
                    kind,
                    step: kind === 'returns' && event.destination === 'verifier'
                        ? 'verification'
                        : info.step,
                    event,
                    statuses: statuses(event),
                    key: `${kind}-${text(event.id)}`,
                    timestamp,
                    current:
                        currentId != null &&
                        Number(currentId) === Number(event.id),
                    order: Number.isNaN(Date.parse(timestamp))
                        ? 0
                        : Date.parse(timestamp),
                };
            }),
        )
        .sort(
            (a, b) =>
                a.order - b.order || Number(a.event.id) - Number(b.event.id),
        ),
);
function statuses(event: EventRecord) {
    return [
        ...new Set(
            items(event)
                .map((item) =>
                    text(item.final_status ?? item.recommended_status),
                )
                .filter(Boolean),
        ),
    ];
}
const selectedStep = computed(() => steps.find(({ id }) => id === selected.value)!);
const selectedEvents = computed(() =>
    events.value.filter((entry) =>
        selected.value === 'complete'
            ? !props.historicallyComplete && entry.kind === 'finalizations' && entry.current
            : entry.step === selected.value,
    ),
);
</script>

<template>
    <section class="sip-tuntas-section finding-timeline" aria-labelledby="finding-timeline-title">
        <div class="finding-stepper-heading">
            <h2 id="finding-timeline-title">Alur tindak lanjut</h2>
            <p role="status" :data-revision="current.revision">{{ current.label }}</p>
        </div>
        <ol class="finding-stepper">
            <li
                v-for="(step, index) in steps"
                :key="step.id"
                :data-state="stepState(index)"
            >
                <button
                    type="button"
                    class="finding-stepper-button"
                    :aria-current="step.id === current.step ? 'step' : undefined"
                    :aria-pressed="step.id === selected"
                    aria-controls="finding-step-detail"
                    @click="selected = step.id"
                >
                    <span class="finding-stepper-icon" aria-hidden="true">
                        <Check v-if="stepState(index) === 'done' || stepState(index) === 'complete'" :size="17" />
                        <component :is="step.icon" v-else :size="17" />
                    </span>
                    <span class="finding-stepper-label">
                        <strong>{{ step.label }}</strong>
                        <small>{{ stateLabels[stepState(index)] }}</small>
                    </span>
                </button>
            </li>
        </ol>
        <div id="finding-step-detail" class="finding-step-detail" aria-labelledby="finding-step-detail-title">
            <Transition name="finding-step-detail" mode="out-in">
                <div :key="selected">
                    <h3 id="finding-step-detail-title">{{ selectedStep.label }}</h3>
                    <ul v-if="selectedEvents.length">
                        <li v-for="entry in selectedEvents" :key="entry.key">
                            <strong>{{
                                entry.kind === 'versions' && Number(entry.event.version) > 1
                                    ? 'Substansi temuan dikoreksi' : entry.title
                            }}</strong>
                            <span class="sip-tuntas-muted">{{ text(entry.event.actor_name) || 'Akun tidak tersedia' }}</span>
                            <time v-if="entry.timestamp" class="sip-tuntas-muted" :datetime="entry.timestamp">{{ dateTime(entry.timestamp) }}</time>
                            <StatusBadge v-for="status in entry.statuses" :key="status" :status="status" />
                            <span v-if="entry.current" class="finding-step-event-current">Masih berlaku</span>
                        </li>
                    </ul>
                    <p v-else class="sip-tuntas-muted">{{
                        selected === current.step
                            ? current.label
                            : historicallyComplete && selected !== 'recorded'
                              ? 'Tahap ini dilewati karena temuan selesai berdasarkan data historis.'
                              : 'Belum ada aktivitas yang dapat ditampilkan pada tahap ini.'
                    }}</p>
                </div>
            </Transition>
        </div>
    </section>
</template>
