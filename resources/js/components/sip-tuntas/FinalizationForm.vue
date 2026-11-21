<script setup lang="ts">
import FormInput from './FormInput.vue';
import FormTextarea from './FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { money } from '@/composables/useAccess';
import type { Finding, Submission, Review } from './domain';
import ActionButton from './ActionButton.vue';
const props = defineProps<{
    finding: Finding;
    submission: Submission;
    review: Review;
}>();
const confirmed = ref(false);
const bssIds = computed(() =>
    props.review.items
        .filter((i) => i.recommended_status === 'BSS')
        .map((i) => i.recommendation_id),
);
const action = ref<'approve' | 'return_pic' | 'return_verifier'>(
    bssIds.value.length ? 'return_pic' : 'approve',
);
const form = useForm({
    lock_version: props.finding.lock_version,
    content_version: props.finding.content_version,
    submission_id: props.submission.id,
    review_id: props.review.id,
    recommendation_id: props.finding.recommendations[0].id,
    action: 'approve',
    reason: '',
    recommendation_ids: [...bssIds.value],
});
function choose(value: typeof action.value) {
    action.value = value;
    form.clearErrors();
    form.recommendation_ids = value === 'return_pic' ? [...bssIds.value] : [];
}
function submit() {
    form.action = action.value;
    if (action.value === 'return_pic') {
        form.recommendation_ids = [...bssIds.value];
    }
    form.post(
        `/temuan/${props.finding.public_id}/${action.value === 'return_verifier' ? 'kembalikan-verifikator' : 'finalize'}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                confirmed.value = false;
            },
        },
    );
}
</script>
<template>
    <form @submit.prevent="submit">
        <p class="sip-tuntas-muted mb-4">
            Periksa penilaian Verifikator revisi
            {{ review.revision_no }} terhadap bukti dukung. Persetujuan
            mengambil status dan nilai berikut secara otomatis.
        </p>
        <div
            v-for="item in review.items"
            :key="item.recommendation_id"
            class="sip-tuntas-item"
        >
            <h3>
                {{
                    finding.recommendations.find(
                        (r) => r.id === item.recommendation_id,
                    )?.content
                }}
            </h3>
            <p class="font-medium">
                Usulan: {{ item.recommended_status
                }}<template
                    v-if="
                        finding.recommendations.find(
                            (r) => r.id === item.recommendation_id,
                        )?.kind === 'financial'
                    "
                >
                    · {{ money(item.reviewed_amount) }}</template
                >
            </p>
            <p class="mt-2 whitespace-pre-wrap">
                {{ item.review_description }}
            </p>
            <p
                v-if="item.improvement_guidance"
                class="mt-2 whitespace-pre-wrap"
            >
                <strong>Arahan perbaikan:</strong>
                {{ item.improvement_guidance }}
            </p>
        </div>
        <fieldset class="mt-4 space-y-2">
            <legend class="sip-tuntas-label">Tindakan validasi</legend>
            <label v-if="!bssIds.length" class="sip-tuntas-check"
                ><input
                    type="radio"
                    name="validation-action"
                    :checked="action === 'approve'"
                    @change="choose('approve')"
                />Setujui penilaian Verifikator</label
            >
            <label v-if="bssIds.length" class="sip-tuntas-check"
                ><input
                    type="radio"
                    name="validation-action"
                    :checked="action === 'return_pic'"
                    @change="choose('return_pic')"
                />Setujui BSS dan kembalikan ke PIC untuk memperbaiki
                bukti</label
            >
            <label class="sip-tuntas-check"
                ><input
                    type="radio"
                    name="validation-action"
                    :checked="action === 'return_verifier'"
                    @change="choose('return_verifier')"
                />Kembalikan ke Verifikator karena penilaian tidak sesuai
                bukti</label
            >
        </fieldset>
        <template v-if="action !== 'approve'">
            <div v-if="action === 'return_pic'" class="mt-4">
                <h3>Rekomendasi yang dikembalikan ke PIC</h3>
                <p class="sip-tuntas-muted mt-2">
                    Seluruh rekomendasi BSS otomatis disertakan. PIC perlu
                    memperbaiki semuanya sebelum mengirim bukti baru.
                </p>
                <ul class="mt-2 list-disc pl-5">
                    <li v-for="id in bssIds" :key="id">
                        {{
                            finding.recommendations.find((r) => r.id === id)
                                ?.content
                        }}
                    </li>
                </ul>
            </div>
            <fieldset v-else class="mt-4">
                <legend class="sip-tuntas-label">
                    Rekomendasi yang perlu diperbaiki Verifikator
                </legend>
                <label
                    v-for="item in review.items"
                    :key="item.recommendation_id"
                    class="sip-tuntas-check"
                >
                    <FormInput
                        v-model="form.recommendation_ids"
                        type="checkbox"
                        :value="item.recommendation_id"
                    />
                    {{
                        finding.recommendations.find(
                            (r) => r.id === item.recommendation_id,
                        )?.content
                    }}
                </label>
            </fieldset>
            <div class="sip-tuntas-field mt-4">
                <label for="return-reason">Alasan dan arahan pengembalian</label
                ><FormTextarea
                    id="return-reason"
                    v-model="form.reason"
                    required
                    maxlength="2000"
                />
            </div>
        </template>
        <label class="sip-tuntas-check mt-4"
            ><FormInput v-model="confirmed" type="checkbox" required />Saya
            telah memeriksa bukti, nilai, dan substansi penilaian.</label
        >
        <ActionButton
            type="submit"
            class="mt-4"
            :disabled="
                form.processing ||
                !confirmed ||
                (action !== 'approve' && !form.recommendation_ids.length)
            "
            >{{
                form.processing
                    ? 'Menyimpan…'
                    : action === 'return_verifier'
                      ? 'Kembalikan ke Verifikator'
                      : action === 'return_pic'
                        ? 'Setujui BSS dan kembalikan ke PIC'
                        : 'Setujui penilaian'
            }}</ActionButton
        >
        <div
            v-if="Object.keys(form.errors).length"
            role="alert"
            class="sip-tuntas-notice danger mt-4"
        >
            <p v-for="(error, key) in form.errors" :key="key">{{ error }}</p>
        </div>
    </form>
</template>
