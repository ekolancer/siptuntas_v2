<script setup lang="ts">
import { formatCalendarDate } from '@/lib/dateTime';
import { router } from '@inertiajs/vue3';
import {
    CalendarDays,
    CircleAlert,
    CircleCheck,
    Copy,
    FileSpreadsheet,
    LoaderCircle,
    ShieldCheck,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import FileUpload from '@/components/shared/FileUpload.vue';
import WorkspaceDateInput from '@/components/shared/WorkspaceDateInput.vue';
import WorkspaceDialog from '@/components/shared/WorkspaceDialog.vue';

type Issue = { sheet: string; row: number; column: string; message: string };
type Preview = {
    digest: string;
    cutoff_date: string;
    importable: boolean;
    issues: Issue[];
    summary: {
        reports: number;
        findings: number;
        recommendations: number;
        closed_reports: number;
        open_reports: number;
    };
};
const dialog = ref<InstanceType<typeof WorkspaceDialog>>();
defineExpose({ showModal: () => dialog.value?.showModal() });

const file = ref<File[]>([]);
const cutoff = ref<string | number | null>('');
const cutoffDate = computed(() => {
    const value = String(cutoff.value ?? '');
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return '';
    const date = new Date(value + 'T00:00:00Z');
    return !Number.isNaN(date.getTime()) &&
        date.toISOString().slice(0, 10) === value
        ? value
        : '';
});
const preview = ref<Preview>();
const error = ref('');
const pending = ref<'preview' | 'import'>();
const busy = computed(() => pending.value !== undefined);
const sheetFilter = ref('');
const csrf = () =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? '';

function resetPreview() {
    preview.value = undefined;
    error.value = '';
    sheetFilter.value = '';
}
watch([cutoff, file], resetPreview);

async function post(url: string, confirm = false) {
    if (!file.value[0] || busy.value || !cutoffDate.value) return;
    if (confirm && !preview.value?.importable) return;
    pending.value = confirm ? 'import' : 'preview';
    error.value = '';
    const body = new FormData();
    body.set('file', file.value[0]);
    body.set('cutoff_date', cutoffDate.value);
    if (confirm && preview.value) {
        body.set('digest', preview.value.digest);
        body.set('confirm', '1');
    }
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            body,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            error.value =
                data.errors?.file?.[0] ??
                data.errors?.cutoff_date?.[0] ??
                data.message ??
                'Impor tidak dapat diproses. Periksa file dan koneksi, lalu coba lagi.';
            return;
        }
        if (confirm) {
            toast.success('Impor selesai', {
                description: `${data.reports} laporan, ${data.findings} temuan dan saran masuk dengan tanggal acuan data ${formatCalendarDate(data.cutoff_date)}.`,
            });
            file.value = [];
            preview.value = undefined;
            dialog.value?.close();
            router.reload({ only: ['reports', 'summary'] });
        } else {
            sheetFilter.value = '';
            preview.value = data;
        }
    } catch {
        error.value =
            'Koneksi terputus sebelum server memberi hasil. Jalankan pratinjau kembali untuk memastikan status berkas.';
    } finally {
        pending.value = undefined;
    }
}

/* ---------- Tampilan saja (tidak mengubah alur data di atas) ---------- */
const steps = ['Tanggal acuan', 'File', 'Periksa', 'Impor'];
const stepDone = computed(() => [
    !!cutoffDate.value,
    file.value.length > 0,
    !!preview.value?.importable,
    false,
]);
const stepCurrent = computed(() => stepDone.value.findIndex((done) => !done));
const stepHasError = computed(
    () => !!preview.value && !preview.value.importable,
);
function stepState(index: number) {
    if (index === 2 && stepHasError.value) return 'error';
    if (stepDone.value[index]) return 'done';
    return index === stepCurrent.value ? 'current' : 'todo';
}

const statusPill = computed(() => {
    if (busy.value) return { tone: 'busy', text: 'Memproses…' };
    if (preview.value?.importable) return { tone: 'ok', text: 'Siap diimpor' };
    if (preview.value)
        return { tone: 'bad', text: `${preview.value.issues.length} masalah` };
    return { tone: 'idle', text: 'Belum dimulai' };
});

function formatDate(value: string) {
    return formatCalendarDate(value, { month: 'long' });
}
const closedPercent = computed(() => {
    const summary = preview.value?.summary;
    return summary && summary.reports
        ? Math.round((summary.closed_reports / summary.reports) * 100)
        : 0;
});

