<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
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
    })),
});
function submit() {
    form.lock_version = props.finding.lock_version;
    form.content_version = props.finding.content_version;
    form.submission_id = props.submission.id;
    form.post('/findings/' + props.finding.id + '/review', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>
<template>
    <form @submit.prevent="submit">
        <p class="sip-tuntas-muted mb-4">
            Periksa seluruh saran atas pengajuan revisi
            {{ submission.revision_no }}. Review baru membatalkan finalisasi
            yang merujuk review sebelumnya.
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
            <div class="sip-tuntas-form-grid">
                <div class="sip-tuntas-field">
                    <label :for="'review-status' + index"
                        >Rekomendasi hasil review</label
                    ><FormSelect
                        :id="'review-status' + index"
                        v-model="item.recommended_status"
                        required
                    >
                        <option value="">Pilih hasil</option>
                        <option value="SS">SS · Sesuai saran</option>
                        <option value="BSS">BSS · Belum sesuai saran</option>
                    </FormSelect>
                </div>
                <div
                    v-if="finding.recommendations[index].kind === 'financial'"
                    class="sip-tuntas-field"
                >
                    <label :for="'review-amount' + index"
                        >Nilai hasil review (rupiah)</label
                    ><FormInput
                        :id="'review-amount' + index"
                        v-model="item.reviewed_amount"
                        required
                        inputmode="decimal"
                        placeholder="100000000.00"
                    />
                </div>
                <div class="sip-tuntas-field wide">
                    <label :for="'review-description' + index"
                        >Deskripsi hasil pemeriksaan</label
                    ><FormTextarea
                        :id="'review-description' + index"
                        v-model="item.review_description"
                        required
                    />
                </div>
            </div>
        </div>
        <ActionButton type="submit" class="mt-4" :disabled="form.processing">
            {{ form.processing ? 'Menyimpan…' : 'Simpan review seluruh saran' }}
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
