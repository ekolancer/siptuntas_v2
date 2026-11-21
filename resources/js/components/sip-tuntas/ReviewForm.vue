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
    <form @submit.prevent="submit">
        <p class="sip-tuntas-muted mb-4">
            Periksa saran ini atas pengajuan revisi
            {{ submission.revision_no }}. Penilaian baru hanya membatalkan persetujuan
            Admin untuk saran ini; saran lain tetap berlaku.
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
                        >Usulan Status Rekomendasi</label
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
                        >Nilai hasil verifikasi (rupiah)</label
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
                        >Deskripsi hasil verifikasi</label
                    ><FormTextarea
                        :id="'review-description' + index"
                        v-model="item.review_description"
                        required
                    />
                </div>
                <div
                    v-if="item.recommended_status === 'BSS'"
                    class="sip-tuntas-field wide"
                >
                    <label :for="'review-guidance' + index"
                        >Arahan perbaikan untuk PIC</label
                    >
                    <FormTextarea
                        :id="'review-guidance' + index"
                        v-model="item.improvement_guidance"
                        required
                        maxlength="20000"
                    />
                </div>
            </div>
        </div>
        <ActionButton type="submit" class="mt-4" :disabled="form.processing">
            {{ form.processing ? 'Menyimpan…' : 'Ajukan penilaian ke Admin' }}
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