const issueSheets = computed(() => {
    const counts = new Map<string, number>();
    preview.value?.issues.forEach((issue) =>
        counts.set(issue.sheet, (counts.get(issue.sheet) ?? 0) + 1),
    );
    return [...counts];
});
const visibleIssues = computed(() =>
    (preview.value?.issues ?? []).filter(
        (issue) => !sheetFilter.value || issue.sheet === sheetFilter.value,
    ),
);
const issueLine = (issue: Issue) =>
    `${issue.sheet} · baris ${issue.row || '—'} · ${issue.column}: ${issue.message}`;
async function copyIssues() {
    try {
        await navigator.clipboard.writeText(
            (preview.value?.issues ?? []).map(issueLine).join('\n'),
        );
        toast.success('Daftar masalah disalin');
    } catch {
        toast.error('Daftar masalah tidak dapat disalin');
    }
}
</script>

<template>
    <WorkspaceDialog ref="dialog" title="Impor Data Temuan" class="hi-dialog">
        <template #icon
            ><FileSpreadsheet :size="18" aria-hidden="true"
        /></template>
        <div class="hi-body" :aria-busy="busy">
            <span v-if="busy" class="hi-progress" aria-hidden="true" />
            <div class="hi-intro-row">
                <p class="hi-intro">
                    Unggah workbook, pilih tanggal acuan data, lalu tinjau data
                    sebelum impor.
                </p>
            </div>

            <ol class="hi-steps" aria-label="Tahapan impor">
                <li
                    v-for="(label, index) in steps"
                    :key="label"
                    class="hi-step"
                    :class="`is-${stepState(index)}`"
                    :aria-current="
                        stepState(index) === 'current' ? 'step' : undefined
                    "
                >
                    <span class="hi-step-dot">
                        <CircleCheck v-if="stepState(index) === 'done'" />
                        <CircleAlert v-else-if="stepState(index) === 'error'" />
                        <template v-else>{{ index + 1 }}</template>
                    </span>
                    <span class="hi-step-label">{{ label }}</span>
                </li>
            </ol>

            <div class="hi-grid">
                <div class="hi-field">
                    <label for="historical-cutoff"
                        >Tanggal Acuan Data
                        <span aria-hidden="true" class="hi-req">*</span></label
                    >
                    <WorkspaceDateInput
                        id="historical-cutoff"
                        v-model="cutoff"
                        class="hi-cutoff-input"
                        aria-describedby="historical-cutoff-help"
                        required
                        :disabled="busy"
                    />
                    <small id="historical-cutoff-help" class="hi-help"
                        >Tanggal acuan status dan nilai tindak lanjut pada data
                        impor. Bukan tanggal penutupan laporan.</small
                    >
                </div>
                <div class="hi-field">
                    <span id="historical-file-label" class="hi-label"
                        >File Excel</span
                    >
                    <div class="hi-upload">
                        <FileUpload
                            v-model:files="file"
                            accept=".xlsx"
                            :maxMiB="40"
                            :busy="busy"
                            aria-labelledby="historical-file-label"
                        />
                    </div>
                    <small class="hi-help"
                        >Format .xlsx, ukuran maksimal 40 MiB.</small
                    >
                </div>
            </div>

            <p v-if="error" class="hi-notice hi-notice--bad" role="alert">
                <CircleAlert aria-hidden="true" /><span>{{ error }}</span>
            </p>

            <div class="hi-actions">
                <div class="hi-buttons">
                    <button
                        type="button"
                        class="hi-btn hi-btn-preview"
                        :disabled="busy || !file.length || !cutoffDate"
                        @click="post('/laporan/impor-historis/pratinjau')"
                    >
                        <LoaderCircle
                            v-if="pending === 'preview'"
                            class="hi-spin"
                            aria-hidden="true"
                        />
                        <ShieldCheck v-else aria-hidden="true" />
                        {{
                            pending === 'preview'
                                ? 'Memeriksa…'
                                : 'Periksa file'
                        }}
                    </button>
                </div>
            </div>

            <section v-if="preview" class="hi-preview" aria-live="polite">
                <header class="hi-preview-head">
                    <h3>Pratinjau</h3>
                    <span class="hi-chip"
                        ><CalendarDays aria-hidden="true" /> Tanggal Acuan Data:
                        {{ formatDate(preview.cutoff_date) }}</span
                    >
                </header>

                <dl class="hi-stats">
                    <div class="hi-stat">
                        <dt>Laporan</dt>
                        <dd>{{ preview.summary.reports }}</dd>
                        <dd class="hi-stat-detail">
                            {{ preview.summary.closed_reports }} ditutup,
                            {{ preview.summary.open_reports }} terbuka
                            <span class="hi-split" aria-hidden="true"
                                ><i :style="{ width: closedPercent + '%' }"
                            /></span>
                        </dd>
                    </div>
                    <div class="hi-stat">
                        <dt>Temuan</dt>
                        <dd>{{ preview.summary.findings }}</dd>
                    </div>
                    <div class="hi-stat">
                        <dt>Saran</dt>
                        <dd>{{ preview.summary.recommendations }}</dd>
                    </div>
                </dl>

                <p v-if="preview.importable" class="hi-notice hi-notice--ok">
                    <CircleCheck aria-hidden="true" /><span
                        >Tidak ada masalah. Pastikan tanggal acuan data dan
                        ringkasan sudah benar sebelum mengimpor.</span
                    >
                </p>
                <div
                    v-else
                    class="hi-notice hi-notice--bad hi-notice--list"
                    role="alert"
                >
                    <div class="hi-notice-head">
                        <CircleAlert aria-hidden="true" />
                        <strong
                            >{{ preview.issues.length }} masalah perlu
                            diperbaiki. Belum ada data yang disimpan.</strong
                        >
                        <button
                            type="button"
                            class="hi-copy"
                            @click="copyIssues"
                        >
                            <Copy aria-hidden="true" /> Salin
                        </button>
                    </div>
                    <div
                        v-if="issueSheets.length > 1"
                        class="hi-filters"
                        role="group"
                        aria-label="Saring menurut sheet"
                    >
                        <button
                            type="button"
                            :class="{ 'is-active': !sheetFilter }"
                            :aria-pressed="!sheetFilter"
                            @click="sheetFilter = ''"
                        >
                            Semua <b>{{ preview.issues.length }}</b>
                        </button>
                        <button
                            v-for="[sheet, count] in issueSheets"
                            :key="sheet"
                            type="button"
                            :class="{ 'is-active': sheetFilter === sheet }"
                            :aria-pressed="sheetFilter === sheet"
                            @click="sheetFilter = sheet"
                        >
                            {{ sheet }} <b>{{ count }}</b>
                        </button>
                    </div>
                    <ul class="hi-issues">
                        <li
                            v-for="(issue, index) in visibleIssues"
                            :key="index"
                        >
                            <span class="hi-issue-loc"
                                >{{ issue.sheet }} · baris
                                {{ issue.row || '—' }} ·
                                {{ issue.column }}</span
                            >
                            <span class="hi-issue-msg">{{
                                issue.message
                            }}</span>
                        </li>
                    </ul>
                </div>
                <div v-if="preview.importable" class="hi-confirm">
                    <button
                        type="button"
                        class="hi-btn hi-btn-import"
                        :disabled="busy"
                        @click="post('/laporan/impor-historis', true)"
                    >
                        <LoaderCircle
                            v-if="pending === 'import'"
                            class="hi-spin"
                            aria-hidden="true"
                        />
                        {{
                            pending === 'import'
                                ? 'Mengimpor…'
                                : 'Konfirmasi impor'
                        }}
                    </button>
                </div>
            </section>
        </div>
    </WorkspaceDialog>
