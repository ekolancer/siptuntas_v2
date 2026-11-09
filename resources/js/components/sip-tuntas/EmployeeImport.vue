<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { FileSpreadsheet, Loader2, Upload } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ActionButton from '@/components/sip-tuntas/ActionButton.vue';
import WorkspaceDialog from '@/components/sip-tuntas/WorkspaceDialog.vue';

type Summary = {
    existing: number;
    invalid: number;
    duplicate: number;
    reviewRows: number[];
};
type Preview = Summary & { new: number; digest: string };

const dialog = ref<InstanceType<typeof WorkspaceDialog>>();
const file = ref<File>();
const preview = ref<Preview>();
const fileInput = ref<HTMLInputElement>();
const busy = ref(false);
const error = ref('');

function selectFile(event: Event) {
    file.value = (event.target as HTMLInputElement).files?.[0];
    preview.value = undefined;
    error.value = '';
}

function reset() {
    file.value = undefined;
    preview.value = undefined;
    error.value = '';
    if (fileInput.value) fileInput.value.value = '';
}

function preventCloseWhileBusy(event: Event) {
    if (busy.value) event.preventDefault();
}

async function submit() {
    if (!file.value || busy.value || preview.value?.new === 0) return;
    const payload = new FormData();
    payload.set('file', file.value);
    const digest = preview.value?.digest;
    if (digest) payload.set('digest', digest);

    busy.value = true;
    error.value = '';
    try {
        const response = await fetch('/administrasi/employees/import', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN':
                    document.querySelector<HTMLMetaElement>(
                        'meta[name="csrf-token"]',
                    )?.content ?? '',
            },
            body: payload,
        });
        if (!response.ok) {
            const messages: Record<number, string> = {
                401: 'Sesi Anda berakhir. Masuk kembali untuk melanjutkan.',
                403: 'Impor memerlukan izin Impor pegawai dan penugasan dengan cakupan global.',
                404: 'Rute impor belum tersedia. Minta administrator memperbarui aplikasi.',
                413: 'File melebihi batas ukuran unggahan server.',
                419: 'Sesi Anda berakhir. Muat ulang halaman sebelum mencoba lagi.',
                429: 'Terlalu banyak percobaan. Coba lagi dalam satu menit.',
            };
            const data =
                response.status === 409 || response.status === 422
                    ? await response.json().catch(() => null)
                    : null;
            error.value =
                data?.errors?.file?.[0] ??
                data?.message ??
                messages[response.status] ??
                'Server gagal memproses impor. Hubungi administrator jika masalah berulang.';
            return;
        }
        const data = await response.json();
        if (digest) {
            const summary: Summary & { created: number } = data;
            const skipped =
                summary.existing + summary.invalid + summary.duplicate;
            const description = [
                summary.created > 0
                    ? 'Tetapkan unit kerja dan aktifkan pegawai baru dari daftar Pegawai.'
                    : '',
                skipped > 0 ? `${skipped} baris dilewati.` : '',
            ]
                .filter(Boolean)
                .join(' ');
            dialog.value?.close();
            if (summary.created > 0) {
                toast.success(`${summary.created} pegawai ditambahkan`, {
                    description,
                });
                router.reload({ only: ['records'] });
            } else {
                toast.info('Tidak ada pegawai baru', { description });
            }
        } else {
            preview.value = data;
        }
    } catch {
        error.value = 'Respons impor tidak dapat dibaca. Coba lagi.';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <ActionButton variant="secondary" @click="dialog?.showModal()">
        <Upload :size="16" aria-hidden="true" /> Impor XLSX
    </ActionButton>
    <WorkspaceDialog
        ref="dialog"
        title="Impor pegawai"
        description="Periksa isi file sebelum menambahkan pegawai baru."
        :show-close="!busy"
        compact
        @cancel="preventCloseWhileBusy"
        @close="reset"
    >
        <template #icon
            ><FileSpreadsheet :size="20" aria-hidden="true"
        /></template>

        <form class="space-y-5" :aria-busy="busy" @submit.prevent="submit">
            <div
                class="space-y-2 text-sm leading-relaxed text-muted-foreground"
            >
                <p v-if="!preview">
                    Pilih file XLSX untuk memeriksa NIP, nama, jabatan, dan
                    pangkat atau golongan sebelum impor.
                </p>
                <p v-else>
                    Hanya pegawai dengan NIP yang belum terdaftar yang akan
                    ditambahkan.
                </p>
                <p>
                    <strong class="text-foreground">Setelah impor,</strong>
                    tetapkan unit kerja dan aktifkan pegawai baru dari daftar
                    Pegawai.
                </p>
            </div>

            <div class="space-y-2">
                <p class="sip-tuntas-label">File XLSX</p>
                <input
                    ref="fileInput"
                    type="file"
                    accept=".xlsx"
                    hidden
                    :disabled="busy"
                    @change="selectFile"
                />
                <div
                    class="flex min-w-0 flex-wrap items-center gap-3 rounded-lg border border-input bg-card p-2"
                >
                    <button
                        type="button"
                        class="sip-tuntas-button secondary"
                        :disabled="busy"
                        aria-describedby="employee-import-file-help"
                        @click="fileInput?.click()"
                    >
                        {{ file ? 'Ganti file' : 'Pilih file' }}
                    </button>
                    <span
                        class="min-w-0 flex-1 px-1 text-sm wrap-anywhere"
                        aria-live="polite"
                    >
                        {{ file?.name ?? 'Belum ada file dipilih' }}
                    </span>
                </div>
                <p id="employee-import-file-help" class="sip-tuntas-muted">
                    Maksimal 5 MB. Simpan NIP sebagai teks di Excel agar
                    digitnya tetap utuh.
                </p>
            </div>

            <p v-if="error" role="alert" class="text-sm text-destructive">
                {{ error }}
            </p>
            <section
                v-if="preview"
                class="space-y-3 rounded-lg border border-border bg-muted p-4"
                aria-live="polite"
            >
                <h3 class="font-semibold">Pratinjau impor</h3>
                <dl
                    class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-2 text-sm"
                >
                    <dt>Pegawai baru</dt>
                    <dd class="font-semibold tabular-nums">
                        {{ preview.new }}
                    </dd>
                    <dt>NIP sudah terdaftar</dt>
                    <dd class="tabular-nums">{{ preview.existing }}</dd>
                    <dt>Baris tidak valid</dt>
                    <dd class="tabular-nums">{{ preview.invalid }}</dd>
                    <dt>Baris dengan NIP duplikat di file</dt>
                    <dd class="tabular-nums">{{ preview.duplicate }}</dd>
                </dl>
                <p v-if="preview.new === 0" class="sip-tuntas-muted">
                    Tidak ada pegawai baru. Pilih file lain atau tutup dialog.
                </p>
                <details
                    v-if="preview.reviewRows.length"
                    class="text-sm text-muted-foreground"
                >
                    <summary class="cursor-pointer font-medium text-link">
                        Lihat nomor baris yang perlu diperiksa
                    </summary>
                    <p class="mt-2 leading-relaxed">
                        {{ preview.reviewRows.join(', ') }}
                    </p>
                </details>
            </section>

            <div
                class="flex flex-wrap justify-end gap-2 border-t border-border pt-4"
            >
                <button
                    type="button"
                    class="sip-tuntas-button secondary"
                    :disabled="busy"
                    @click="dialog?.close()"
                >
                    Batal
                </button>
                <button
                    class="sip-tuntas-button"
                    :disabled="busy || !file || preview?.new === 0"
                >
                    <Loader2
                        v-if="busy"
                        :size="16"
                        class="motion-safe:animate-spin"
                        aria-hidden="true"
                    />
                    <span>{{
                        busy
                            ? preview
                                ? 'Mengimpor…'
                                : 'Memeriksa file…'
                            : preview
                              ? 'Impor pegawai baru'
                              : 'Lihat pratinjau'
                    }}</span>
                </button>
                <p class="sr-only" role="status">
                    {{
                        busy
                            ? preview
                                ? 'Impor sedang berlangsung.'
                                : 'File sedang diperiksa.'
                            : ''
                    }}
                </p>
            </div>
        </form>
    </WorkspaceDialog>
</template>
