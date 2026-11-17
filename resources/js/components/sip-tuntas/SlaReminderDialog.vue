<script setup lang="ts">
import { onMounted, ref } from 'vue';
import ModalDialog from './ModalDialog.vue';

defineProps<{
    summary: {
        critical_label: string;
        rows: { eselon1: string; eselon2: string; critical: number; overdue: number }[];
        totals: { critical: number; overdue: number };
    } | null;
}>();

const dialog = ref<InstanceType<typeof ModalDialog>>();
onMounted(() => {
    if (dialog.value) dialog.value.showModal();
});
</script>

<template>
    <ModalDialog
        v-if="summary && (summary.totals.critical || summary.totals.overdue)"
        ref="dialog"
        title="Pengingat SLA PIC"
        description="Ringkasan jumlah saran kritis dan lewat SLA di seluruh unit kerja."
    >
        <div class="sla-reminder-content">
            <p class="sla-reminder-caption">{{ summary.critical_label }}</p>
            <div class="sla-reminder-table-wrap">
                <table class="sla-reminder-table">
                    <thead>
                        <tr><th>Eselon 1</th><th>Eselon 2</th><th>Kritis</th><th>Lewat SLA</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, index) in summary.rows" :key="`${row.eselon1}-${row.eselon2}-${index}`">
                            <td>{{ row.eselon1 }}</td><td>{{ row.eselon2 }}</td><td>{{ row.critical }}</td><td>{{ row.overdue }}</td>
                        </tr>
                    </tbody>
                    <tfoot><tr><th colspan="2">Total seluruh unit</th><th>{{ summary.totals.critical }}</th><th>{{ summary.totals.overdue }}</th></tr></tfoot>
                </table>
            </div>
            <button type="button" class="sla-reminder-close" @click="dialog?.close()">Tutup</button>
        </div>
    </ModalDialog>
</template>

<style scoped>
.sla-reminder-content { display: grid; gap: 1rem; }
.sla-reminder-caption { margin: 0; color: var(--muted-foreground); font-size: 0.9rem; font-weight: 600; }
.sla-reminder-table-wrap { max-height: min(52vh, 28rem); overflow: auto; border: 1px solid var(--border); border-radius: 0.65rem; }
.sla-reminder-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
.sla-reminder-table th, .sla-reminder-table td { padding: 0.7rem 0.8rem; border-bottom: 1px solid var(--border); text-align: left; }
.sla-reminder-table thead { position: sticky; top: 0; background: var(--muted); }
.sla-reminder-table td:nth-child(n+3), .sla-reminder-table th:nth-child(n+3) { text-align: right; font-variant-numeric: tabular-nums; }
.sla-reminder-table tfoot { background: var(--muted); }
.sla-reminder-table tr:last-child > * { border-bottom: 0; }
.sla-reminder-close { justify-self: end; min-height: 2.5rem; padding: 0.5rem 1rem; border: 1px solid var(--border); border-radius: 0.6rem; background: var(--primary); color: var(--primary-foreground); font-weight: 650; cursor: pointer; }
.sla-reminder-close:focus-visible { outline: 2px solid var(--ring); outline-offset: 2px; }
@media (max-width: 36rem) { .sla-reminder-table { min-width: 35rem; } }
</style>
