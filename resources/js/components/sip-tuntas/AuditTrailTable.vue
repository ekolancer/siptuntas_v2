<script setup lang="ts">
import { ref } from 'vue';
import { ArrowUpRight, ShieldCheck, UserRound, Clock3 } from '@lucide/vue';
import WorkspaceDialog from './WorkspaceDialog.vue';
import AuditValue from './AuditValue.vue';
import {
    auditRoute,
    auditActor,
    auditAction,
    auditDate,
    auditModules,
    auditResult,
    parseAudit,
    readableKey,
    type AuditRecord,
} from '@/lib/auditPresentation';
defineProps<{
    records: AuditRecord[];
    total?: number;
    from?: number | null;
    to?: number | null;
}>();
const selected = ref<AuditRecord>();
const dialog = ref<InstanceType<typeof WorkspaceDialog>>();
function inspect(row: AuditRecord) {
    selected.value = row;
    dialog.value?.showModal();
}
function moduleName(row: AuditRecord) {
    return (
        auditModules[String(row.module)] ??
        readableKey(row.module || 'Modul tidak tercatat')
    );
}
function objectName(row: AuditRecord) {
    if (row.resource_type === 'route') {
        const changes = parseAudit(row.sanitized_changes);
        const route =
            row.route_name ??
            (changes && typeof changes === 'object' && 'route' in changes
                ? changes.route
                : null);
        return auditRoute(route);
    }
    return row.resource_type
        ? `${auditModules[String(row.resource_type)] ?? readableKey(row.resource_type)}${row.resource_id != null ? ' #' + row.resource_id : ''}`
        : 'Tidak terkait objek tertentu';
}
function changeSummary(row: AuditRecord) {
    const changes = parseAudit(row.sanitized_changes);
    if (!changes || typeof changes !== 'object' || !Object.keys(changes).length)
        return 'Tidak ada rincian perubahan data';
    if (row.module === 'http') return 'Akses halaman dan hasil permintaan';
    const keys = Object.keys(changes);
    return (
        keys.slice(0, 3).map(readableKey).join(' · ') +
        (keys.length > 3 ? ` · +${keys.length - 3} lainnya` : '')
    );
}
</script>
<template>
    <section class="audit-register">
        <header class="audit-register-heading">
            <div>
                <h2>Riwayat aktivitas</h2>
                <p v-if="total != null" class="audit-range">
                    Menampilkan {{ (from ?? 0).toLocaleString('id-ID') }}–{{
                        (to ?? 0).toLocaleString('id-ID')
                    }}
                    dari {{ total.toLocaleString('id-ID') }} aktivitas
                </p>
                <p>
                    Telusuri siapa yang bertindak, apa yang berubah, dan
                    hasilnya.
                </p>
            </div>
            <span
                ><Clock3 :size="15" aria-hidden="true" />Waktu Indonesia Barat
                (WIB)</span
            >
        </header>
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
                        <th scope="col">Aktivitas & perubahan</th>
                        <th scope="col">Objek terkait</th>
                        <th scope="col">Hasil</th>
                        <th scope="col"><span class="sr-only">Detail</span></th>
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
                                    ><small
                                        >{{
                                            row.actor_type === 'system'
                                                ? 'Proses sistem'
                                                : row.actor_type === 'anonymous'
                                                  ? 'Tanpa autentikasi'
                                                  : 'Akun pengguna'
                                        }}<template
                                            v-if="row.actor_user_id != null"
                                        >
                                            · #{{ row.actor_user_id }}</template
                                        ></small
                                    >
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="audit-module">{{
                                moduleName(row)
                            }}</span
                            ><strong>{{ auditAction(row) }}</strong
                            ><small class="audit-change-summary">{{
                                changeSummary(row)
                            }}</small>
                            <p v-if="row.reason" class="audit-reason-preview">
                                {{ row.reason }}
                            </p>
                        </td>
                        <td>
                            <span class="audit-object">{{
                                objectName(row)
                            }}</span>
                        </td>
                        <td>
                            <span
                                class="audit-result"
                                :class="String(row.result)"
                                >{{ auditResult(row.result) }}</span
                            >
                        </td>
                        <td>
                            <button
                                type="button"
                                class="audit-detail-button"
                                :aria-label="`Lihat detail ${auditAction(row)} oleh ${auditActor(row)} pada ${auditDate(row.occurred_at)}, ${auditDate(row.occurred_at, true)}`"
                                @click="inspect(row)"
                            >
                                Detail<ArrowUpRight
                                    :size="15"
                                    aria-hidden="true"
                                />
                            </button>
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
    </section>
    <WorkspaceDialog
        ref="dialog"
        title="Detail aktivitas"
        eyebrow="Jejak audit"
        description="Catatan pelaku, alasan, dan data yang disimpan saat aktivitas terjadi."
        id-prefix="audit-trail-detail"
        ><template #icon
            ><ShieldCheck :size="22" aria-hidden="true"
        /></template>
        <div v-if="selected" class="audit-detail">
            <header class="audit-event-heading">
                <div>
                    <span>{{ moduleName(selected) }}</span>
                    <h3>{{ auditAction(selected) }}</h3>
                    <p>{{ objectName(selected) }}</p>
                </div>
                <span class="audit-result" :class="String(selected.result)">{{
                    auditResult(selected.result)
                }}</span>
            </header>
            <dl class="audit-event-facts">
                <div>
                    <dt>Pelaku saat kejadian</dt>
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
            <section class="audit-detail-section">
                <h3>Alasan tindakan</h3>
                <p class="audit-full-reason">
                    {{
                        selected.reason ||
                        'Tidak ada alasan yang dicatat untuk aktivitas ini.'
                    }}
                </p>
            </section>
            <section class="audit-detail-section">
                <h3>Data yang dicatat</h3>
                <p class="audit-section-note">
                    Rincian berikut berasal dari catatan saat kejadian. Nilai
                    sebelum perubahan hanya tersedia jika ikut dicatat.
                </p>
                <AuditValue :value="selected.sanitized_changes" />
            </section>
            <details class="audit-technical">
                <summary>Informasi teknis & konteks akses</summary>
                <dl class="audit-technical-facts">
                    <div>
                        <dt>Kode aktivitas</dt>
                        <dd>{{ selected.action }}</dd>
                    </div>
                    <div>
                        <dt>ID catatan</dt>
                        <dd>{{ selected.id }}</dd>
                    </div>
                    <div>
                        <dt>ID permintaan</dt>
                        <dd>{{ selected.request_id || 'Tidak tercatat' }}</dd>
                    </div>
                    <div>
                        <dt>Rute aplikasi</dt>
                        <dd>{{ selected.route_name || 'Tidak tercatat' }}</dd>
                    </div>
                    <div>
                        <dt>Metode / status HTTP</dt>
                        <dd>
                            {{ selected.http_method || '—' }} /
                            {{ selected.response_status ?? 'Tidak tercatat' }}
                        </dd>
                    </div>
                </dl>
                <h4>Kewenangan saat kejadian</h4>
                <AuditValue :value="selected.authority_snapshot" />
                <h4>Konteks perangkat</h4>
                <AuditValue :value="selected.client_context" />
            </details>
            <footer class="audit-detail-footer">
                <span>Catatan audit #{{ selected.id }}</span
                ><button
                    type="button"
                    class="sip-tuntas-button secondary"
                    @click="dialog?.close()"
                >
                    Tutup detail
                </button>
            </footer>
        </div>
    </WorkspaceDialog>
