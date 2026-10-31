<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { money } from '@/composables/useAccess';
import type { Finding, Submission, Review } from './domain';
import ActionButton from './ActionButton.vue';
const props = defineProps<{
    finding: Finding;
    submission: Submission;
    review: Review;
}>();
const confirmed = ref(false);
const form = useForm({
    lock_version: props.finding.lock_version,
    content_version: props.finding.content_version,
    submission_id: props.submission.id,
    review_id: props.review.id,
    items: props.finding.recommendations.map((r) => ({
        recommendation_id: r.id,
        final_status: '',
        recognized_amount:
            r.kind === 'financial' ? '' : (null as string | null),
        verification_description: '',
    })),
});
function reviewed(id: number) {
    return props.review.items.find((r) => r.recommendation_id === id);
}
function submit() {
    form.lock_version = props.finding.lock_version;
    form.content_version = props.finding.content_version;
    form.submission_id = props.submission.id;
    form.review_id = props.review.id;
    form.post('/findings/' + props.finding.id + '/finalize', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            confirmed.value = false;
        },
    });
}
</script>
<template>
    <form @submit.prevent="submit">
        <p class="sip-tuntas-muted mb-4">
            Finalisasi menggunakan review revisi {{ review.revision_no }}. Nilai
            SS keuangan diambil otomatis dari review yang berlaku. BSS
            memerlukan input nilai diakui.
        </p>
        <div
            v-for="(item, index) in form.items"
            :key="item.recommendation_id"
            class="sip-tuntas-item"
        >
            <h3>
                Saran {{ index + 1 }}:
                {{ finding.recommendations[index].content }}
            </h3>
            <p class="sip-tuntas-muted mb-3">
                Review:
                {{ reviewed(item.recommendation_id)?.recommended_status }} ·
                {{ money(reviewed(item.recommendation_id)?.reviewed_amount) }}
            </p>
            <div class="sip-tuntas-form-grid">
                <div class="sip-tuntas-field">
                    <label :for="'final-status' + index">Status final</label
                    ><FormSelect
                        :id="'final-status' + index"
                        v-model="item.final_status"
                        required
                    >
                        <option value="">Pilih keputusan</option>
                        <option value="SS">SS · Sesuai saran</option>
                        <option value="BSS">BSS · Belum sesuai saran</option>
                    </FormSelect>
                </div>
                <div
                    v-if="finding.recommendations[index].kind === 'financial'"
                    class="sip-tuntas-field"
                >
                    <template v-if="item.final_status === 'SS'"
                        ><span class="sip-tuntas-label"
                            >Nilai final otomatis dari review</span
                        >
                        <p class="sip-tuntas-notice">
                            {{
                                money(
                                    reviewed(item.recommendation_id)
                                        ?.reviewed_amount,
                                )
                            }}
                        </p></template
                    ><template v-else-if="item.final_status === 'BSS'"
                        ><label :for="'final-amount' + index"
                            >Nilai diakui final (rupiah)</label
                        ><FormInput
                            :id="'final-amount' + index"
                            v-model="item.recognized_amount"
                            required
                            inputmode="decimal"
                            placeholder="75000000.00"
                    /></template>
                </div>
                <div class="sip-tuntas-field wide">
                    <label :for="'final-description' + index"
                        >Deskripsi keputusan dan alasan perbedaan</label
                    ><FormTextarea
                        :id="'final-description' + index"
                        v-model="item.verification_description"
                        required
                    />
                </div>
            </div>
        </div>
        <label class="sip-tuntas-check mt-4"
            ><FormInput v-model="confirmed" type="checkbox" required />Saya telah
            memeriksa bukti, nilai, dan pemenuhan substansi seluruh
            saran.</label
        ><ActionButton
            type="submit"
            class="mt-4"
            :disabled="form.processing || !confirmed"
        >
            {{ form.processing ? 'Menyimpan…' : 'Konfirmasi finalisasi' }}
        </ActionButton>
        <div
            v-if="Object.keys(form.errors).length"
            role="alert"
            class="sip-tuntas-notice danger mt-4"
        >
            <p v-for="(error, key) in form.errors" :key="key">{{ error }}</p>
        </div>
    </form>
</template>
