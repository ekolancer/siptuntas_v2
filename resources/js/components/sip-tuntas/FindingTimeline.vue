<script setup lang="ts">
import { computed } from 'vue';
import {
    ClipboardCheck,
    FileCheck,
    History,
    Plus,
    RotateCcw,
    Upload,
    Users,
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
}>();
const kinds = {
    versions: {
        title: 'Substansi temuan dicatat',
        icon: Plus,
    },
    submissions: {
        title: 'Bukti diajukan',
        icon: Upload,
    },
    reviews: {
        title: 'Penilaian Verifikator',
        icon: ClipboardCheck,
    },
    finalizations: {
        title: 'Persetujuan Admin',
        icon: FileCheck,
    },
    returns: {
        title: 'Dikembalikan untuk perbaikan',
        icon: RotateCcw,
    },
    invalidations: {
        title: 'Penilaian dibatalkan',
        icon: History,
    },
    assignments: {
        title: 'Penanggung jawab dialihkan',
        icon: Users,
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
                    event,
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
</script>

<template>
    <section
        class="sip-tuntas-section finding-timeline finding-timeline-compact"
        aria-labelledby="finding-timeline-title"
    >
        <h2 id="finding-timeline-title" class="sr-only">Alur tindak lanjut</h2>
        <ol
            v-if="events.length"
            class="finding-timeline-list"
            aria-label="Alur tindak lanjut, dari peristiwa terlama ke terbaru"
        >
            <li
                v-for="entry in events"
                :key="entry.key"
                class="finding-timeline-event"
                :data-current="entry.current"
            >
                <span class="finding-timeline-node"
                    ><component :is="entry.icon" :size="16" aria-hidden="true"
                /></span>
                <article class="finding-timeline-card">
                    <h3 class="finding-timeline-title">
                        {{
                            entry.kind === 'versions' &&
                            Number(entry.event.version) > 1
                                ? 'Substansi temuan dikoreksi'
                                : entry.title
                        }}
                    </h3>
                    <p class="finding-timeline-actor">
                        {{
                            text(entry.event.actor_name) ||
                            'Akun tidak tersedia'
                        }}
                    </p>
                    <time
                        class="sip-tuntas-muted"
                        :datetime="entry.timestamp || undefined"
                        >{{ dateTime(entry.timestamp) }}</time
                    >
                    <span
                        v-if="statuses(entry.event).length"
                        class="sip-tuntas-actions"
                        ><StatusBadge
                            v-for="status in statuses(entry.event)"
                            :key="status"
                            :status="status"
                    /></span>
                    <span v-if="entry.current" class="finding-timeline-current"
                        >Masih berlaku</span
                    >
                </article>
            </li>
        </ol>
        <p v-else class="report-empty">
            Belum ada peristiwa yang dapat ditampilkan dalam cakupan akses Anda.
        </p>
    </section>
</template>