</template>

<style scoped>
.hi-dialog :deep(.workspace-dialog-close),
.hi-dialog :deep(.workspace-dialog-close:hover) {
    background: var(--card);
    color: var(--muted-foreground);
}
.hi-intro-row {
    display: flex;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 0.625rem 1rem;
}
.hi-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    flex-shrink: 0;
    padding: 0.2rem 0.7rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--muted);
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 650;
}
.hi-pill::before {
    content: '';
    width: 0.4rem;
    height: 0.4rem;
    border-radius: 50%;
    background: currentColor;
}
.hi-pill--ok {
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
}
.hi-pill--bad {
    border-color: var(--destructive-border);
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
}
.hi-pill--busy {
    border-color: var(--info-border);
    background: var(--info-surface);
    color: var(--info-foreground);
}
.hi-pill--busy::before {
    animation: hi-blink 1s ease-in-out infinite;
}

/* ---------- Body ---------- */
.hi-body {
    position: relative;
    display: grid;
    gap: 1.25rem;
    min-width: 0;
}
.hi-progress {
    position: absolute;
    inset: -0.5rem 0 auto;
    height: 3px;
    overflow: hidden;
    border-radius: 999px;
    background: var(--muted);
}
.hi-progress::after {
    content: '';
    position: absolute;
    inset: 0;
    width: 40%;
    border-radius: inherit;
    background: linear-gradient(90deg, var(--primary), var(--brand-accent));
    animation: hi-slide 1.1s ease-in-out infinite;
}
.hi-intro {
    flex: 1 1 24rem;
    max-width: 62ch;
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    line-height: 1.55;
}

