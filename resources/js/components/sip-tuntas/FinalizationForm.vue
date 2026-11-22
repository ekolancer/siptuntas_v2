<script setup lang="ts">
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import FormTextarea from './FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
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
    <form class="finalization-form" :aria-busy="form.processing" @submit.prevent="submit">
        <header class="finalization-heading">
            <h3>Validasi penilaian</h3>
            <p class="sip-tuntas-muted">
                Tentukan tindak lanjut untuk penilaian revisi {{ review.revision_no }} di atas.
            </p>
        </header>
        <div class="sip-tuntas-field finalization-decision">
            <label for="validation-action">Tindakan validasi</label>
            <FormSelect
                id="validation-action"
                :model-value="action"
                :disabled="form.processing"
                required
                aria-describedby="validation-action-help"
                @update:model-value="choose"
            >
                <option v-if="!bssIds.length" value="approve">Setujui penilaian Verifikator</option>
                <option v-if="bssIds.length" value="return_pic">Setujui BSS dan kembalikan ke PIC</option>
                <option value="return_verifier">Kembalikan ke Verifikator</option>
            </FormSelect>
            <p id="validation-action-help" class="sip-tuntas-muted" aria-live="polite">
                <template v-if="action === 'approve'">Status dan nilai dari penilaian Verifikator akan menjadi hasil validasi.</template>
                <template v-else-if="action === 'return_pic'">Penilaian BSS (Belum sesuai saran) disetujui. Semua saran berstatus BSS dikembalikan ke PIC untuk perbaikan bukti.</template>
                <template v-else>Penilaian belum disetujui. Pilih saran yang perlu dinilai ulang dan jelaskan perbaikannya.</template>
            </p>
        </div>
        <template v-if="action !== 'approve'">
            <fieldset v-if="action === 'return_verifier'" class="mt-4">
                <legend class="sip-tuntas-label">
                    Pilih saran yang perlu dinilai ulang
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
                <label for="return-reason">{{ action === 'return_pic' ? 'Perbaikan bukti yang harus dilakukan PIC' : 'Alasan pengembalian dan arahan untuk Verifikator' }} (wajib)</label
                ><FormTextarea
                    id="return-reason"
                    v-model="form.reason"
                    required
                    maxlength="2000"
                    :disabled="form.processing"
                    aria-describedby="return-reason-count"
                />
                <small id="return-reason-count" class="finalization-count">{{ form.reason.length }} / 2000 karakter</small>
            </div>
        </template>
        <footer class="finalization-footer">
        <label class="sip-tuntas-check finalization-confirm"
            ><FormInput v-model="confirmed" type="checkbox" required :disabled="form.processing" />Saya
            telah memeriksa bukti, nilai, dan substansi penilaian.</label
        >
        <ActionButton
            type="submit"
            class="finalization-submit"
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
.finalization-form { min-width: 0; color: var(--foreground); }
.finalization-heading { margin-bottom: 1.25rem; }
.finalization-heading h3 { margin: 0 0 0.5rem; font-size: 1rem; font-weight: 650; }
.finalization-heading p { margin: 0; max-width: 75ch; line-height: 1.65; }
.finalization-decision { margin-top: 1.5rem; }
.finalization-decision :deep([role='combobox']) { min-height: 2.75rem; height: auto; text-align: left; }
.finalization-decision :deep([data-slot='select-value']) { white-space: normal; overflow-wrap: anywhere; }
.finalization-form .sip-tuntas-check { min-height: 2.75rem; align-items: flex-start; padding-block: 0.625rem; line-height: 1.6; }
.finalization-form .sip-tuntas-check :deep(input) { flex-shrink: 0; margin-top: 0.25rem; }
.finalization-count { text-align: right; color: var(--muted-foreground); font-variant-numeric: tabular-nums; }
.finalization-footer { display: flex; flex-direction: column; align-items: flex-start; gap: 1rem; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border); }
.finalization-confirm { margin: 0; max-width: 65ch; }
.finalization-submit { min-height: 2.75rem; height: auto; max-width: 100%; white-space: normal; text-align: center; }
@media (max-width: 40rem) {
    .finalization-submit { width: 100%; }
}
</style>
