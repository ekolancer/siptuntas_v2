<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import MoneyInput from '@/components/shared/MoneyInput.vue';
import FindingSelect from '@/components/findings/FindingSelect.vue';
import FormTextarea from '@/components/shared/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import type { Finding, Submission } from '@/types/findings';
import ActionButton from '@/components/shared/ActionButton.vue';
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
    <form
        class="review-form"
        :aria-busy="form.processing"
        @submit.prevent="submit"
    >
        <header class="review-heading">
            <h3>Penilaian Verifikator</h3>
            <p class="sip-tuntas-muted">
                Nilai kesesuaian bukti pengajuan revisi
                {{ submission.revision_no }} dengan saran. Penilaian baru
                membatalkan persetujuan Admin untuk saran yang dinilai;
                persetujuan saran lain tetap berlaku.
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
                    ><FindingSelect
                        :id="'review-status' + index"
                        v-model="item.recommended_status"
                        label="Hasil verifikasi"
                        placeholder="Pilih hasil verifikasi"
                        :options="[
                            { value: 'SS', label: 'Sesuai saran (SS)' },
                            { value: 'BSS', label: 'Belum sesuai saran (BSS)' },
                        ]"
                        :disabled="form.processing"
                        :aria-describedby="'review-status-help' + index"
                        required
                    />
                    <p
                        :id="'review-status-help' + index"
                        class="review-help"
                        aria-live="polite"
                    >
                        <template v-if="item.recommended_status === 'BSS'"
                            >Jelaskan kekurangan bukti dan perbaikan yang perlu
                            dilakukan PIC.</template
                        >
                        <template v-else-if="item.recommended_status === 'SS'"
                            >Jelaskan bukti yang mendasari penilaian sesuai
                            saran.</template
                        >
                        <template v-else
                            >Pilih berdasarkan kesesuaian bukti dengan
                            saran.</template
                        >
                    </p>
                </div>
                <div
                    v-if="finding.recommendations[index].kind === 'financial'"
                    class="sip-tuntas-field"
                >
                    <label :for="'review-amount' + index"
                        >Nilai yang terverifikasi (rupiah, wajib)</label
                    >
                    <div class="review-money">
                        <span aria-hidden="true">Rp</span>
                        <MoneyInput
                            :id="'review-amount' + index"
                            v-model="item.reviewed_amount"
                            :disabled="form.processing"
                            required
                            inputmode="decimal"
                            placeholder="100.000.000,00"
                        />
                    </div>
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
            <p class="review-help">
                Penilaian dikirim ke Admin untuk divalidasi.
            </p>
            <ActionButton
                type="submit"
                class="review-submit"
                :disabled="form.processing"
            >
                {{
                    form.processing
                        ? 'Mengirim penilaian…'
                        : 'Kirim penilaian ke Admin'
                }}
            </ActionButton>
        </footer>
        <ValidationSummary :errors="form.errors" />
    </form>
</template>

<style scoped>
.review-form {
    min-width: 0;
    color: var(--foreground);
}
.review-heading {
    margin-bottom: 1.5rem;
}
.review-heading h3 {
    margin: 0 0 0.5rem;
    font-size: 1rem;
    font-weight: 650;
}
.review-heading p {
    margin: 0;
    max-width: 75ch;
    line-height: 1.65;
}
.review-item {
    padding-block: 1.25rem;
    border-top: 1px solid var(--border);
}
.review-item h4 {
    margin: 0 0 1rem;
    font-size: 0.9375rem;
    font-weight: 650;
    line-height: 1.6;
    overflow-wrap: anywhere;
}
.review-grid {
    gap: 1.25rem;
}
.review-grid > .sip-tuntas-field {
    min-width: 0;
    align-content: start;
}
.review-money {
    position: relative;
}
.review-money > span {
    position: absolute;
    top: 50%;
    left: 0.875rem;
    z-index: 1;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    font-weight: 650;
    transform: translateY(-50%);
    pointer-events: none;
}
.review-form .review-money :deep(input[data-slot='input']) {
    min-height: 2.75rem;
    height: 2.75rem;
    padding-inline: 2.75rem 0.75rem;
    font-variant-numeric: tabular-nums;
}
.review-form :deep(.finding-select-trigger) {
    min-height: 2.75rem;
    font-size: 0.875rem;
}
.review-form :deep(.finding-select-value) {
    padding: 0.625rem 0.75rem;
}
.review-form :deep(.finding-select-toggle) {
    flex-basis: 2.75rem;
}
.review-help {
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.6;
}
.review-guidance {
    padding: 1rem;
    border: 1px solid var(--warning-border);
    border-radius: var(--layout-control-radius);
    background: var(--warning-surface);
}
.review-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding-top: 1.25rem;
    border-top: 1px solid var(--border);
}
.review-submit {
    min-height: 2.75rem;
    height: auto;
    white-space: normal;
}
@media (max-width: 40rem) {
    .review-grid {
        grid-template-columns: minmax(0, 1fr);
    }
    .review-submit {
        width: 100%;
    }
}
</style>
