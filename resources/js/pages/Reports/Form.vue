<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import ReportPage from '@/components/shared/ReportPage.vue';
import FormInput from '@/components/shared/FormInput.vue';
import FormSelect from '@/components/shared/FormSelect.vue';
import FormTextarea from '@/components/shared/FormTextarea.vue';
import FindingFields, {
    type FindingInput,
    type Unit,
} from '@/components/findings/FindingFields.vue';
const props = defineProps<{
    report: {
        public_id: string;
        lock_version: number;
        title: string;
        report_date: string;
        report_number: string;
        issuer: string;
    } | null;
    units: Unit[];
}>();
const blankFinding = (): FindingInput => ({
    title: '',
    description: '',
    audited_unit_id: '',
    handling_unit_id: '',
    recommendations: [{ content: '', kind: 'financial', amount: '' }],
});
const form = useForm({
    source: 'APIP',
    title: props.report?.title ?? '',
    report_date: props.report?.report_date.slice(0, 10) ?? '',
    report_number: props.report?.report_number ?? '',
    issuer: props.report?.issuer ?? '',
    audit_year: '',
    report_link: '',
    assignment_link: '',
    lock_version: props.report?.lock_version ?? 0,
    reason: '',
    findings: [blankFinding()],
});
const back = props.report ? `/laporan/${props.report.public_id}` : '/laporan';
function submit() {
    form.post(props.report ? `${back}/correct` : '/laporan');
}
</script>
<template>
    <ReportPage
        :title="report ? 'Koreksi laporan' : 'Tambah laporan'"
        :back-href="back"
        back-label="Kembali ke laporan"
        :errors="form.errors"
        description="Isi identitas laporan sebelum mencatat temuan dan saran di dalamnya."
    >
        <form
            class="report-entry-form"
            :aria-busy="form.processing"
            @submit.prevent="submit"
        >
            <fieldset class="sip-tuntas-section" :disabled="form.processing">
                <legend>Identitas laporan</legend>
                <div class="sip-tuntas-form-grid">
                    <div v-if="!report" class="sip-tuntas-field">
                        <label for="source">Sumber pemeriksaan</label
                        ><FormSelect id="source" v-model="form.source"
                            ><option>APIP</option>
                            <option>BPK</option>
                            <option>BPKP</option></FormSelect
                        >
                    </div>
                    <div class="sip-tuntas-field wide">
                        <label for="title">Judul laporan</label
                        ><FormInput
                            id="title"
                            v-model="form.title"
                            required
                            maxlength="512"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="date">Tanggal laporan</label
                        ><FormInput
                            id="date"
                            v-model="form.report_date"
                            type="date"
                            required
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="number">Nomor laporan</label
                        ><FormInput
                            id="number"
                            v-model="form.report_number"
                            maxlength="255"
                        />
                    </div>
                    <div class="sip-tuntas-field">
                        <label for="issuer">Penerbit</label
                        ><FormInput
                            id="issuer"
                            v-model="form.issuer"
                            maxlength="255"
                        />
                    </div>
                    <template v-if="!report">
                        <div class="sip-tuntas-field">
                            <label for="year">Tahun audit</label
                            ><FormInput
                                id="year"
                                v-model="form.audit_year"
                                type="number"
                                min="1900"
                                max="2200"
                            />
                        </div>
                        <div class="sip-tuntas-field">
                            <label for="report-link"
                                >Tautan LHP (opsional)</label
                            ><FormInput
                                id="report-link"
                                v-model="form.report_link"
                                type="url"
                            />
                        </div>
                        <div class="sip-tuntas-field">
                            <label for="assignment-link"
                                >Tautan surat tugas (opsional)</label
                            ><FormInput
                                id="assignment-link"
                                v-model="form.assignment_link"
                                type="url"
                            />
                        </div>
                    </template>
                    <div v-else class="sip-tuntas-field wide">
                        <label for="reason">Alasan koreksi laporan</label
                        ><FormTextarea
                            id="reason"
                            v-model="form.reason"
                            required
                            maxlength="2000"
                        />
                    </div>
                </div>
            </fieldset>
            <fieldset
                v-if="!report"
                class="sip-tuntas-section"
                :disabled="form.processing"
            >
                <legend>Temuan dan saran</legend>
                <section
                    v-for="(finding, index) in form.findings"
                    :key="index"
                    class="sip-tuntas-item"
                >
                    <div class="sip-tuntas-heading">
                        <h2>Temuan {{ index + 1 }}</h2>
                        <button
                            type="button"
                            class="sip-tuntas-button secondary"
                            :disabled="form.findings.length <= 1"
                            :aria-label="`Hapus temuan ${index + 1} beserta sarannya`"
                            @click="form.findings.splice(index, 1)"
                        >
                            Hapus temuan dan sarannya
                        </button>
                    </div>
                    <FindingFields
                        v-model="form.findings[index]"
                        :units="units"
                        audited-unit-level="eselon2"
                        :prefix="`finding-${index}-`"
                    />
                </section>
                <div class="sip-tuntas-actions">
                    <button
                        type="button"
                        class="sip-tuntas-button secondary"
                        :disabled="form.findings.length >= 200"
                        @click="form.findings.push(blankFinding())"
                    >
                        Tambah temuan</button
                    ><span aria-live="polite"
                        >{{ form.findings.length }} dari 200 temuan</span
                    >
                </div>
            </fieldset>
            <div class="sip-tuntas-actions">
                <Link :href="back" class="sip-tuntas-button secondary"
                    >Batal</Link
                ><button class="sip-tuntas-button" :disabled="form.processing">
                    {{
                        form.processing
                            ? 'Menyimpan…'
                            : report
                              ? 'Simpan koreksi laporan'
                              : 'Simpan laporan dan temuan'
                    }}
                </button>
            </div>
        </form>
    </ReportPage>
</template>
