<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import Page from '@/components/sip-tuntas/Page.vue';
import DataTable from '@/components/sip-tuntas/DataTable.vue';
import StatItem from '@/components/sip-tuntas/StatItem.vue';
import ActionButton from '@/components/sip-tuntas/ActionButton.vue';
import StatusBadge from '@/components/sip-tuntas/StatusBadge.vue';
import { useAccess, dateTime } from '@/composables/useAccess';
import { Activity, RefreshCw } from '@lucide/vue';
defineProps<{
    checks: {
        name: string;
        status: string;
        checked_at: string | null;
        details: unknown;
    }[];
    metrics: {
        failed_jobs: number;
        queue_pending: number;
        audit_events: number;
    };
}>();
const { can } = useAccess();
</script>
<template>
    <Page
        class="operations-compact"
        title="Operasional sistem"
        description="Kondisi dependensi dan pekerjaan latar belakang berdasarkan pemeriksaan terakhir."
        ><template #actions
            ><ActionButton variant="secondary" @click="router.reload()">
                <RefreshCw :size="16" aria-hidden="true" />Periksa
                ulang</ActionButton
            ><ActionButton
                variant="secondary"
                as-child
                v-if="can('audit_logs.view')"
                ><Link href="/operasional/audit"
                    >Audit aktivitas</Link
                ></ActionButton
            ><ActionButton
                variant="secondary"
                as-child
                v-if="can('system_logs.view')"
                ><Link href="/operasional/log"
                    >Log operasional</Link
                ></ActionButton
            ></template
        >
        <div class="sip-tuntas-stats">
            <StatItem label="Job menunggu" :value="metrics.queue_pending" />
            <StatItem label="Job gagal" :value="metrics.failed_jobs" />
            <StatItem label="Peristiwa audit" :value="metrics.audit_events" />
        </div>
        <section class="sip-tuntas-section">
            <header class="workspace-section-heading">
                <Activity aria-hidden="true" />
                <div>
                    <h2>Kesehatan dependensi</h2>
                    <p>
                        Mulai dari status, lalu periksa waktu dan detail
                        dependensi yang memerlukan perhatian.
                    </p>
                </div>
            </header>
            <DataTable
                caption="Kesehatan dependensi"
                :column-count="4"
                :empty="checks.length === 0"
                empty-text="Belum ada hasil pemeriksaan. Jalankan worker dan scheduler sesuai panduan instalasi."
                ><template #header>
                    <th scope="col">Pemeriksaan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Waktu terakhir</th>
                    <th scope="col">Detail</th>
                </template>
                <tr v-for="check in checks" :key="check.name">
                    <th scope="row">{{ check.name }}</th>
                    <td>
                        <StatusBadge :status="check.status" />
                    </td>
                    <td>{{ dateTime(check.checked_at) }}</td>
                    <td class="whitespace-pre-wrap">
                        {{
                            typeof check.details === 'object'
                                ? JSON.stringify(check.details, null, 2)
                                : check.details
                        }}
                    </td>
                </tr>
            </DataTable>
        </section>
        <p class="sip-tuntas-notice">
            Dashboard internal bergantung pada aplikasi yang berjalan. Gunakan
            pemeriksaan dan log eksternal untuk mendeteksi gangguan ketika
            aplikasi berhenti total.
        </p></Page
    >
</template>

<style scoped>
.operations-compact :deep(.workspace-section-heading) { margin-bottom: 0.75rem; }
.operations-compact :deep(.sip-tuntas-table th) { padding-block: 0.55rem; }
.operations-compact :deep(.sip-tuntas-table td) { padding-block: 0.6rem; }
.operations-compact :deep(.sip-tuntas-empty) { padding-block: 1.25rem; }
</style>
