<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref, toRaw } from 'vue';
import type {
    Unit,
    RecommendationInput,
} from '@/components/findings/FindingFields.vue';
import type { Finding, Recommendation } from '@/types/findings';
import FindingSelect from '@/components/findings/FindingSelect.vue';
import MoneyInput from '@/components/shared/MoneyInput.vue';

const props = defineProps<{
    mode: string;
    report: { public_id: string; lock_version: number; title: string };
    finding: Finding | null;
    recommendation: Recommendation | null;
    units: Unit[];
}>();
const isRecommendation = props.mode.startsWith('recommendation-');
const correcting = props.mode.endsWith('-correct');
const title = `${correcting ? 'Koreksi' : 'Tambah'} ${isRecommendation ? 'saran' : 'temuan'}`;
const back = props.finding
    ? `/temuan/${props.finding.public_id}`
    : `/laporan/${props.report.public_id}`;
const saveLabel = `${correcting ? 'Simpan koreksi' : 'Simpan'} ${isRecommendation ? 'saran' : 'temuan'}`;
const auditedUnits = computed(() =>
    props.units.filter((unit) => unit.organization_level === 'eselon2'),
);
const handlingUnits = computed(() =>
    props.units.filter((unit) => unit.classification === 'inspectorate'),
);
const auditedOptions = computed(() =>
    auditedUnits.value.map((unit) => ({ value: unit.id, label: unit.name })),
);
const handlingOptions = computed(() =>
    handlingUnits.value.map((unit) => ({ value: unit.id, label: unit.name })),
);
const kindOptions = [
    {
        value: 'financial',
        label: 'Keuangan',
        description: 'Saran dengan nilai Rupiah.',
    },
    {
        value: 'nonfinancial',
        label: 'Nonkeuangan',
        description: 'Saran tanpa nilai Rupiah.',
    },
];
const form = useForm({
    lock_version: props.finding?.lock_version ?? props.report.lock_version,
    content_version: props.finding?.content_version ?? 1,
    recommendation_version: props.recommendation?.content_version ?? null,
    reason: '',
    title: props.finding?.title ?? '',
    description: props.finding?.description ?? '',
    audited_unit_id: props.finding?.audited_unit_id ?? '',
    handling_unit_id: props.finding?.handling_unit_id ?? '',
    affected_recommendation_ids: [] as number[],
    recommendations: (props.finding?.recommendations.map((r) => ({
        id: r.id,
        content: r.content,
        kind: r.kind,
        amount: r.effective_baseline_amount,
    })) ?? [
        { content: '', kind: 'financial', amount: '' },
    ]) as RecommendationInput[],
    content: props.recommendation?.content ?? '',
    kind: props.recommendation?.kind ?? 'financial',
    amount: props.recommendation?.effective_baseline_amount ?? '',
});
const errors = computed(() => form.errors as Record<string, string>);
const errorSummary = ref<HTMLElement | null>(null);
const keys = new WeakMap<RecommendationInput, number>();
let nextKey = 0;
function recommendationKey(item: RecommendationInput) {
    const raw = toRaw(item);
    if (!keys.has(raw)) keys.set(raw, ++nextKey);
    return keys.get(raw)!;
}
function fieldState(name: string) {
    return {
        'aria-invalid': errors.value[name] ? true : undefined,
        'aria-describedby': errors.value[name] ? 'entry-errors' : undefined,
    };
}
async function addRecommendation() {
    if (form.recommendations.length >= 200) return;
    form.recommendations.push({ content: '', kind: 'financial', amount: '' });
    const key = recommendationKey(
        form.recommendations[form.recommendations.length - 1],
    );
    await nextTick();
    document.getElementById(`saran-${key}-content`)?.focus();
}
async function removeRecommendation(index: number) {
    if (form.recommendations.length <= 1) return;
    form.recommendations.splice(index, 1);
    await nextTick();
    const item =
        form.recommendations[Math.min(index, form.recommendations.length - 1)];
    document
        .getElementById(`saran-${recommendationKey(item)}-content`)
        ?.focus();
}
function submit() {
    const url = isRecommendation
        ? `${back}/saran${correcting ? `/${props.recommendation!.id}/correct` : ''}`
        : correcting
          ? `${back}/correct`
          : `${back}/temuan`;
    form.post(url, {
        onError: async () => {
            await nextTick();
            errorSummary.value?.focus();
        },
    });
}
</script>

