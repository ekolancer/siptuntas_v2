<script setup lang="ts">
import MoneyInput from './MoneyInput.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import type { Finding, Submission } from './domain';
import ActionButton from './ActionButton.vue';
const props = defineProps<{ finding: Finding; submission: Submission }>();
const form = useForm({
    lock_version: props.finding.lock_version,
    content_version: props.finding.content_version,
    submission_id: props.submission.id,
    items: props.finding.recommendations.map((r) => ({
        recommendation_id: r.id,
        recommended_status: '',
        reviewed_amount: r.kind === 'financial' ? '' : (null as string | null),
        review_description: '',
        improvement_guidance: '',
    })),
});
function submit() {
    form.post('/temuan/' + props.finding.public_id + '/review', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>
<template>
    <form class="review-form" :aria-busy="form.processing" @submit.prevent="submit">
        <header class="review-heading">
            <h3>Penilaian Verifikator</h3>
            <p class="sip-tuntas-muted">
                Nilai kesesuaian bukti pengajuan revisi {{ submission.revision_no }} dengan saran.
                Penilaian baru membatalkan persetujuan Admin untuk saran yang dinilai; persetujuan saran lain tetap berlaku.
            </p>
        </header>
        <div
            v-for="(item, index) in form.items"
            :key="item.recommendation_id"
            class="review-item"
        >
            <h4 v-if="form.items.length > 1">
                Saran {{ index + 1 }}:
                {{ finding.recommendations[index].content }}
            </h4>
            <div class="sip-tuntas-form-grid review-grid">
                <div class="sip-tuntas-field">
                    <label :for="'review-status' + index"
                        >Hasil verifikasi (wajib)</label
                    ><FormSelect
                        :id="'review-status' + index"
                        v-model="item.recommended_status"
                        :disabled="form.processing"
                        :aria-describedby="'review-status-help' + index"
                        required
                    >
                        <option value="">Pilih hasil verifikasi</option>
                        <option value="SS">Sesuai saran (SS)</option>
                        <option value="BSS">Belum sesuai saran (BSS)</option>
                    </FormSelect>
                    <p :id="'review-status-help' + index" class="review-help" aria-live="polite">
                        <template v-if="item.recommended_status === 'BSS'">Jelaskan kekurangan bukti dan perbaikan yang perlu dilakukan PIC.</template>
                        <template v-else-if="item.recommended_status === 'SS'">Jelaskan bukti yang mendasari penilaian sesuai saran.</template>
                        <template v-else>Pilih berdasarkan kesesuaian bukti dengan saran.</template>
                    </p>
                </div>
                <div
                    v-if="finding.recommendations[index].kind === 'financial'"
                    class="sip-tuntas-field"
                >
                    <label :for="'review-amount' + index"
                        >Nilai yang terverifikasi (rupiah, wajib)</label
                    ><MoneyInput
                        :id="'review-amount' + index"
                        v-model="item.reviewed_amount"
                        :disabled="form.processing"
                        required
                        inputmode="decimal"
                        placeholder="100.000.000,00"
                    />
                </div>
                <div class="sip-tuntas-field wide">
                    <label :for="'review-description' + index"
                        >Dasar penilaian (wajib)</label
                    ><FormTextarea
                        :id="'review-description' + index"
                        v-model="item.review_description"
                        :disabled="form.processing"
                        required
                    />
                </div>
                <div
                    v-if="item.recommended_status === 'BSS'"
                    class="sip-tuntas-field wide review-guidance"
                >
                    <label :for="'review-guidance' + index"
                        >Perbaikan yang harus dilakukan PIC (wajib)</label
                    >
                    <FormTextarea
                        :id="'review-guidance' + index"
                        v-model="item.improvement_guidance"
                        :disabled="form.processing"
                        required
                        maxlength="20000"
                    />
                </div>
            </div>
        </div>
        <footer class="review-footer">
            <p class="review-help">Penilaian dikirim ke Admin untuk divalidasi.</p>
            <ActionButton type="submit" class="review-submit" :disabled="form.processing">
                {{ form.processing ? 'Mengirim penilaian…' : 'Kirim penilaian ke Admin' }}
            </ActionButton>
        </footer>
        <div
            v-if="Object.keys(form.errors).length"
            role="alert"
            class="sip-tuntas-notice danger mt-4"
        >
            <p v-for="(error, key) in form.errors" :key="key">{{ error }}</p>
        </div>
    </form>
</template>

<style scoped>
.review-form { min-width: 0; color: var(--foreground); }
.review-heading { margin-bottom: 1.5rem; }
.review-heading h3 { margin: 0 0 0.5rem; font-size: 1rem; font-weight: 650; }
.review-heading p { margin: 0; max-width: 75ch; line-height: 1.65; }
.review-item { padding-block: 1.25rem; border-top: 1px solid var(--border); }
.review-item h4 { margin: 0 0 1rem; font-size: 0.9375rem; font-weight: 650; line-height: 1.6; overflow-wrap: anywhere; }
.review-grid { gap: 1.25rem; }
.review-form :deep([role='combobox']) { min-height: 2.75rem; height: auto; text-align: left; }
.review-form :deep([data-slot='select-value']) { white-space: normal; overflow-wrap: anywhere; }
.review-help { margin: 0; color: var(--muted-foreground); font-size: 0.8125rem; line-height: 1.6; }
.review-guidance { padding: 1rem; border: 1px solid var(--warning-border); border-radius: var(--layout-control-radius); background: var(--warning-surface); }
.review-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding-top: 1.25rem; border-top: 1px solid var(--border); }
.review-submit { min-height: 2.75rem; height: auto; white-space: normal; }
@media (max-width: 40rem) {
    .review-grid { grid-template-columns: minmax(0, 1fr); }
    .review-submit { width: 100%; }
}
</style>
