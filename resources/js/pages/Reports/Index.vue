<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import Page from '@/components/sip-tuntas/Page.vue';
import Pagination from '@/components/sip-tuntas/Pagination.vue';
import FindingFields from '@/components/sip-tuntas/FindingFields.vue';
import StatusBadge from '@/components/sip-tuntas/StatusBadge.vue';
import type {
    FindingInput,
    Unit,
} from '@/components/sip-tuntas/FindingFields.vue';
import { useAccess } from '@/composables/useAccess';
type Report = {
    id: number;
    title: string;
    source: string;
    report_date: string;
    report_number?: string;
    lifecycle_status: string;
    findings_count?: number;
};
const props = defineProps<{
    reports: { data: Report[]; links: [] };
    filters: { source?: string; q?: string };
    units: Unit[];
}>();
const { can } = useAccess();
type ExportJob = {
    id: number;
    status: string;
    created_at?: string;
    error_message?: string;
};
const jobs = ref<ExportJob[]>([]);
const jobsError = ref('');
async function loadJobs() {
    try {
        const response = await fetch('/exports', {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Failed to load exports');
        const data = await response.json();
        jobs.value = Array.isArray(data)
            ? data
            : (data.data ?? data.jobs ?? []);
        jobsError.value = '';
    } catch {
        jobsError.value =
            'Daftar ekspor belum dapat dimuat. Coba perbarui kembali.';
    }
}
function queueExport() {
    router.post(
        '/exports',
        { source: source.value, q: q.value },
        { preserveScroll: true, onSuccess: () => void loadJobs() },
    );
}
onMounted(() => {
    if (can('reports.export')) void loadJobs();
});
const q = ref(props.filters.q ?? '');
const source = ref(props.filters.source ?? '');
const showCreate = ref(false);
const blankFinding = (): FindingInput => ({
    title: '',
    description: '',
    audited_unit_id: '',
    handling_unit_id: '',
    initial_amount: '',
    recommendations: [{ content: '', kind: 'financial', amount: '' }],
});
const form = useForm({
    source: 'APIP',
    report_date: '',
    title: '',
    report_number: '',
    issuer: '',
    audit_year: '',
    report_link: '',
    assignment_link: '',
    findings: [blankFinding()],
});
function search() {
    router.get(
        '/reports',
        { q: q.value, source: source.value },
        { preserveState: true, replace: true },
    );
}
function submit() {
    form.post('/reports', {
        onSuccess: () => {
            showCreate.value = false;
            form.reset();
        },
    });
}
</script>
<template>
    <Page
        title="Laporan pemeriksaan"
        description="Kelola laporan APIP, BPK, dan BPKP. Setiap temuan memiliki proses tindak lanjut sendiri."
        :errors="form.errors"
    >
        <template #actions
            ><button
                v-if="can('reports.create') && can('findings.create')"
                class="sip-tuntas-button"
                @click="showCreate = !showCreate"
            >
                {{ showCreate ? 'Tutup formulir' : 'Catat laporan' }}</button
            ><button
                v-if="can('reports.export')"
                class="sip-tuntas-button secondary"
                @click="queueExport"
            >
                Siapkan ekspor CSV
            </button></template
        >
        <section v-if="showCreate" class="sip-tuntas-section">
            <h2>Laporan baru</h2>
            <form @submit.prevent="submit">
                <div class="sip-tuntas-form-grid">
                    <div class="sip-tuntas-field">
                        <label for="source">Sumber pemeriksaan</label
                        ><FormSelect id="source" v-model="form.source">
                            <option>APIP</option>
                            <option>BPK</option>
                            <option>BPKP</option>
                        </FormSelect>
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="report-date">Tanggal laporan</label
                        ><FormInput
                            id="report-date"
                            v-model="form.report_date"
                            type="date"
                            required
                        />
                    </div>
                    <div class="sip-tuntas-field wide">
                        <label for="report-title">Judul laporan</label
                        ><FormInput
                            id="report-title"
                            v-model="form.title"
                            required
                            maxlength="500"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="report-number">Nomor laporan</label
                        ><FormInput
                            id="report-number"
                            v-model="form.report_number"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="issuer">Penerbit</label
                        ><FormInput id="issuer" v-model="form.issuer" />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="audit-year">Tahun audit</label
                        ><FormInput
                            id="audit-year"
                            v-model="form.audit_year"
                            type="number"
                            min="1900"
                            max="2200"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="report-link">Tautan LHP</label
                        ><FormInput
                            id="report-link"
                            v-model="form.report_link"
                            type="url"
                        />
                    </div>
                    <div class="sip-tuntas-field wide">
                        <label for="assignment-link">Tautan surat tugas</label
                        ><FormInput
                            id="assignment-link"
                            v-model="form.assignment_link"
                            type="url"
                        />
                    </div>
                </div>
                <section
                    v-for="(finding, index) in form.findings"
                    :key="index"
                    class="sip-tuntas-item"
                >
                    <div class="sip-tuntas-heading">
                        <h3>Temuan {{ index + 1 }}</h3>
                        <button
                            v-if="form.findings.length > 1"
                            type="button"
                            class="sip-tuntas-button secondary"
                            @click="form.findings.splice(index, 1)"
                        >
                            Hapus temuan
                        </button>
                    </div>
                    <FindingFields
                        v-model="form.findings[index]"
                        :units="units"
                        :prefix="'new-' + index + '-'"
                    />
                </section>
                <div class="sip-tuntas-actions mt-6">
                    <button
                        type="button"
                        class="sip-tuntas-button secondary"
                        @click="form.findings.push(blankFinding())"
                    >
                        Tambah temuan</button
                    ><button
                        class="sip-tuntas-button"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? 'Menyimpan…'
                                : 'Simpan laporan dan temuan'
                        }}
                    </button>
                </div>
            </form>
        </section>
        <section class="sip-tuntas-section">
            <form class="sip-tuntas-form-grid mb-5" @submit.prevent="search">
                <div class="sip-tuntas-field">
                    <label for="search">Cari judul atau nomor laporan</label
                    ><FormInput id="search" v-model="q" type="search" />
                </div>
                <div class="sip-tuntas-field">
                    <label for="filter-source">Sumber</label>
                    <div class="sip-tuntas-actions">
                        <FormSelect
                            id="filter-source"
                            v-model="source"
                            class="min-w-0 flex-1"
                        >
                            <option value="">Semua sumber</option>
                            <option>APIP</option>
                            <option>BPK</option>
                            <option>BPKP</option></FormSelect
                        ><button class="sip-tuntas-button secondary">
                            Terapkan
                        </button>
                    </div>
                </div>
            </form>
            <div class="sip-tuntas-table-wrap">
                <table class="sip-tuntas-table">
                    <caption class="sr-only">
                        Laporan dalam cakupan akses Anda
                    </caption>
                    <thead>
                        <tr>
                            <th>Laporan</th>
                            <th>Sumber</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Temuan terlihat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="report in reports.data" :key="report.id">
                            <td>
                                <Link
                                    :href="'/reports/' + report.id"
                                    class="sip-tuntas-link"
                                    >{{ report.title }}</Link
                                >
                                <p class="sip-tuntas-muted mt-1">
                                    {{
                                        report.report_number ||
                                        'Nomor belum dicatat'
                                    }}
                                </p>
                            </td>
                            <td>{{ report.source }}</td>
                            <td>{{ report.report_date.slice(0, 10) }}</td>
                            <td>
                                <StatusBadge
                                    :status="report.lifecycle_status"
                                    :label="
                                        report.lifecycle_status === 'closed'
                                            ? 'Ditutup'
                                            : 'Terbuka'
                                    "
                                />
                            </td>
                            <td>{{ report.findings_count ?? 0 }}</td>
                        </tr>
                        <tr v-if="!reports.data.length">
                            <td colspan="5" class="sip-tuntas-empty">
                                Belum ada laporan yang sesuai pencarian dan
                                cakupan akses Anda.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="reports.links" />
        </section>
        <section v-if="can('reports.export')" class="sip-tuntas-section">
            <div class="sip-tuntas-heading">
                <div>
                    <h2>Hasil ekspor</h2>
                    <p class="sip-tuntas-muted">
                        Ekspor diproses oleh worker. Akses diperiksa ulang saat
                        proses dan unduhan.
                    </p>
                </div>
                <button class="sip-tuntas-button secondary" @click="loadJobs">
                    Perbarui status
                </button>
            </div>
            <p v-if="jobsError" class="sip-tuntas-notice danger" role="alert">
                {{ jobsError }}
            </p>
            <p v-if="!jobs.length && !jobsError" class="sip-tuntas-empty">
                Belum ada permintaan ekspor.
            </p>
            <div
                v-for="job in jobs"
                :key="job.id"
                class="sip-tuntas-item sip-tuntas-actions"
            >
                <span>Ekspor #{{ job.id }} · {{ job.status }}</span
                ><a
                    v-if="job.status === 'completed'"
                    class="sip-tuntas-link"
                    :href="'/exports/' + job.id + '/download'"
                    >Unduh CSV</a
                ><span v-if="job.error_message" class="sip-tuntas-muted">{{
                    job.error_message
                }}</span>
            </div>
        </section></Page
    >
</template>