<template>
    <Head :title="title" />
    <main class="finding-editor">
        <nav class="context-trail" aria-label="Jejak laporan">
            <Link :href="`/laporan/${report.public_id}`">Laporan</Link>
            <template v-if="finding"
                ><span aria-hidden="true">/</span
                ><Link :href="`/temuan/${finding.public_id}`"
                    >Temuan</Link
                ></template
            >
            <span aria-hidden="true">/</span
            ><span aria-current="page">{{ title }}</span>
        </nav>
        <header class="editor-header">
            <div>
                <h1>{{ title }}</h1>
                <p>
                    {{
                        correcting
                            ? 'Perbarui substansi dengan jejak koreksi yang jelas.'
                            : 'Catat substansi pemeriksaan untuk ditindaklanjuti.'
                    }}
                </p>
            </div>
            <dl class="report-context">
                <dt>Laporan pemeriksaan</dt>
                <dd>{{ report.title }}</dd>
                <template v-if="finding"
                    ><dt>Temuan terkait</dt>
                    <dd>{{ finding.title }}</dd></template
                >
            </dl>
        </header>
        <form :aria-busy="form.processing" @submit.prevent="submit">
            <div
                v-if="Object.keys(errors).length"
                id="entry-errors"
                ref="errorSummary"
                tabindex="-1"
            >
                <ValidationSummary :errors="errors" />
            </div>
            <p class="required-note">
                Kolom bertanda <span aria-hidden="true">*</span> wajib diisi.
            </p>
            <fieldset class="editor-body" :disabled="form.processing">
                <legend class="sr-only">{{ title }}</legend>
                <section
                    v-if="!isRecommendation"
                    class="editor-section"
                    aria-labelledby="identity-heading"
                >
                    <header class="section-intro">
                        <span class="section-index" aria-hidden="true">01</span>
                        <h2 id="identity-heading">Identitas temuan</h2>
                        <p>
                            Hubungkan temuan dengan unit yang diperiksa dan
                            penanggung jawabnya.
                        </p>
                    </header>
                    <div class="section-fields">
                        <div class="field">
                            <label for="finding-title"
                                >Judul temuan
                                <span aria-hidden="true">*</span></label
                            ><input
                                id="finding-title"
                                v-model="form.title"
                                v-bind="fieldState('title')"
                                required
                                maxlength="512"
                            />
                        </div>
                        <div class="field-pair">
                            <div class="field">
                                <label for="finding-audited"
                                    >Unit yang diperiksa
                                    <span aria-hidden="true">*</span></label
                                ><FindingSelect
                                    id="finding-audited"
                                    v-model="form.audited_unit_id"
                                    v-bind="fieldState('audited_unit_id')"
                                    label="Unit yang diperiksa"
                                    placeholder="Pilih unit eselon II"
                                    :options="auditedOptions"
                                    :disabled="form.processing"
                                    required
                                />
                                <p
                                    v-if="!auditedUnits.length"
                                    class="field-note"
                                >
                                    Unit eselon II belum tersedia.
                                </p>
                            </div>
                            <div class="field">
                                <label for="finding-handling"
                                    >Inspektorat penanggung jawab
                                    <span aria-hidden="true">*</span></label
                                ><FindingSelect
                                    id="finding-handling"
                                    v-model="form.handling_unit_id"
                                    v-bind="fieldState('handling_unit_id')"
                                    label="Inspektorat penanggung jawab"
                                    placeholder="Pilih inspektorat"
                                    :options="handlingOptions"
                                    :disabled="correcting || form.processing"
                                    required
                                    :aria-describedby="
                                        [
                                            correcting ? 'handling-note' : null,
                                            errors.handling_unit_id
                                                ? 'entry-errors'
                                                : null,
                                        ]
                                            .filter(Boolean)
                                            .join(' ') || undefined
                                    "
                                />
                                <p
                                    v-if="correcting"
                                    id="handling-note"
                                    class="field-note"
                                >
                                    Penanggung jawab tidak berubah melalui
                                    koreksi.
                                </p>
                                <p
                                    v-else-if="!handlingUnits.length"
                                    class="field-note"
                                >
                                    Inspektorat belum tersedia.
                                </p>
                            </div>
                        </div>
                        <div class="field">
                            <label for="finding-description"
                                >Uraian temuan
                                <span class="optional">Opsional</span></label
                            ><textarea
                                id="finding-description"
                                v-model="form.description"
                                v-bind="fieldState('description')"
                                rows="6"
                                maxlength="20000"
                            />
                        </div>
                    </div>
                </section>

                <section
                    v-if="isRecommendation || !correcting"
                    class="editor-section"
                    aria-labelledby="recommendations-heading"
                >
                    <header class="section-intro">
                        <span class="section-index" aria-hidden="true">{{
                            isRecommendation ? '01' : '02'
                        }}</span>
                        <h2 id="recommendations-heading">
                            {{
                                isRecommendation
                                    ? 'Substansi saran'
                                    : 'Saran tindak lanjut'
                            }}
                        </h2>
                        <p>
                            {{
                                correcting
                                    ? 'Hanya bukti dan penilaian saran ini yang perlu diulang. Hasil saran lain tetap dipertahankan.'
                                    : 'Setiap saran diproses terpisah. Pilih jenis keuangan jika memiliki nilai Rupiah.'
                            }}
                        </p>
                    </header>
                    <div class="section-fields">
                        <template v-if="isRecommendation">
                            <div class="field">
                                <label for="content"
                                    >Isi saran
                                    <span aria-hidden="true">*</span></label
                                ><textarea
                                    id="content"
                                    v-model="form.content"
                                    v-bind="fieldState('content')"
                                    rows="6"
                                    required
                                    maxlength="20000"
                                />
                            </div>
                            <div class="field-pair">
                                <div class="field">
                                    <label for="kind"
                                        >Jenis saran
                                        <span aria-hidden="true">*</span></label
                                    ><FindingSelect
                                        id="kind"
                                        v-model="form.kind"
                                        v-bind="fieldState('kind')"
                                        label="Jenis saran"
                                        :options="kindOptions"
                                        :disabled="form.processing"
                                        required
                                        @update:model-value="form.amount = ''"
                                    />
                                </div>
                                <div
                                    v-if="form.kind === 'financial'"
                                    class="field"
                                >
                                    <label for="amount"
                                        >Nilai saran (Rupiah)
                                        <span aria-hidden="true">*</span></label
                                    ><MoneyInput
                                        id="amount"
                                        v-model="form.amount"
                                        v-bind="fieldState('amount')"
                                        required
                                    />
                                    <p class="field-note">
                                        Pemisah ribuan otomatis. Gunakan koma
                                        untuk desimal, misalnya 100.000.000,00.
                                    </p>
                                </div>
                            </div>
                        </template>
                        <template v-else>
                            <fieldset
                                v-for="(item, index) in form.recommendations"
                                :key="recommendationKey(item)"
                                class="recommendation-entry"
                            >
                                <legend>Saran {{ index + 1 }}</legend>
                                <div class="entry-toolbar">
                                    <p>
                                        Saran {{ index + 1 }} dari
                                        {{ form.recommendations.length }}
                                    </p>
                                    <button
                                        type="button"
                                        class="text-button"
                                        :disabled="
                                            form.recommendations.length <= 1
                                        "
                                        :aria-label="`Hapus saran ${index + 1}`"
                                        @click="removeRecommendation(index)"
                                    >
                                        Hapus saran
                                    </button>
                                </div>
                                <div class="field">
                                    <label
                                        :for="`saran-${recommendationKey(item)}-content`"
                                        >Isi saran
                                        <span aria-hidden="true">*</span></label
                                    ><textarea
                                        :id="`saran-${recommendationKey(item)}-content`"
                                        v-model="item.content"
                                        v-bind="
                                            fieldState(
                                                `recommendations.${index}.content`,
                                            )
                                        "
                                        rows="4"
                                        required
                                        maxlength="20000"
                                    />
                                </div>
                                <div class="field-pair">
                                    <div class="field">
                                        <label
                                            :for="`saran-${recommendationKey(item)}-kind`"
                                            >Jenis saran
                                            <span aria-hidden="true"
                                                >*</span
                                            ></label
                                        ><FindingSelect
                                            :id="`saran-${recommendationKey(item)}-kind`"
                                            v-model="item.kind"
                                            v-bind="
                                                fieldState(
                                                    `recommendations.${index}.kind`,
                                                )
                                            "
                                            label="Jenis saran"
                                            :options="kindOptions"
                                            :disabled="form.processing"
                                            required
                                            @update:model-value="
                                                (value) =>
                                                    (item.amount =
                                                        value === 'nonfinancial'
                                                            ? null
                                                            : '')
                                            "
                                        />
                                    </div>
                                    <div
                                        v-if="item.kind === 'financial'"
                                        class="field"
                                    >
                                        <label
                                            :for="`saran-${recommendationKey(item)}-amount`"
                                            >Nilai saran (Rupiah)
                                            <span aria-hidden="true"
                                                >*</span
                                            ></label
                                        ><MoneyInput
                                            :id="`saran-${recommendationKey(item)}-amount`"
                                            v-model="item.amount"
                                            v-bind="
                                                fieldState(
                                                    `recommendations.${index}.amount`,
                                                )
                                            "
                                            required
                                        />
                                        <p class="field-note">
                                            Pemisah ribuan otomatis. Gunakan
                                            koma untuk desimal, misalnya
                                            100.000.000,00.
                                        </p>
                                    </div>
                                </div>
                            </fieldset>
                            <div class="add-recommendation">
                                <button
                                    type="button"
                                    class="button secondary"
                                    :disabled="
                                        form.recommendations.length >= 200
                                    "
                                    @click="addRecommendation"
                                >
                                    Tambah saran
                                </button>
                                <p class="field-note" aria-live="polite">
                                    {{ form.recommendations.length }} dari 200
                                    saran. Minimal 1 saran.
                                </p>
                            </div>
                        </template>
                    </div>
                </section>

                <section
                    v-if="correcting && !isRecommendation"
                    class="editor-section"
                    aria-labelledby="affected-heading"
                >
                    <header class="section-intro">
                        <span class="section-index" aria-hidden="true">02</span>
                        <h2 id="affected-heading">Dampak koreksi</h2>
                        <p>
                            Pilih saran yang bukti dan penilaiannya harus
                            diulang. Saran lain tetap dipertahankan.
                        </p>
                    </header>
                    <fieldset
                        class="section-fields affected-list"
                        v-bind="fieldState('affected_recommendation_ids')"
                    >
                        <legend class="sr-only">
                            Saran terdampak koreksi temuan
                        </legend>
                        <label
                            v-for="(rec, index) in finding?.recommendations"
                            :key="rec.id"
                            class="affected-option"
                            ><input
                                v-model="form.affected_recommendation_ids"
                                type="checkbox"
                                :value="rec.id"
                            /><span
                                ><strong>Saran {{ index + 1 }}</strong
                                ><span>{{ rec.content }}</span></span
                            ></label
                        >
                        <p
                            v-if="!finding?.recommendations.length"
                            class="field-note"
                        >
                            Belum ada saran terkait temuan ini.
                        </p>
                    </fieldset>
                </section>

                <section
                    v-if="correcting"
                    class="editor-section"
                    aria-labelledby="reason-heading"
                >
                    <header class="section-intro">
                        <span class="section-index" aria-hidden="true">{{
                            isRecommendation ? '02' : '03'
                        }}</span>
                        <h2 id="reason-heading">
                            {{
                                correcting
                                    ? 'Catatan koreksi'
                                    : 'Catatan penambahan'
                            }}
                        </h2>
                        <p>
                            Jelaskan dasar perubahan untuk riwayat pemeriksaan.
                        </p>
                    </header>
                    <div class="section-fields field">
                        <label for="reason"
                            >{{
                                correcting
                                    ? 'Alasan koreksi'
                                    : 'Alasan penambahan saran'
                            }}
                            <span aria-hidden="true">*</span></label
                        ><textarea
                            id="reason"
                            v-model="form.reason"
                            v-bind="fieldState('reason')"
                            rows="4"
                            required
                            maxlength="2000"
                        />
                        <p class="field-note">Maksimal 2.000 karakter.</p>
                    </div>
                </section>
            </fieldset>
            <footer class="editor-actions">
                <p role="status">
                    {{
                        form.processing
                            ? 'Menyimpan data, mohon tunggu…'
                            : 'Periksa kembali data sebelum menyimpan.'
                    }}
                </p>
                <div>
                    <Link
                        v-if="!form.processing"
                        :href="back"
                        class="button secondary"
                        >Batal</Link
                    ><button
                        type="submit"
                        class="button primary"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Menyimpan…' : saveLabel }}
                    </button>
                </div>
            </footer>
        </form>
    </main>