/* ---------- Stepper ---------- */
.hi-steps {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    margin: 0;
    padding: 0;
    list-style: none;
}
.hi-step {
    position: relative;
    display: grid;
    justify-items: center;
    gap: 0.4rem;
    text-align: center;
}
.hi-step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 0.95rem;
    left: calc(50% + 1.25rem);
    right: calc(-50% + 1.25rem);
    height: 2px;
    border-radius: 2px;
    background: var(--border);
    transition: background-color 0.3s ease;
}
.hi-step.is-done:not(:last-child)::after {
    background: var(--primary);
}
.hi-step-dot {
    z-index: 1;
    display: grid;
    place-items: center;
    width: 1.9rem;
    height: 1.9rem;
    border: 2px solid var(--border);
    border-radius: 50%;
    background: var(--card);
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    font-weight: 700;
    transition:
        background-color 0.2s ease,
        border-color 0.2s ease,
        color 0.2s ease;
}
.hi-step-dot svg {
    width: 1.05rem;
    height: 1.05rem;
}
.hi-step-label {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 600;
}
.hi-step.is-current .hi-step-dot {
    border-color: var(--primary);
    background: var(--accent);
    color: var(--link);
    box-shadow: 0 0 0 4px var(--focus-halo);
}
.hi-step.is-current .hi-step-label {
    color: var(--foreground);
}
.hi-step.is-done .hi-step-dot {
    border-color: var(--primary);
    background: var(--primary);
    color: var(--primary-foreground);
}
.hi-step.is-done .hi-step-label {
    color: var(--foreground);
}
.hi-step.is-error .hi-step-dot {
    border-color: var(--destructive);
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
}
.hi-step.is-error .hi-step-label {
    color: var(--destructive-foreground);
}

/* ---------- Form ---------- */
.hi-grid {
    display: grid;
    grid-template-columns: minmax(12rem, 1fr) minmax(0, 1.5fr);
    gap: 1rem;
}
.hi-field {
    display: grid;
    align-content: start;
    gap: 0.5rem;
    min-width: 0;
}
.hi-field label,
.hi-label {
    font-size: 0.8125rem;
    font-weight: 700;
}
.hi-req {
    color: var(--destructive-foreground);
}
.hi-help {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.hi-field :deep(.hi-cutoff-input) {
    min-height: var(--layout-control-height);
    font-variant-numeric: tabular-nums;
}
.hi-upload {
    min-width: 0;
}
.hi-upload :deep(.sip-tuntas-button.secondary:not(:disabled):hover) {
    background: var(--card);
    color: var(--foreground);
}
.hi-upload
    :deep(
        .sip-tuntas-button.secondary:not(:disabled):not(:focus-visible):hover
    ) {
    border-color: var(--input);
}
.hi-upload :deep(button[aria-label]:hover) {
    background: transparent;
    color: var(--muted-foreground);
}

/* ---------- Aksi ---------- */
.hi-confirm {
    display: flex;
    justify-content: flex-end;
}
.hi-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem 1rem;
    flex-wrap: wrap;
}
.hi-buttons {
    display: flex;
    gap: 0.625rem;
    flex-wrap: wrap;
    margin-left: auto;
}
.hi-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 2.75rem;
    padding: 0 1.25rem;
    border: 1.5px solid transparent;
    border-radius: 0.875rem;
    font: inherit;
    font-size: 0.875rem;
    font-weight: 700;
    cursor: pointer;
}
.hi-btn svg {
    width: 1.05rem;
    height: 1.05rem;
}
.hi-btn:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
.hi-btn:disabled {
    cursor: not-allowed;
    opacity: 0.5;
}
.hi-btn-preview {
    border-color: var(--border-accent);
    background: var(--accent);
    color: var(--accent-foreground);
}
.hi-btn-import {
    background: var(--primary);
    color: var(--primary-foreground);
}
.hi-spin {
    animation: hi-spin 0.8s linear infinite;
}