</template>
<style scoped>
.audit-register {
    border: 1px solid var(--border);
    border-radius: 14px;
    overflow: hidden;
    background: var(--card);
}
.audit-register-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    padding: 1.3rem 1.4rem;
}
.audit-register-heading h2 {
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: -0.025em;
}
.audit-register-heading p {
    margin-top: 0.3rem;
    font-size: 0.8rem;
    color: var(--muted-foreground);
}
.audit-register-heading > span {
    display: flex;
    gap: 0.4rem;
    align-items: center;
    font-size: 0.72rem;
    color: var(--muted-foreground);
}
.audit-table-scroll {
    overflow-x: auto;
}
.audit-table {
    width: 100%;
    min-width: 1040px;
    border-collapse: collapse;
    text-align: left;
}
.audit-table th {
    padding: 0.85rem 1.2rem;
    border-block: 1px solid var(--border);
    background: var(--muted);
    color: var(--muted-foreground);
    font-size: 0.7rem;
    font-weight: 650;
    white-space: nowrap;
}
.audit-table td {
    padding: 1.15rem 1.2rem;
    border-bottom: 1px solid var(--border);
    vertical-align: top;
    font-size: 0.8rem;
}
.audit-table tbody tr:last-child td {
    border-bottom: 0;
}
.audit-table tbody tr:hover {
    background: color-mix(in srgb, var(--muted) 50%, var(--card));
}
.audit-table td:nth-child(3) {
    min-width: 290px;
    max-width: 420px;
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
    font-size: 0.7rem;
    line-height: 1.6;
}
.audit-actor {
    display: flex;
    gap: 0.6rem;
    align-items: start;
    min-width: 150px;
}
.audit-actor-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: var(--primary);
    background: var(--muted);
    flex-shrink: 0;
}
.audit-module {
    display: block;
    margin-bottom: 0.3rem;
    font-size: 0.65rem;
    color: var(--muted-foreground);
}
.audit-reason-preview {
    margin-top: 0.6rem;
    padding-left: 0.6rem;
    border-left: 2px solid var(--border);
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.6;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    overflow-wrap: anywhere;
}
.audit-object {
    display: block;
    min-width: 115px;
    line-height: 1.6;
}
.audit-result {
    display: inline-flex;
    align-items: center;
    padding: 0.3rem 0.55rem;
    border: 1px solid var(--border);
    border-radius: 6px;
    font-size: 0.7rem;
    font-weight: 650;
    white-space: nowrap;
}
.audit-result.succeeded {
    color: #14532d;
    background: #edf8f1;
    border-color: #a7d8bc;
}
.audit-result.failed,
.audit-result.denied {
    color: #991b1b;
    background: #fef2f2;
    border-color: #fecaca;
}
:global(.dark .audit-result.succeeded) {
    color: #c1f0d1;
    background: #183a2a;
    border-color: #376b4d;
}
:global(.dark .audit-result.failed),
:global(.dark .audit-result.denied) {
    color: #fecaca;
    background: #451b25;
    border-color: #8c3a4b;
}
.audit-detail-button {
    display: flex;
    gap: 0.4rem;
    align-items: center;
    min-height: 40px;
    padding: 0.5rem 0.7rem;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 600;
}
.audit-detail-button:hover {
    background: var(--accent);
}
.audit-detail-button:focus-visible,
.audit-table-scroll:focus-visible,
.audit-technical summary:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: -2px;
}
.audit-empty {
    text-align: center;
    padding: 3rem !important;
}
.audit-empty > svg {
    margin: 0 auto 0.8rem;
    color: var(--primary);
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
    padding-bottom: 1.2rem;
    border-bottom: 1px solid var(--border);
}
.audit-event-heading h3 {
    margin-top: 0.4rem;
    font-size: 1.25rem;
    font-weight: 700;
    letter-spacing: -0.03em;
}
.audit-event-heading p,
.audit-event-heading > div > span {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.audit-event-heading p {
    margin-top: 0.5rem;
}
.audit-event-facts,
.audit-technical-facts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
    padding-block: 1.2rem;
}
.audit-event-facts dt,
.audit-technical-facts dt {
    color: var(--muted-foreground);
    font-size: 0.7rem;
}
.audit-event-facts dd,
.audit-technical-facts dd {
    margin-top: 0.35rem;
    font-size: 0.8rem;
    overflow-wrap: anywhere;
}
.audit-detail-section {
    padding-block: 1.2rem;
    border-top: 1px solid var(--border);
}
.audit-detail-section h3,
.audit-technical h4 {
    margin-bottom: 0.8rem;
    font-size: 0.85rem;
    font-weight: 650;
}
.audit-full-reason {
    font-size: 0.85rem;
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.audit-section-note {
    margin-bottom: 1.2rem;
    font-size: 0.75rem;
    line-height: 1.6;
    color: var(--muted-foreground);
}
.audit-technical {
    padding: 1rem;
    border: 1px solid var(--border);
    border-radius: 10px;
}
.audit-technical summary {
    cursor: pointer;
    font-size: 0.8rem;
    font-weight: 600;
}
.audit-technical h4 {
    margin-top: 1.5rem;
}
.audit-detail-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin-top: 1.5rem;
    padding-top: 1.2rem;
    border-top: 1px solid var(--border);
}
.audit-detail-footer > span {
    font-size: 0.7rem;
    color: var(--muted-foreground);
}
@media (max-width: 767px) {
    .audit-register-heading {
        flex-direction: column;
        align-items: start;
    }
    .audit-event-facts,
    .audit-technical-facts {
        grid-template-columns: minmax(0, 1fr);
    }
    .audit-event-heading h3 {
        font-size: 1.05rem;
    }
}
</style>