</template>

<style scoped>
.finding-editor {
    max-width: 80rem;
    margin-inline: auto;
    padding: clamp(1.25rem, 4vw, 3.5rem);
    color: var(--foreground);
}
.context-trail {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.65rem;
    font-size: 0.8125rem;
    color: var(--muted-foreground);
}
.context-trail a {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    text-decoration: underline;
    text-underline-offset: 4px;
}
.context-trail [aria-current] {
    color: var(--foreground);
}
.editor-header {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: 3rem;
    align-items: start;
    padding-block: 2rem 2.75rem;
    border-bottom: 1px solid var(--border);
}
h1 {
    max-width: 16ch;
    font-size: clamp(2.5rem, 5vw, 4rem);
    line-height: 1.05;
    font-weight: 750;
    letter-spacing: -0.04em;
    text-wrap: balance;
    overflow-wrap: anywhere;
}
.editor-header > div > p {
    margin-top: 1rem;
    max-width: 34rem;
    line-height: 1.65;
    color: var(--muted-foreground);
}
.report-context {
    border-inline-start: 1px solid var(--border);
    padding-inline-start: 1.5rem;
}
.report-context dt {
    font-size: 0.75rem;
    color: var(--muted-foreground);
    margin-bottom: 0.4rem;
}
.report-context dd {
    font-size: 0.9375rem;
    line-height: 1.55;
    font-weight: 550;
    overflow-wrap: anywhere;
}
.report-context dt:not(:first-child) {
    margin-top: 1.25rem;
}
.required-note {
    font-size: 0.8125rem;
    color: var(--muted-foreground);
    margin-top: 1.5rem;
}
.editor-body,
.recommendation-entry,
.affected-list {
    border: 0;
    padding: 0;
    margin: 0;
    min-width: 0;
}
.editor-section {
    display: grid;
    grid-template-columns: minmax(11rem, 0.75fr) minmax(0, 2fr);
    gap: clamp(2rem, 5vw, 5rem);
    padding-block: 2.5rem 3rem;
}
.editor-section + .editor-section {
    border-top: 1px solid var(--border);
}
.section-index {
    display: block;
    color: var(--primary);
    font-size: 0.875rem;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
    margin-bottom: 0.8rem;
}
.section-intro h2 {
    max-width: 16ch;
    font-size: clamp(1.5rem, 2.5vw, 2rem);
    line-height: 1.15;
    font-weight: 700;
    letter-spacing: -0.025em;
    text-wrap: balance;
}
.section-intro p {
    margin-top: 0.75rem;
    font-size: 0.875rem;
    line-height: 1.7;
    color: var(--muted-foreground);
    max-width: 27rem;
}
.section-fields {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    min-width: 0;
}
.field {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    min-width: 0;
}
.field label {
    font-size: 0.875rem;
    font-weight: 600;
    line-height: 1.5;
}
.optional {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 400;
    margin-inline-start: 0.5rem;
}
.field-pair {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.25rem;
}
.field input,
.field textarea {
    width: 100%;
    min-width: 0;
    min-height: 56px;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    padding: 0.9rem 1rem;
    background: var(--card);
    color: var(--foreground);
    font: inherit;
    font-size: 1rem;
    line-height: 1.65;
    caret-color: var(--primary);
}
.field input:hover:not(:disabled),
.field textarea:hover:not(:disabled) {
    border-color: var(--primary);
}
.field textarea {
    resize: vertical;
    min-height: 9rem;
}
#finding-title {
    font-size: clamp(1.125rem, 2vw, 1.375rem);
    font-weight: 600;
}
.field textarea::selection,
.field input::selection {
    background: var(--surface-selected);
    color: var(--foreground);
}
.field [aria-invalid='true'] {
    border-color: var(--destructive);
}
.finding-editor
    :is(input, select, textarea, button, a, [tabindex]):focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 4px;
}
.field :disabled {
    background: var(--muted);
}
.field-note {
    font-size: 0.8125rem;
    line-height: 1.6;
    color: var(--muted-foreground);
}
.recommendation-entry {
    padding-bottom: 2rem;
    border-bottom: 1px solid var(--border);
}
.recommendation-entry legend {
    font-size: 1.375rem;
    line-height: 1.3;
    letter-spacing: -0.02em;
    font-weight: 700;
    padding: 0;
}
.recommendation-entry .field-pair {
    margin-top: 1.25rem;
}
.entry-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin-block: 0.25rem 1rem;
}
.entry-toolbar p {
    font-size: 0.8125rem;
    color: var(--muted-foreground);
}
.text-button {
    min-height: 44px;
    padding: 0.5rem;
    font-size: 0.8125rem;
    text-decoration: underline;
    text-underline-offset: 4px;
}
.add-recommendation {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 1rem;
}
.affected-list {
    gap: 0;
}
.affected-option {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
    padding: 1.25rem 0.75rem;
    border-bottom: 1px solid var(--border);
    cursor: pointer;
    overflow-wrap: anywhere;
}
.affected-option:has(input:checked) {
    background: var(--surface-selected);
}
.affected-option input {
    flex-shrink: 0;
    width: 1.25rem;
    height: 1.25rem;
    margin-top: 0.2rem;
    accent-color: var(--primary);
}
.affected-option > span {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    min-width: 0;
    font-size: 0.9375rem;
    line-height: 1.65;
}
.affected-option strong {
    font-size: 0.8125rem;
}
.editor-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    padding-block: 1.75rem;
    border-top: 1px solid var(--border);
}
.editor-actions > p {
    font-size: 0.8125rem;
    color: var(--muted-foreground);
}
.editor-actions > div {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 48px;
    padding: 0.75rem 1.25rem;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    font-size: 0.875rem;
    font-weight: 600;
    text-align: center;
}
.primary {
    background: var(--primary);
    color: var(--primary-foreground);
    border-color: var(--primary);
}
.primary:hover:not(:disabled) {
    background: var(--primary-hover);
}
.secondary {
    background: var(--card);
    color: var(--foreground);
}
.secondary:hover:not(:disabled) {
    background: var(--muted);
}
button:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}
.error-summary {
    margin-top: 1.5rem;
    padding: 1.25rem;
    border: 1px solid var(--destructive-border);
    border-radius: 0.5rem;
    background: var(--destructive-surface);
    color: var(--foreground);
    overflow-wrap: anywhere;
}
.error-summary h2 {
    font-weight: 650;
}
.error-summary ul {
    list-style: disc;
    padding-inline-start: 1.25rem;
    margin-top: 0.5rem;
    font-size: 0.875rem;
    line-height: 1.7;
}
@media (max-width: 900px) {
    .editor-header {
        grid-template-columns: 1fr;
        gap: 1.75rem;
    }
    .editor-section {
        grid-template-columns: minmax(9rem, 0.65fr) minmax(0, 1.6fr);
        gap: 2rem;
    }
}
@media (max-width: 640px) {
    .finding-editor {
        padding: 1rem;
    }
    .editor-header {
        padding-block: 1.5rem 2rem;
    }
    .editor-section {
        grid-template-columns: 1fr;
        gap: 1.5rem;
        padding-block: 2rem;
    }
    .section-index {
        margin-bottom: 0.5rem;
    }
    .field-pair {
        grid-template-columns: 1fr;
    }
    .editor-actions {
        align-items: stretch;
    }
    .editor-actions > div {
        width: 100%;
    }
    .editor-actions .button {
        flex: 1;
    }
}
</style>