/* ---------- Notice ---------- */
.hi-notice {
    display: flex;
    align-items: flex-start;
    gap: 0.625rem;
    padding: 0.875rem 1rem;
    border: 1px solid var(--border);
    border-radius: 0.875rem;
    font-size: 0.875rem;
    line-height: 1.55;
}
.hi-notice > svg {
    width: 1.15rem;
    height: 1.15rem;
    flex-shrink: 0;
    margin-top: 0.15rem;
}
.hi-notice--ok {
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
}
.hi-notice--bad {
    border-color: var(--destructive-border);
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
}
.hi-notice--list {
    flex-direction: column;
    gap: 0.75rem;
}
.hi-notice-head {
    display: flex;
    align-items: flex-start;
    gap: 0.625rem;
    width: 100%;
}
.hi-notice-head > svg {
    width: 1.15rem;
    height: 1.15rem;
    flex-shrink: 0;
    margin-top: 0.15rem;
}
.hi-notice-head strong {
    flex: 1;
    font-weight: 700;
}
.hi-copy {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex-shrink: 0;
    padding: 0.3rem 0.65rem;
    border: 1px solid var(--destructive-border);
    border-radius: 0.5rem;
    background: var(--card);
    color: var(--destructive-foreground);
    font: inherit;
    font-size: 0.75rem;
    font-weight: 650;
    cursor: pointer;
}
.hi-copy svg {
    width: 0.9rem;
    height: 0.9rem;
}
.hi-copy:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}

.hi-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    width: 100%;
}
.hi-filters button {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.25rem 0.7rem;
    border: 1px solid var(--destructive-border);
    border-radius: 999px;
    background: var(--card);
    color: var(--foreground);
    font: inherit;
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.15s ease;
}
.hi-filters button b {
    color: var(--destructive-foreground);
    font-variant-numeric: tabular-nums;
}
.hi-filters button.is-active {
    border-color: var(--destructive);
    background: var(--destructive);
    color: var(--on-destructive);
}
.hi-filters button.is-active b {
    color: inherit;
}
.hi-filters button:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}

.hi-issues {
    display: grid;
    gap: 0.4rem;
    width: 100%;
    max-height: 16rem;
    margin: 0;
    padding: 0;
    overflow: auto;
    list-style: none;
}
.hi-issues li {
    display: grid;
    gap: 0.15rem;
    padding: 0.6rem 0.8rem;
    border: 1px solid var(--destructive-border);
    border-radius: 0.625rem;
    background: var(--card);
    color: var(--foreground);
}
.hi-issue-loc {
    color: var(--destructive-foreground);
    font-size: 0.75rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.hi-issue-msg {
    font-size: 0.8125rem;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

/* ---------- Pratinjau ---------- */
.hi-preview {
    display: grid;
    gap: 1rem;
    padding-top: 1.25rem;
    border-top: 1px solid var(--border);
    animation: hi-rise 0.4s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.hi-preview-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
}
.hi-preview-head h3 {
    font-size: 1rem;
    font-weight: 700;
}
.hi-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.25rem 0.7rem;
    border-radius: 999px;
    background: var(--secondary);
    color: var(--secondary-foreground);
    font-size: 0.75rem;
    font-weight: 650;
}
.hi-chip svg {
    width: 0.9rem;
    height: 0.9rem;
}

.hi-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.75rem;
    margin: 0;
}
.hi-stat {
    padding: 1rem 1.125rem;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--surface-subtle);
}
.hi-stat dt {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 650;
}
.hi-stat dd {
    margin: 0.25rem 0 0;
    font-size: 1.5rem;
    font-weight: 700;
    line-height: 1.1;
    letter-spacing: -0.04em;
    font-variant-numeric: tabular-nums;
}
.hi-stat .hi-stat-detail {
    margin-top: 0.4rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 400;
    line-height: 1.5;
    letter-spacing: normal;
}
.hi-split {
    display: block;
    height: 6px;
    margin-top: 0.6rem;
    overflow: hidden;
    border-radius: 999px;
    background: color-mix(in srgb, var(--primary) 22%, var(--muted));
}
.hi-split i {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--success);
}

/* ---------- Animasi & responsive ---------- */
@keyframes hi-rise {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes hi-spin {
    to {
        transform: rotate(360deg);
    }
}
@keyframes hi-slide {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(250%);
    }
}
@keyframes hi-blink {
    50% {
        opacity: 0.25;
    }
}

@media (max-width: 40rem) {
    .hi-grid {
        grid-template-columns: minmax(0, 1fr);
    }
    .hi-stats {
        grid-template-columns: minmax(0, 1fr);
    }
    .hi-buttons {
        width: 100%;
        margin-left: 0;
    }
    .hi-buttons .hi-btn {
        flex: 1;
    }
}
@media (prefers-reduced-motion: reduce) {
    .hi-body,
    .hi-body *,
    .hi-preview {
        animation: none !important;
        transition: none !important;
    }
}
</style>
