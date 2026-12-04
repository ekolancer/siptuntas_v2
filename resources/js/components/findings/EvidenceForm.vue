<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import MoneyInput from '@/components/shared/MoneyInput.vue';
import FormTextarea from '@/components/shared/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import FileUpload from '@/components/shared/FileUpload.vue';
import EvidenceLinkFields from '@/components/findings/EvidenceLinkFields.vue';
import type { Finding } from '@/types/findings';
import ActionButton from '@/components/shared/ActionButton.vue';
const props = defineProps<{ finding: Finding }>();
const form = useForm({
    lock_version: props.finding.lock_version,
    content_version: props.finding.content_version,
    items: props.finding.recommendations.map((r) => ({
        recommendation_id: r.id,
        claimed_amount: r.kind === 'financial' ? '' : (null as string | null),
        followup_description: '',
    })),
    links: [] as {
        url: string;
        description: string;
        recommendation_ids: number[];
    }[],
    files: [] as File[],
    file_recommendation_ids: [] as number[][],
});
function selectFiles(next: File[]) {
    form.file_recommendation_ids = next.map(() => [
        props.finding.recommendations[0].id,
    ]);
    form.files = next;
}
function submit() {
    form.post('/temuan/' + props.finding.public_id + '/bukti', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>
<template>
    <form class="ev-form" @submit.prevent="submit">
        <!-- Peringatan dampak: dibaca sebelum mengisi apa pun -->
        <aside class="ev-callout" role="note">
            <strong>Perhatian</strong>
            <p>
                Pengiriman baru membatalkan review dan persetujuan saran ini
                saja. Hasil saran lain tetap berlaku.
            </p>
        </aside>

        <!-- Langkah 1: tindak lanjut tiap saran -->
        <section class="ev-section" aria-labelledby="ev-items-title">
            <header class="ev-section-head">
                <span class="ev-step" aria-hidden="true">1</span>
                <div class="ev-section-copy">
                    <h2 id="ev-items-title">Tindak lanjut per saran</h2>
                    <p>
                        Jelaskan apa yang sudah dikerjakan untuk setiap saran.
                    </p>
                </div>
                <span
                    class="ev-chip"
                    :class="{
                        'is-complete':
                            form.items.filter(
                                (i, n) =>
                                    i.followup_description.trim() &&
                                    (finding.recommendations[n].kind !==
                                        'financial' ||
                                        String(i.claimed_amount ?? '').trim()),
                            ).length === form.items.length,
                    }"
                >
                    {{
                        form.items.filter(
                            (i, n) =>
                                i.followup_description.trim() &&
                                (finding.recommendations[n].kind !==
                                    'financial' ||
                                    String(i.claimed_amount ?? '').trim()),
                        ).length
                    }}
                    dari {{ form.items.length }} terisi
                </span>
            </header>

            <article
                v-for="(item, index) in form.items"
                :key="item.recommendation_id"
                class="ev-item"
            >
                <header class="ev-item-head">
                    <span class="ev-item-num" aria-hidden="true">{{
                        index + 1
                    }}</span>
                    <h3>Saran {{ index + 1 }}</h3>
                    <span class="ev-tag">{{
                        finding.recommendations[index].kind === 'financial'
                            ? 'Keuangan'
                            : 'Nonkeuangan'
                    }}</span>
                </header>
                <p class="ev-item-content">
                    {{ finding.recommendations[index].content }}
                </p>
                <div class="ev-grid">
                    <div
                        v-if="
                            finding.recommendations[index].kind === 'financial'
                        "
                        class="ev-field"
                    >
                        <label :for="'claimed' + index"
                            >Nilai pengajuan (rupiah)</label
                        >
                        <div class="ev-money">
                            <span aria-hidden="true">Rp</span>
                            <MoneyInput
                                :id="'claimed' + index"
                                v-model="item.claimed_amount"
                                required
                                inputmode="decimal"
                                placeholder="100.000.000,00"
                            />
                        </div>
                        <small
                            >Pemisah ribuan otomatis. Gunakan koma untuk
                            desimal, contoh 100.000.000,00.</small
                        >
                    </div>
                    <div class="ev-field ev-field--wide">
                        <label :for="'followup' + index"
                            >Deskripsi tindak lanjut
                            <span class="ev-required"
                                >(wajib diisi)</span
                            ></label
                        >
                        <FormTextarea
                            :id="'followup' + index"
                            v-model="item.followup_description"
                            class="ev-description"
                            rows="5"
                            maxlength="20000"
                            required
                            :aria-invalid="
                                Boolean(
                                    form.errors[
                                        `items.${index}.followup_description`
                                    ],
                                )
                            "
                            :aria-describedby="`followup-help-${index}${form.errors[`items.${index}.followup_description`] ? ` followup-error-${index}` : ''}`"
                            placeholder="Contoh: Rekonsiliasi telah dilakukan dan berita acara dilampirkan sebagai bukti."
                        />
                        <small :id="`followup-help-${index}`"
                            >Jelaskan tindakan yang sudah dilakukan untuk
                            memenuhi saran ini dan hasilnya. Lampiran tidak
                            menggantikan deskripsi ini.</small
                        >
                        <p
                            v-if="
                                form.errors[
                                    `items.${index}.followup_description`
                                ]
                            "
                            :id="`followup-error-${index}`"
                            class="ev-field-error"
                            role="alert"
                        >
                            {{
                                form.errors[
                                    `items.${index}.followup_description`
                                ]
                            }}
                        </p>
                    </div>
                </div>
            </article>
        </section>

        <!-- Langkah 2: berkas bukti -->
        <section class="ev-section" aria-labelledby="ev-files-title">
            <header class="ev-section-head">
                <span class="ev-step" aria-hidden="true">2</span>
                <div class="ev-section-copy">
                    <h2 id="ev-files-title">Lampiran berkas</h2>
                    <p>
                        Berkas yang diunggah otomatis menjadi bukti untuk saran
                        ini saja.
                    </p>
                </div>
                <span
                    class="ev-chip"
                    :class="{ 'is-complete': form.files.length > 0 }"
                    >{{ form.files.length }} berkas</span
                >
            </header>

            <div class="ev-field">
                <label for="evidence-files"
                    >Pilih berkas (boleh lebih dari satu)</label
                >
                <FileUpload
                    id="evidence-files"
                    aria-describedby="evidence-files-help"
                    accept=".pdf,.png,.jpg,.jpeg,.docx,.xlsx,.csv,.txt"
                    :files="form.files"
                    :max-files="10"
                    :max-mi-b="10"
                    :busy="form.processing"
                    :progress="form.progress?.percentage"
                    :status="
                        form.recentlySuccessful && !form.files.length
                            ? 'Revisi bukti berhasil dikirim.'
                            : undefined
                    "
                    @update:files="selectFiles"
                />
                <p id="evidence-files-help" class="ev-help">
                    Maksimal 10 berkas, masing-masing 10 MiB. Format PDF, PNG,
                    JPG, DOCX, XLSX, CSV, atau TXT.
                </p>
            </div>
        </section>

        <!-- Langkah 3: tautan bukti -->
        <section class="ev-section" aria-labelledby="ev-links-title">
            <header class="ev-section-head">
                <span class="ev-step" aria-hidden="true">3</span>
                <div class="ev-section-copy">
                    <h2 id="ev-links-title">Tautan bukti</h2>
                    <p>Gunakan bila bukti berupa tautan, bukan berkas.</p>
                </div>
                <span
                    class="ev-chip"
                    :class="{ 'is-complete': form.links.length > 0 }"
                    >{{ form.links.length }} tautan</span
                >
            </header>

            <EvidenceLinkFields
                v-for="(_, index) in form.links"
                :key="index"
                v-model="form.links[index]"
                :index="index"
                :recommendations="finding.recommendations"
                @remove="form.links.splice(index, 1)"
            />
            <p v-if="!form.links.length" class="ev-empty">
                Belum ada tautan yang ditambahkan.
            </p>

            <ActionButton
                type="button"
                class="sip-tuntas-button secondary ev-add"
                @click="
                    form.links.push({
                        url: '',
                        description: '',
                        recommendation_ids: [],
                    })
                "
            >
                Tambah tautan
            </ActionButton>
        </section>

        <!-- Kesalahan & kirim -->
        <ValidationSummary :errors="form.errors" />

        <footer class="ev-bar">
            <p class="ev-summary" aria-label="Ringkasan pengiriman">
                <span
                    ><b>{{ form.items.length }}</b> saran</span
                >
                <span
                    ><b>{{ form.files.length }}</b> berkas</span
                >
                <span
                    ><b>{{ form.links.length }}</b> tautan</span
                >
            </p>
            <ActionButton type="submit" :disabled="form.processing">
                {{ form.processing ? 'Mengunggah…' : 'Kirim revisi bukti' }}
            </ActionButton>
        </footer>
    </form>
</template>

<style scoped>
.ev-form {
    container: ev / inline-size;
    display: grid;
    gap: 1rem;
    min-width: 0;
    color: var(--foreground);
}

/* ---------- Peringatan ---------- */
.ev-callout {
    padding: 0.875rem 1rem 0.875rem 1.125rem;
    border: 1px solid var(--warning-border);
    border-left: 4px solid var(--warning);
    border-radius: 0.75rem;
    background: var(--warning-surface);
    font-size: 0.875rem;
    line-height: 1.6;
}
.ev-callout strong {
    color: var(--warning-foreground);
}
.ev-callout p {
    margin: 0.125rem 0 0;
}

/* ---------- Bagian bernomor ---------- */
.ev-section {
    display: grid;
    gap: 1rem;
    min-width: 0;
    padding: 1.25rem 1.375rem;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--card);
    box-shadow: var(--shadow-xs);
}
.ev-section-head {
    display: flex;
    align-items: center;
    gap: 0.875rem;
}
.ev-step {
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
.ev-section-copy {
    flex: 1;
    min-width: 0;
}
.ev-section-copy h2 {
    margin: 0;
    font-size: 1.0625rem;
    font-weight: 700;
    letter-spacing: -0.015em;
    line-height: 1.35;
}
.ev-section-copy p {
    margin: 0.125rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.5;
}
.ev-chip {
    flex: none;
    padding: 0.2rem 0.7rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--muted);
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.ev-chip.is-complete {
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
}
.ev-chip.is-warn {
    border-color: var(--warning-border);
    background: var(--warning-surface);
    color: var(--warning-foreground);
}

/* ---------- Saran ---------- */
.ev-item {
    display: grid;
    gap: 0.75rem;
    padding: 1rem 1.125rem;
    border: 1px solid var(--border-subtle);
    border-radius: 0.875rem;
    background: var(--surface-subtle);
    transition: border-color 0.2s ease;
}
.ev-item:focus-within {
    border-color: var(--border-accent);
}
.ev-item-head {
    display: flex;
    align-items: center;
    gap: 0.625rem;
}
.ev-item-head h3 {
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 700;
}
.ev-item-num {
    display: grid;
    place-items: center;
    width: 1.75rem;
    height: 1.75rem;
    border-radius: 0.5rem;
    background: var(--accent);
    color: var(--accent-foreground);
    font-size: 0.75rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.ev-tag {
    padding: 0.125rem 0.65rem;
    border: 1px solid var(--border-accent);
    border-radius: 999px;
    background: var(--accent);
    color: var(--accent-foreground);
    font-size: 0.75rem;
    font-weight: 600;
}
.ev-item-content {
    margin: 0;
    padding-left: 0.875rem;
    border-left: 3px solid var(--border);
    font-size: 0.9375rem;
    line-height: 1.65;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.ev-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
    gap: 0.875rem;
}
.ev-field {
    display: grid;
    align-content: start;
    gap: 0.4rem;
    min-width: 0;
}
.ev-field--wide {
    grid-column: 1 / -1;
}
.ev-grid > .ev-field:only-child {
    grid-column: 1 / -1;
}
.ev-field label {
    font-size: 0.8125rem;
    font-weight: 700;
}
.ev-field small,
.ev-help {
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.5;
}
.ev-required {
    color: var(--foreground);
    font-weight: 600;
}
.ev-description {
    width: 100%;
    min-height: 8rem;
    padding: 0.75rem;
    border: 1px solid var(--input);
    border-radius: 0.5rem;
    background: var(--background);
    color: var(--foreground);
    font: inherit;
    line-height: 1.6;
    resize: vertical;
}
.ev-description:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.ev-description[aria-invalid='true'] {
    border-color: var(--destructive);
}
.ev-field-error {
    margin: 0;
    color: var(--destructive);
    font-size: 0.8125rem;
}
.ev-money {
    position: relative;
}
.ev-money > span {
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
.ev-money :deep(input) {
    padding-left: 2.5rem;
    font-variant-numeric: tabular-nums;
}

/* ---------- Tautan ---------- */
.ev-empty {
    margin: 0;
    padding: 1rem;
    border: 1.5px dashed var(--border);
    border-radius: 0.875rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    text-align: center;
}
.ev-add {
    justify-self: start;
}

/* ---------- Kesalahan & bar kirim ---------- */
.ev-errors {
    padding: 0.875rem 1rem 0.875rem 1.125rem;
    border: 1px solid var(--destructive-border);
    border-left: 4px solid var(--destructive);
    border-radius: 0.75rem;
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
    font-size: 0.875rem;
    line-height: 1.6;
}
.ev-errors p {
    margin: 0.25rem 0 0;
}
.ev-bar {
    position: sticky;
    bottom: 0.75rem;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem 1rem;
    flex-wrap: wrap;
    padding: 0.75rem 1rem 0.75rem 1.25rem;
    border: 1px solid var(--border-accent);
    border-radius: 1rem;
    background: color-mix(in srgb, var(--card) 92%, transparent);
    box-shadow: var(--shadow-lg);
    backdrop-filter: blur(10px);
}
.ev-summary {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem 1rem;
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
}
.ev-summary b {
    color: var(--foreground);
    font-variant-numeric: tabular-nums;
}

/* ---------- Responsif (mengikuti lebar kontainer) ---------- */
@container ev (max-width: 40rem) {
    .ev-section {
        padding: 1rem;
    }
    .ev-section-head {
        flex-wrap: wrap;
    }
    .ev-section-copy {
        flex-basis: calc(100% - 3.5rem);
    }
    .ev-chip {
        margin-left: 2.875rem;
    }
    .ev-grid {
        grid-template-columns: minmax(0, 1fr);
    }
    .ev-item {
        padding: 0.875rem;
    }
    .ev-bar {
        bottom: 0.5rem;
        padding: 0.75rem;
    }
    .ev-bar > :last-child {
        flex: 1 1 100%;
    }
}
@media (prefers-reduced-motion: reduce) {
    .ev-form *,
    .ev-form *::before {
        transition: none !important;
    }
}
</style>
