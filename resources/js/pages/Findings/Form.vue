<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import ReportPage from '@/components/sip-tuntas/ReportPage.vue';
import FindingFields, { type Unit } from '@/components/sip-tuntas/FindingFields.vue';
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import type { Finding, Recommendation } from '@/components/sip-tuntas/domain';
const props = defineProps<{ mode: string; report: { public_id: string; lock_version: number; title: string }; finding: Finding | null; recommendation: Recommendation | null; units: Unit[] }>();
const isRecommendation = props.mode.startsWith('recommendation-');
const correcting = props.mode.endsWith('-correct');
const title = `${correcting ? 'Koreksi' : 'Tambah'} ${isRecommendation ? 'saran' : 'temuan'}`;
const back = props.finding ? `/temuan/${props.finding.public_id}` : `/laporan/${props.report.public_id}`;
const form = useForm({ lock_version: props.finding?.lock_version ?? props.report.lock_version, content_version: props.finding?.content_version ?? 1, recommendation_version: props.recommendation?.content_version ?? null, reason: '', title: props.finding?.title ?? '', description: props.finding?.description ?? '', audited_unit_id: props.finding?.audited_unit_id ?? '', handling_unit_id: props.finding?.handling_unit_id ?? '', affected_recommendation_ids: [] as number[], recommendations: props.finding?.recommendations.map(r => ({ id: r.id, content: r.content, kind: r.kind, amount: r.effective_baseline_amount })) ?? [{ content: '', kind: 'financial', amount: '' }], content: props.recommendation?.content ?? '', kind: props.recommendation?.kind ?? 'financial', amount: props.recommendation?.effective_baseline_amount ?? '' });
function submit() {
    const url = isRecommendation ? `${back}/saran${correcting ? `/${props.recommendation!.id}/correct` : ''}` : correcting ? `${back}/correct` : `${back}/temuan`;
    form.post(url);
}
</script>
<template>
    <ReportPage :title="title" :back-href="back" back-label="Batal dan kembali" :description="report.title" :errors="form.errors">
        <form class="report-entry-form" :aria-busy="form.processing" @submit.prevent="submit">
            <fieldset class="sip-tuntas-section" :disabled="form.processing">
                <legend>{{ isRecommendation ? 'Identitas saran' : 'Identitas temuan dan saran' }}</legend>
                <template v-if="isRecommendation">
                    <p class="sip-tuntas-muted mb-4">Temuan: {{ finding?.title }}. {{ correcting ? 'Hanya bukti dan penilaian saran ini yang perlu diulang. Hasil saran lain tetap dipertahankan.' : 'Saran baru diproses terpisah dari saran lain.' }}</p>
                    <div class="sip-tuntas-form-grid">
                        <div class="sip-tuntas-field wide"><label for="content">Isi saran</label><FormTextarea id="content" v-model="form.content" required maxlength="20000" /></div>
                        <div class="sip-tuntas-field"><label for="kind">Jenis saran</label><FormSelect id="kind" v-model="form.kind" @update:model-value="form.amount = ''"><option value="financial">Keuangan</option><option value="nonfinancial">Nonkeuangan</option></FormSelect></div>
                        <div v-if="form.kind === 'financial'" class="sip-tuntas-field"><label for="amount">Nilai saran (Rupiah)</label><FormInput id="amount" v-model="form.amount" required inputmode="decimal" maxlength="32" /></div>
                    </div>
                </template>
                <FindingFields v-else v-model="form" :units="units" prefix="finding-" audited-unit-level="eselon2" :identity-only="correcting" />
                <template v-if="correcting && !isRecommendation">
                    <fieldset class="sip-tuntas-item"><legend>Saran terdampak koreksi temuan</legend><p class="sip-tuntas-muted">Pilih saran yang bukti dan penilaiannya harus diulang. Saran lain tetap dipertahankan.</p><label v-for="rec in finding?.recommendations" :key="rec.id" class="sip-tuntas-check"><input v-model="form.affected_recommendation_ids" type="checkbox" :value="rec.id" />{{ rec.content }}</label></fieldset>
                </template>
                <div v-if="correcting || isRecommendation" class="sip-tuntas-field mt-4"><label for="reason">{{ correcting ? 'Alasan koreksi' : 'Alasan penambahan saran' }}</label><FormTextarea id="reason" v-model="form.reason" required maxlength="2000" /></div>
            </fieldset>
            <div class="sip-tuntas-actions"><Link :href="back" class="sip-tuntas-button secondary">Batal</Link><button class="sip-tuntas-button" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : `${correcting ? 'Simpan koreksi' : 'Simpan'} ${isRecommendation ? 'saran' : 'temuan'}` }}</button></div>
        </form>
    </ReportPage>
</template>
