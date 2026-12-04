<script setup lang="ts">
import { ref } from 'vue';
import { Check, CircleX, Eye, ShieldCheck, UserRound } from '@lucide/vue';
import WorkspaceDialog from '@/components/shared/WorkspaceDialog.vue';
import AuditValue from '@/components/administration/AuditValue.vue';
import {
    auditRoute,
    auditActor,
    auditAction,
    auditDate,
    auditModules,
    auditResult,
    auditRoutePath,
    parseAudit,
    readableKey,
    type AuditRecord,
} from '@/lib/auditPresentation';
defineProps<{
    records: AuditRecord[];
}>();
const selected = ref<AuditRecord>();
const dialog = ref<InstanceType<typeof WorkspaceDialog>>();
function inspect(row: AuditRecord) {
    selected.value = row;
    dialog.value?.showModal();
}
function resourceName(row: AuditRecord) {
    const changes = parseAudit(row.sanitized_changes);
    const details =
        changes && typeof changes === 'object'
            ? (changes as Record<string, unknown>)
            : {};
    if (row.resource_type === 'route') {
        const path = auditRoutePath(details.path);
        if (path) return path;
        const route = row.route_name ?? details.route;
        return auditRoute(route);
    }
    return row.resource_type
        ? (auditModules[String(row.resource_type)] ??
              readableKey(row.resource_type))
        : '—';
}
type AuditChange = {
    key: string;
    before: unknown;
    after: unknown;
    hasBefore: boolean;
    hasAfter: boolean;
};
function isRecord(value: unknown): value is Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}
function changeEntries(row: AuditRecord): AuditChange[] {
    const changes = parseAudit(row.sanitized_changes);
    if (!isRecord(changes)) return [];
    const ignored = new Set([
        'route',
        'path',
        'status',
        'response_status',
        'reason',
        'created_at',
        'updated_at',
    ]);
    if ('before' in changes || 'after' in changes) {
        const before = isRecord(changes.before) ? changes.before : {};
        const after = isRecord(changes.after) ? changes.after : {};
        const keys = [
            ...new Set([...Object.keys(before), ...Object.keys(after)]),
        ];
        if (keys.length) {
            return keys.map((key) => ({
                key,
                before: before[key],
                after: after[key],
                hasBefore: key in before,
                hasAfter: key in after,
            }));
        }
        if (isRecord(changes.before) && isRecord(changes.after)) return [];
        return [
            {
                key: 'Perubahan',
                before: changes.before,
                after: changes.after,
                hasBefore: 'before' in changes,
                hasAfter: 'after' in changes,
            },
        ];
    }

    return Object.entries(changes)
        .filter(([key]) => !ignored.has(key))
        .flatMap(([key, value]) => {
            if (isRecord(value) && ('before' in value || 'after' in value)) {
                return [
                    {
                        key,
                        before: value.before,
                        after: value.after,
                        hasBefore: 'before' in value,
                        hasAfter: 'after' in value,
                    },
                ];
            }
            if (isRecord(value) && value.changed === true) {
                return [
                    {
                        key,
                        before: 'Tidak ditampilkan',
                        after: 'Diperbarui; nilai disamarkan',
                        hasBefore: true,
                        hasAfter: true,
                    },
                ];
            }
            if (String(row.action ?? '').endsWith('.deleted')) {
                return [
                    {
                        key,
                        before: value,
                        after: 'Dihapus',
                        hasBefore: true,
                        hasAfter: true,
                    },
                ];
            }
            return [
                {
                    key,
                    before: undefined,
                    after: value,
                    hasBefore: false,
                    hasAfter: true,
                },
            ];
        });
}
function clientInfo(row: AuditRecord) {
    const context = parseAudit(row.client_context);
    const details = isRecord(context) ? context : {};
    const agent =
        typeof details.user_agent === 'string' ? details.user_agent : '';
    const browser = agent.includes('Edg/')
        ? 'Microsoft Edge'
        : agent.includes('OPR/')
          ? 'Opera'
          : agent.includes('CriOS/')
            ? 'Chrome'
            : agent.includes('FxiOS/') || agent.includes('Firefox/')
              ? 'Firefox'
              : agent.includes('Chrome/')
                ? 'Chrome'
                : agent.includes('Safari/')
                  ? 'Safari'
                  : '';
    const platform = /iPhone|iPad|iPod/.test(agent)
        ? 'iOS'
        : agent.includes('Android')
          ? 'Android'
          : agent.includes('Windows')
            ? 'Windows'
            : /Mac OS X|Macintosh/.test(agent)
              ? 'macOS'
              : agent.includes('Linux')
                ? 'Linux'
                : '';
    const device = [browser, platform].filter(Boolean).join(' · ') || agent;
    return {
        ip:
            typeof details.ip === 'string' && details.ip
                ? details.ip
                : 'Tidak tercatat',
        device: device || 'Tidak tercatat',
    };
}
</script>
<template>
    <div>
        <div
            class="audit-table-scroll"
            role="region"
            aria-label="Tabel audit aktivitas"
            tabindex="0"
        >
            <table class="audit-table">
                <caption class="sr-only">
                    Riwayat audit aktivitas, dari yang terbaru
                </caption>
                <thead>
                    <tr>
                        <th scope="col">Waktu kejadian</th>
                        <th scope="col">Pelaku</th>
                        <th scope="col">Aktivitas</th>
                        <th scope="col">Resource</th>
                        <th scope="col">Hasil</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in records" :key="row.id">
                        <td>
                            <time :datetime="String(row.occurred_at ?? '')"
                                ><strong>{{
                                    auditDate(row.occurred_at)
                                }}</strong
                                ><small
                                    >{{
                                        auditDate(row.occurred_at, true)
                                    }}
                                    WIB</small
                                ></time
                            >
                        </td>
                        <td>
                            <div class="audit-actor">
                                <span class="audit-actor-icon"
                                    ><UserRound :size="17" aria-hidden="true"
                                /></span>
                                <div>
                                    <strong>{{ auditActor(row) }}</strong
                                    ><small v-if="row.actor_type !== 'user'">{{
                                        row.actor_type === 'system'
                                            ? 'Proses sistem'
                                            : 'Tanpa autentikasi'
                                    }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <strong class="audit-action">{{
                                auditAction(row)
                            }}</strong>
                        </td>
                        <td>
                            <span class="audit-object">{{
                                resourceName(row)
                            }}</span>
                        </td>
                        <td>
                            <span
                                class="audit-result-indicator"
                                :class="String(row.result)"
                                role="img"
                                :aria-label="auditResult(row.result)"
                                :title="auditResult(row.result)"
                                ><Check
                                    v-if="row.result === 'succeeded'"
                                    :size="16"
                                    aria-hidden="true" /><CircleX
                                    v-else
                                    :size="16"
                                    aria-hidden="true"
                            /></span>
                        </td>
                        <td>
                            <div class="audit-action-group">
                                <button
                                    type="button"
                                    class="audit-detail-button"
                                    :aria-label="`Lihat detail ${auditAction(row)} oleh ${auditActor(row)} pada ${auditDate(row.occurred_at)}, ${auditDate(row.occurred_at, true)}`"
                                    :title="`Lihat detail ${auditAction(row)}`"
                                    @click="inspect(row)"
                                >
                                    <Eye :size="17" aria-hidden="true" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!records.length">
                        <td colspan="6" class="audit-empty">
                            <ShieldCheck :size="28" aria-hidden="true" /><strong
                                >Tidak ada aktivitas yang sesuai</strong
                            >
                            <p>
                                Ubah pencarian atau rentang tanggal untuk
                                melihat catatan lainnya.
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <WorkspaceDialog
        ref="dialog"
        class="audit-trail-dialog"
        title="Detail aktivitas"
        id-prefix="audit-trail-detail"
        ><template #icon
            ><ShieldCheck :size="22" aria-hidden="true"
        /></template>
        <div v-if="selected" class="audit-detail">
            <header class="audit-event-heading">
                <div>
                    <h3>{{ auditAction(selected) }}</h3>
                    <p>{{ resourceName(selected) }}</p>
                </div>
                <span class="audit-result" :class="String(selected.result)">{{
                    auditResult(selected.result)
                }}</span>
            </header>
            <dl class="audit-event-facts">
                <div>
                    <dt>Aktor</dt>
                    <dd>{{ auditActor(selected) }}</dd>
                </div>
                <div>
                    <dt>Waktu kejadian</dt>
                    <dd>
                        {{ auditDate(selected.occurred_at) }},
                        {{ auditDate(selected.occurred_at, true) }} WIB
                    </dd>
                </div>
            </dl>
            <section
                v-if="changeEntries(selected).length"
                class="audit-detail-section"
            >
                <h3>Perubahan data</h3>
                <div
                    class="audit-change-scroll"
                    role="region"
                    aria-label="Perbandingan sebelum dan sesudah"
                >
                    <table class="audit-change-table">
                        <thead>
                            <tr>
                                <th scope="col">Data</th>
                                <th scope="col">Sebelum</th>
                                <th scope="col">Sesudah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="change in changeEntries(selected)"
                                :key="change.key"
                            >
                                <th scope="row">
                                    {{ readableKey(change.key) }}
                                </th>
                                <td data-label="Sebelum">
                                    <AuditValue
                                        v-if="change.hasBefore"
                                        :value="change.before"
                                        :field="change.key"
                                    />
                                    <span v-else class="audit-unrecorded">{{
                                        String(selected.action).endsWith(
                                            '.created',
                                        )
                                            ? 'Belum ada nilai'
                                            : 'Tidak tersedia di catatan ini'
                                    }}</span>
                                </td>
                                <td data-label="Sesudah">
                                    <AuditValue
                                        v-if="change.hasAfter"
                                        :value="change.after"
                                        :field="change.key"
                                    />
                                    <span v-else class="audit-unrecorded">{{
                                        String(selected.action).endsWith(
                                            '.created',
                                        )
                                            ? 'Belum ada nilai'
                                            : 'Tidak tersedia di catatan ini'
                                    }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section v-if="selected.reason" class="audit-detail-section">
                <h3>Alasan tindakan</h3>
                <p class="audit-full-reason">{{ selected.reason }}</p>
            </section>
            <dl class="audit-client-facts">
                <div>
                    <dt>Alamat IP</dt>
                    <dd>{{ clientInfo(selected).ip }}</dd>
                </div>
                <div>
                    <dt>Perangkat</dt>
                    <dd>{{ clientInfo(selected).device }}</dd>
                </div>
            </dl>
        </div>
    </WorkspaceDialog>
</template>
<style scoped>
.audit-table-scroll {
    overflow-x: auto;
}
.audit-table {
    width: 100%;
    min-width: 960px;
    border-collapse: collapse;
    text-align: left;
}
.audit-table th {
    padding: 0.95rem 1rem;
    border-block: 1px solid var(--border);
    background: var(--surface-subtle);
    color: var(--muted-foreground);
    text-transform: uppercase;
    letter-spacing: 0.035em;
    font-size: 0.75rem;
    font-weight: 650;
    white-space: nowrap;
}
.audit-table td {
    padding: 0.95rem 1rem;
    border-bottom: 1px solid var(--border-subtle);
    vertical-align: middle;
    text-align: left;
    font-size: 0.875rem;
}
.audit-table tbody tr:last-child td {
    border-bottom: 0;
}
.audit-table tbody tr:nth-child(even):not(:has(.audit-empty)) td {
    background: var(--surface-subtle);
}
.audit-table tbody tr:nth-child(odd):not(:has(.audit-empty)) td {
    background: var(--card);
}
.audit-table tbody tr:hover:not(:has(.audit-empty)) td {
    background: var(--surface-selected);
}
.audit-table :is(th, td):first-child {
    padding-inline-start: 1.5rem;
}
.audit-table :is(th, td):last-child {
    padding-inline-end: 1.5rem;
    text-align: right;
}
.audit-table thead th:nth-child(n + 3),
.audit-table tbody td:nth-child(n + 3) {
    text-align: center;
    vertical-align: middle;
}
.audit-table thead th:nth-child(2) {
    text-align: left;
}
.audit-table td:nth-child(3) {
    min-width: 220px;
    max-width: 340px;
}
.audit-table strong,
.audit-table time {
    display: block;
    font-weight: 600;
    line-height: 1.6;
}
.audit-table small {
    display: block;
    margin-top: 0.3rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.6;
}
.audit-actor {
    display: flex;
    justify-content: flex-start;
    gap: 0.5rem;
    align-items: center;
    min-width: 125px;
}
.audit-actor-icon {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: var(--info-foreground);
    background: var(--info-surface);
    border-color: var(--info-border);
    flex-shrink: 0;
}
.audit-action {
    color: var(--primary);
}
.audit-object {
    display: block;
    min-width: 90px;
    line-height: 1.6;
}
.audit-result {
    display: inline-flex;
    align-items: center;
    padding: 0.3rem 0.55rem;
    border: 1px solid var(--border);
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 650;
    white-space: nowrap;
}
.audit-result-indicator {
    display: inline-flex;
    width: 2.25rem;
    height: 2.25rem;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}
.audit-result-indicator.succeeded {
    background: var(--success-surface);
    color: var(--success-foreground);
}
.audit-result-indicator.failed,
.audit-result-indicator.denied {
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
}
.audit-action-group {
    display: flex;
    min-height: 2.25rem;
    align-items: center;
    justify-content: center;
}
.audit-result.succeeded {
    color: var(--success-foreground);
    background: var(--success-surface);
    border-color: var(--success-border);
}
.audit-result.failed,
.audit-result.denied {
    color: var(--destructive-foreground);
    background: var(--destructive-surface);
    border-color: var(--destructive-border);
}
.audit-detail-button {
    display: grid;
    place-items: center;
    width: 2.25rem;
    height: 2.25rem;
    border: 1px solid transparent;
    border-radius: 0.55rem;
    background: transparent;
    color: var(--muted-foreground);
    transition:
        background-color 140ms ease,
        border-color 140ms ease,
        color 140ms ease;
}
.audit-detail-button:hover {
    background: var(--surface-selected);
    border-color: var(--border-subtle);
    color: var(--link);
}
.audit-detail-button:focus-visible,
.audit-table-scroll:focus-visible,
.audit-change-scroll:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: -2px;
}
.audit-empty {
    text-align: center;
    padding: 3rem !important;
}
.audit-empty > svg {
    margin: 0 auto 0.8rem;
    color: var(--info-foreground);
}
.audit-empty p {
    margin-top: 0.4rem;
    color: var(--muted-foreground);
}
.audit-event-heading {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    align-items: start;
    padding: 0.8rem 0.9rem;
    border: 1px solid var(--info-border);
    border-bottom: 1px solid var(--border);
    border-radius: 14px;
    background: var(--info-surface);
}
.audit-event-heading h3 {
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: -0.03em;
    color: var(--primary);
}
.audit-event-heading p {
    margin-top: 0.5rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.audit-event-facts,
.audit-client-facts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.7rem 1rem;
    padding-block: 0.8rem;
}
.audit-event-facts dt,
.audit-client-facts dt {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.audit-event-facts dd,
.audit-client-facts dd {
    margin-top: 0.35rem;
    font-size: 0.8rem;
    overflow-wrap: anywhere;
}
.audit-detail-section {
    padding-block: 0.8rem;
    border-top: 1px solid var(--border);
}
.audit-detail-section h3 {
    margin-bottom: 0.8rem;
    font-size: 0.85rem;
    font-weight: 650;
    color: var(--primary);
}
.audit-full-reason {
    font-size: 0.8rem;
    line-height: 1.55;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.audit-change-scroll {
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 10px;
}
.audit-change-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    text-align: left;
    font-size: 0.75rem;
}
.audit-change-table thead {
    background: var(--surface-selected);
    color: var(--primary);
}
.audit-change-table th,
.audit-change-table td {
    padding: 0.55rem 0.65rem;
    border-bottom: 1px solid var(--border);
    vertical-align: top;
}
.audit-change-table tbody tr:last-child > * {
    border-bottom: 0;
}
.audit-change-table tbody th {
    width: 20%;
    color: var(--foreground);
    font-weight: 600;
}
.audit-unrecorded {
    color: var(--muted-foreground);
    font-style: italic;
}
.audit-client-facts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.7rem 1rem;
    margin-top: 0.8rem;
    padding: 0.75rem 0.85rem;
    border: 1px solid var(--info-border);
    border-radius: 10px;
    background: var(--info-surface);
}
.audit-client-facts dt {
    color: var(--info-foreground);
    font-size: 0.75rem;
}
.audit-client-facts dd {
    margin-top: 0.2rem;
    color: var(--foreground);
    font-size: 0.76rem;
    overflow-wrap: anywhere;
}
.audit-detail :deep(.audit-value-fields dt) {
    color: var(--info-foreground);
    font-weight: 650;
}
.audit-detail :deep(.audit-value-fields dd) {
    color: var(--foreground);
}
.audit-detail :deep(.audit-value-fields .audit-value-fields) {
    border-color: var(--border-accent);
}
.audit-detail :deep(.audit-value-list > li) {
    background: var(--info-surface);
    border-color: var(--info-border);
    color: var(--info-foreground);
}
.audit-trail-dialog :deep(.workspace-dialog-header) {
    background: var(--surface-selected);
    padding: 0.9rem 1.1rem;
}
.audit-trail-dialog {
    width: min(76rem, calc(100vw - 2rem)) !important;
}
.audit-change-table thead th:first-child {
    width: 20%;
}
.audit-change-table :is(th, td) {
    overflow-wrap: anywhere;
}
.audit-event-heading > div {
    min-width: 0;
    overflow-wrap: anywhere;
}
.audit-result {
    flex-shrink: 0;
}
.audit-detail :deep(.audit-value-list) {
    gap: 0.4rem;
}
.audit-detail :deep(.audit-value-list > li) {
    max-width: 100%;
}
.audit-trail-dialog :deep(.workspace-dialog-icon) {
    background: var(--brand-accent);
    color: var(--brand-accent-foreground);
}
.audit-trail-dialog :deep(.workspace-dialog-body) {
    padding: 1rem 1.1rem;
}
.audit-detail :deep(.audit-value-fields) {
    gap: 0.6rem;
}
.audit-detail :deep(.audit-value-fields dt) {
    margin-bottom: 0.2rem;
}
@media (max-width: 767px) {
    .audit-trail-dialog {
        width: calc(100vw - 1rem) !important;
    }
    .audit-event-heading {
        flex-wrap: wrap;
    }
    .audit-change-table,
    .audit-change-table tbody,
    .audit-change-table tr,
    .audit-change-table :is(th, td) {
        display: block;
        width: 100%;
    }
    .audit-change-table thead {
        display: none;
    }
    .audit-change-table tbody th {
        width: 100%;
        background: var(--surface-selected);
    }
    .audit-change-table td::before {
        content: attr(data-label);
        display: block;
        margin-bottom: 0.5rem;
        color: var(--muted-foreground);
        font-weight: 650;
    }
    .audit-change-table tbody tr + tr {
        border-top: 1px solid var(--border);
    }
    .audit-event-facts,
    .audit-client-facts {
        grid-template-columns: minmax(0, 1fr);
    }
    .audit-event-heading h3 {
        font-size: 1.05rem;
    }
}
@media (prefers-reduced-motion: reduce) {
    .audit-detail-button {
        transition: none;
    }
}
</style>
