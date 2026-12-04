<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import FormInput from '@/components/shared/FormInput.vue';
import { money } from '@/composables/useAccess';
import FormTextarea from '@/components/shared/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { Finding, Submission, Review } from '@/types/findings';
import ActionButton from '@/components/shared/ActionButton.vue';
const props = defineProps<{
    finding: Finding;
    submission: Submission;
    review: Review;
}>();
const confirmed = ref(false);
const recommendation = computed(() => props.finding.recommendations[0]);
const reviewItem = computed(() =>
    props.review.items.find(
        (item) => item.recommendation_id === recommendation.value.id,
    ),
);
const bssIds = computed(() =>
    props.review.items
        .filter((i) => i.recommendation_id === recommendation.value.id)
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
    recommendation_ids: [recommendation.value.id],
});
function choose(value: typeof action.value) {
    action.value = value;
    form.clearErrors();
    form.recommendation_ids = [recommendation.value.id];
}
function submit() {
    form.action = action.value;
    form.recommendation_ids = [recommendation.value.id];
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
    <form class="fz-form" :aria-busy="form.processing" @submit.prevent="submit">
        <header class="fz-head">
            <h3>Validasi penilaian</h3>
            <p>Tentukan tindak lanjut untuk hasil verifikasi ini.</p>
        </header>

        <!-- Langkah 1: apa yang dinilai Verifikator -->
        <section class="fz-section" aria-labelledby="fz-review-title">
            <header class="fz-section-head">
                <span class="fz-step" aria-hidden="true">1</span>
                <div>
                    <h4 id="fz-review-title">Hasil penilaian Verifikator</h4>
                </div>
            </header>
            <dl v-if="reviewItem" class="fz-review-result">
                <div>
                    <dt>Status penilaian</dt>
                    <dd>
                        <span
                            class="fz-chip"
                            :class="
                                reviewItem.recommended_status === 'SS'
                                    ? 'is-ss'
                                    : reviewItem.recommended_status === 'BSS'
                                      ? 'is-bss'
                                      : ''
                            "
                            >{{
                                reviewItem.recommended_status === 'SS'
                                    ? 'SS · Sesuai saran'
                                    : reviewItem.recommended_status === 'BSS'
                                      ? 'BSS · Belum sesuai saran'
                                      : reviewItem.recommended_status
                            }}</span
                        >
                    </dd>
                </div>
                <div v-if="recommendation.kind === 'financial'">
                    <dt>Nilai hasil verifikasi</dt>
                    <dd class="fz-review-amount">
                        {{ money(reviewItem.reviewed_amount) }}
                    </dd>
                </div>
                <div class="fz-review-description">
                    <dt>Deskripsi hasil verifikasi</dt>
                    <dd>{{ reviewItem.review_description }}</dd>
                </div>
            </dl>
            <p v-else class="fz-hint" role="status">
                Penilaian untuk saran ini belum tersedia.
            </p>
        </section>

        <!-- Langkah 2: pilih tindakan, lalu rincian bila perlu -->
        <section class="fz-section" aria-labelledby="fz-action-title">
            <header class="fz-section-head">
                <span class="fz-step" aria-hidden="true">2</span>
                <div>
                    <h4 id="fz-action-title">Pilih tindakan validasi</h4>
                    <p>Setiap pilihan menjelaskan apa yang akan terjadi.</p>
                </div>
            </header>

            <div
                id="validation-action"
                class="fz-options"
                role="radiogroup"
                aria-labelledby="fz-action-title"
            >
                <label
                    v-if="!bssIds.length"
                    class="fz-option fz-option--approve"
                >
                    <input
                        type="radio"
                        name="validation-action"
                        value="approve"
                        :checked="action === 'approve'"
                        :disabled="form.processing"
                        aria-describedby="fz-desc-approve"
                        @change="choose('approve')"
                    />
                    <span class="fz-radio" aria-hidden="true" />
                    <span class="fz-option-body">
                        <span class="fz-option-top">
                            <strong>Setujui penilaian Verifikator</strong>
                            <span class="fz-dest"
                                >Hasil validasi ditetapkan</span
                            >
                        </span>
                        <span id="fz-desc-approve" class="fz-option-desc"
                            >Status dan nilai dari penilaian Verifikator akan
                            menjadi hasil validasi.</span
                        >
                    </span>
                </label>
                <label v-if="bssIds.length" class="fz-option fz-option--pic">
                    <input
                        type="radio"
                        name="validation-action"
                        value="return_pic"
                        :checked="action === 'return_pic'"
                        :disabled="form.processing"
                        aria-describedby="fz-desc-pic"
                        @change="choose('return_pic')"
                    />
                    <span class="fz-radio" aria-hidden="true" />
                    <span class="fz-option-body">
                        <span class="fz-option-top">
                            <strong>Setujui BSS dan kembalikan ke PIC</strong>
                            <span class="fz-dest">Kembali ke PIC</span>
                        </span>
                        <span id="fz-desc-pic" class="fz-option-desc"
                            >Penilaian BSS (Belum sesuai saran) disetujui. Saran
                            ini dikembalikan ke PIC untuk perbaikan bukti;
                            progres saran lain tidak berubah.</span
                        >
                    </span>
                </label>
                <label class="fz-option fz-option--verifier">
                    <input
                        type="radio"
                        name="validation-action"
                        value="return_verifier"
                        :checked="action === 'return_verifier'"
                        :disabled="form.processing"
                        aria-describedby="fz-desc-verifier"
                        @change="choose('return_verifier')"
                    />
                    <span class="fz-radio" aria-hidden="true" />
                    <span class="fz-option-body">
                        <span class="fz-option-top">
                            <strong>Kembalikan ke Verifikator</strong>
                            <span class="fz-dest">Kembali ke Verifikator</span>
                        </span>
                        <span id="fz-desc-verifier" class="fz-option-desc"
                            >Penilaian saran ini belum disetujui dan
                            dikembalikan ke Verifikator untuk dinilai ulang.
                            Jelaskan alasan dan arahan perbaikannya.</span
                        >
                    </span>
                </label>
            </div>

            <div v-if="action !== 'approve'" class="fz-detail">
                <div v-if="action === 'return_pic'" class="fz-affected">
                    <h5>Saran yang dikembalikan ke PIC</h5>
                    <ul>
                        <li v-for="id in bssIds" :key="id">
                            <span class="fz-chip is-bss">BSS</span>
                            <span class="fz-review-text">{{
                                finding.recommendations.find((r) => r.id === id)
                                    ?.content
                            }}</span>
                        </li>
                    </ul>
                </div>

                <div class="fz-field">
                    <label for="return-reason"
                        >{{
                            action === 'return_pic'
                                ? 'Perbaikan bukti yang harus dilakukan PIC'
                                : 'Alasan pengembalian dan arahan untuk Verifikator'
                        }}
                        <span class="fz-req">(wajib)</span></label
                    >
                    <FormTextarea
                        id="return-reason"
                        v-model="form.reason"
                        required
                        maxlength="2000"
                        :disabled="form.processing"
                        aria-describedby="return-reason-count"
                    />
                    <small id="return-reason-count" class="fz-count"
                        >{{ form.reason.length }} / 2000 karakter</small
                    >
                </div>
            </div>
        </section>

        <div class="fz-confirm-row">
            <label class="fz-check fz-confirm">
                <FormInput
                    v-model="confirmed"
                    type="checkbox"
                    required
                    :disabled="form.processing"
                />
                <span class="fz-check-text"
                    >Saya telah memeriksa bukti, nilai, dan substansi
                    penilaian.</span
                >
            </label>

            <footer class="fz-footer">
                <ActionButton
                    type="submit"
                    class="fz-submit"
                    :disabled="form.processing || !confirmed || !reviewItem"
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
        </div>
        <ValidationSummary :errors="form.errors" />
    </form>
</template>

<style scoped>
.fz-form {
    container: fz / inline-size;
    display: grid;
    gap: 1rem;
    min-width: 0;
    color: var(--foreground);
}
.fz-head h3 {
    margin: 0;
    font-size: 1.125rem;
    font-weight: 700;
    letter-spacing: -0.015em;
}
.fz-head p {
    margin: 0.25rem 0 0;
    max-width: 70ch;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    line-height: 1.6;
}

/* ---------- Bagian bernomor ---------- */
.fz-section {
    display: grid;
    gap: 1rem;
    min-width: 0;
    padding: 1.25rem 1.375rem;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--card);
    box-shadow: var(--shadow-xs);
}
.fz-section-head {
    display: flex;
    align-items: center;
    gap: 0.875rem;
}
.fz-step {
    display: grid;
    flex: none;
    place-items: center;
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    background: var(--primary);
    color: var(--primary-foreground);
    font-size: 0.875rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.fz-section-head h4 {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: -0.01em;
    line-height: 1.35;
}
.fz-section-head p {
    margin: 0.125rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.5;
}

/* ---------- Ringkasan penilaian ---------- */
.fz-review-result {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 1.25rem 2rem;
    margin: 0;
}
.fz-review-result > div {
    min-width: 0;
}
.fz-review-result dt {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1.5;
}
.fz-review-result dd {
    margin: 0.5rem 0 0;
    font-size: 0.9375rem;
    line-height: 1.65;
    overflow-wrap: anywhere;
}
.fz-review-result .fz-chip {
    display: inline-block;
    max-width: 100%;
    padding: 0.25rem 0.625rem;
    border-radius: 0.5rem;
    font-size: 0.8125rem;
    white-space: normal;
}
.fz-review-description {
    grid-column: 1 / -1;
    padding-top: 1rem;
    border-top: 1px solid var(--border-subtle);
}
.fz-review-description dd {
    max-width: 75ch;
    white-space: pre-wrap;
}
.fz-review-result .fz-review-amount {
    font-size: 1.125rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.fz-review-list,
.fz-affected ul {
    display: grid;
    gap: 0.375rem;
    max-height: 14rem;
    margin: 0;
    padding: 0;
    overflow: auto;
    list-style: none;
}
.fz-review-list li,
.fz-affected li {
    display: flex;
    align-items: flex-start;
    gap: 0.625rem;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.625rem;
    font-size: 0.8125rem;
    line-height: 1.55;
}
.fz-review-text {
    min-width: 0;
    overflow-wrap: anywhere;
}
.fz-chip {
    flex: none;
    padding: 0.0625rem 0.55rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--muted);
    color: var(--muted-foreground);
    font-size: 0.6875rem;
    font-weight: 750;
    line-height: 1.5;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.fz-chip.is-ss {
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
}
.fz-chip.is-bss,
.fz-chip.is-warn {
    border-color: var(--warning-border);
    background: var(--warning-surface);
    color: var(--warning-foreground);
}

/* ---------- Pilihan tindakan ---------- */
.fz-options {
    display: grid;
    gap: 0.625rem;
}
.fz-option {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 0.875rem;
    margin: 0;
    padding: 1rem 1.125rem;
    border: 1.5px solid var(--border);
    border-radius: 0.875rem;
    background: var(--card);
    cursor: pointer;
    transition:
        border-color 0.16s ease,
        background-color 0.16s ease,
        box-shadow 0.16s ease;
}
.fz-option:hover {
    border-color: var(--border-accent);
}
.fz-option input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.fz-radio {
    flex: none;
    width: 1.25rem;
    height: 1.25rem;
    margin-top: 0.1rem;
    border: 2px solid var(--input);
    border-radius: 50%;
    background: var(--card);
    transition:
        border-color 0.16s ease,
        box-shadow 0.16s ease;
}
.fz-option:has(input:checked) {
    border-color: var(--primary);
    background: var(--surface-selected);
}
.fz-option:has(input:checked) .fz-radio {
    border-color: var(--primary);
    box-shadow:
        inset 0 0 0 4px var(--card),
        inset 0 0 0 20px var(--primary);
}
.fz-option:has(input:focus-visible) {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
.fz-option:has(input:disabled) {
    cursor: not-allowed;
    opacity: 0.6;
}
.fz-option-body {
    display: grid;
    flex: 1;
    gap: 0.25rem;
    min-width: 0;
}
.fz-option-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem 0.75rem;
    flex-wrap: wrap;
}
.fz-option-top strong {
    font-size: 0.9375rem;
    font-weight: 700;
    line-height: 1.4;
}
.fz-dest {
    padding: 0.0625rem 0.6rem;
    border-radius: 999px;
    background: var(--accent);
    color: var(--foreground);
    font-size: 0.6875rem;
    font-weight: 700;
    white-space: nowrap;
}
.fz-option-desc {
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.6;
}

/* ---------- Rincian ---------- */
.fz-detail {
    display: grid;
    gap: 1rem;
    padding-top: 1rem;
    border-top: 1px dashed var(--border);
}
.fz-affected h5 {
    margin: 0 0 0.5rem;
    color: var(--muted-foreground);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.fz-check {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    margin: 0;
    padding: 0.75rem 0.875rem;
    border: 1.5px solid var(--border);
    border-radius: 0.75rem;
    background: var(--card);
    font-size: 0.875rem;
    line-height: 1.6;
    cursor: pointer;
    transition:
        border-color 0.15s ease,
        background-color 0.15s ease;
}
.fz-check:hover {
    border-color: var(--border-accent);
}
.fz-check:has(input:checked) {
    border-color: var(--primary);
    background: var(--surface-selected);
}
.fz-check:has(input:focus-visible) {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
.fz-check :deep(input[type='checkbox']) {
    flex: none;
    width: 1.125rem;
    height: 1.125rem;
    margin-top: 0.2rem;
}
.fz-check-text {
    min-width: 0;
    overflow-wrap: anywhere;
}
.fz-check-text small {
    display: block;
    margin-top: 0.125rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}

.fz-field {
    display: grid;
    gap: 0.4rem;
    min-width: 0;
}
.fz-field label {
    font-size: 0.8125rem;
    font-weight: 700;
    line-height: 1.5;
}
.fz-field :deep(textarea) {
    width: 100%;
    min-height: 8rem;
    padding: 0.75rem;
    border: 1px solid var(--input);
    border-radius: var(--layout-control-radius);
    background: var(--card);
    color: var(--foreground);
    font: inherit;
    line-height: 1.6;
    resize: vertical;
}
.fz-field :deep(textarea:focus-visible) {
    border-color: var(--ring);
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.fz-field :deep(textarea:disabled) {
    cursor: not-allowed;
    opacity: 0.6;
}
.fz-req {
    color: var(--destructive-foreground);
    font-weight: 600;
}
.fz-count {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-variant-numeric: tabular-nums;
    text-align: right;
}

/* ---------- Konfirmasi & kirim ---------- */
.fz-confirm-row {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.75rem 1.5rem;
}
.fz-check.fz-confirm {
    flex: 0 1 auto;
    min-width: 0;
    min-height: 2.75rem;
    max-width: 65ch;
    align-items: center;
    padding: 0.5rem 0;
    border: 0;
    border-radius: 0.25rem;
    background: transparent;
    font-size: 0.8125rem;
}
.fz-confirm :deep(input[type='checkbox']) {
    margin-top: 0;
}
.fz-confirm-row .fz-footer {
    flex: 0 1 auto;
    padding: 0;
}
.fz-errors {
    padding: 0.875rem 1rem 0.875rem 1.125rem;
    border: 1px solid var(--destructive-border);
    border-left: 4px solid var(--destructive);
    border-radius: 0.75rem;
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
    font-size: 0.875rem;
    line-height: 1.6;
}
.fz-errors p {
    margin: 0.25rem 0 0;
}
.fz-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.75rem 1rem;
    flex-wrap: wrap;
    padding-top: 0.25rem;
}
.fz-hint {
    flex: 1 1 14rem;
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.5;
}
.fz-submit {
    min-height: 2.75rem;
    height: auto;
    max-width: 100%;
    white-space: normal;
    text-align: center;
}

/* ---------- Responsif (mengikuti lebar kontainer) ---------- */
@container fz (max-width: 40rem) {
    .fz-section {
        padding: 1rem;
    }
    .fz-option {
        padding: 0.875rem;
    }
    .fz-confirm-row {
        flex-direction: column;
        align-items: stretch;
    }
    .fz-footer {
        flex-direction: column;
        align-items: stretch;
    }
    .fz-hint {
        flex: none;
        text-align: center;
    }
    .fz-submit {
        width: 100%;
    }
}
@container fz (max-width: 26rem) {
    .fz-review-result {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (prefers-reduced-motion: reduce) {
    .fz-form *,
    .fz-form *::before {
        transition: none !important;
    }
}
</style>
