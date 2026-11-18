<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import FileUpload from './FileUpload.vue';

type Issue = { sheet: string; row: number; column: string; message: string };
type Preview = { digest: string; cutoff_date: string; importable: boolean; issues: Issue[]; summary: { reports: number; findings: number; recommendations: number; closed_reports: number; open_reports: number } };
const file = ref<File[]>([]);
const cutoff = ref('');
const preview = ref<Preview>();
const error = ref('');
const busy = ref(false);
const csrf = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

function resetPreview() { preview.value = undefined; error.value = ''; }
async function post(url: string, confirm = false) {
    if (!file.value[0] || busy.value || !cutoff.value) return;
    busy.value = true; error.value = '';
    const body = new FormData(); body.set('file', file.value[0]); body.set('cutoff_date', cutoff.value);
    if (confirm && preview.value) { body.set('digest', preview.value.digest); body.set('confirm', '1'); }
    try {
        const response = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) { error.value = data.errors?.file?.[0] ?? data.errors?.cutoff_date?.[0] ?? data.message ?? 'Impor tidak dapat diproses. Periksa file dan koneksi, lalu coba lagi.'; return; }
        if (confirm) {
            toast.success('Impor selesai', { description: `${data.reports} laporan, ${data.findings} temuan dan saran masuk dengan cutoff ${data.cutoff_date}.` });
            file.value = []; preview.value = undefined; router.reload({ only: ['reports', 'summary'] });
        } else preview.value = data;
    } catch { error.value = 'Koneksi terputus sebelum server memberi hasil. Jalankan pratinjau kembali untuk memastikan status berkas.'; }
    finally { busy.value = false; }
}
</script>

<template>
    <details class="sip-tuntas-section mb-5">
        <summary class="cursor-pointer font-semibold">Impor temuan historis</summary>
        <p class="sip-tuntas-muted mt-2">Unggah workbook dan tentukan tanggal cutoff. Pratinjau tidak menyimpan data; impor dilakukan setelah semua pemeriksaan lolos dan Anda mengonfirmasi.</p>
        <div class="sip-tuntas-form-grid mt-4">
            <div class="sip-tuntas-field">
                <label for="historical-cutoff">Tanggal cutoff <span aria-hidden="true">*</span></label>
                <input id="historical-cutoff" v-model="cutoff" class="sip-tuntas-input" type="date" required :disabled="busy" @change="resetPreview" />
            </div>
            <div class="sip-tuntas-field wide">
                <span id="historical-file-label" class="font-medium">File Excel</span>
                <FileUpload v-model:files="file" accept=".xlsx" :maxMiB="40" :busy="busy" aria-labelledby="historical-file-label" @click="resetPreview" />
            </div>
        </div>
        <p v-if="error" class="sip-tuntas-notice danger mt-4" role="alert">{{ error }}</p>
        <div class="sip-tuntas-actions mt-4">
            <button type="button" class="sip-tuntas-button secondary" :disabled="busy || !file.length || !cutoff" @click="post('/laporan/impor-historis/pratinjau')">{{ busy ? 'Memeriksa…' : 'Periksa file' }}</button>
            <button v-if="preview?.importable" type="button" class="sip-tuntas-button" :disabled="busy" @click="post('/laporan/impor-historis', true)">{{ busy ? 'Mengimpor…' : 'Konfirmasi impor' }}</button>
        </div>
        <section v-if="preview" class="mt-4" aria-live="polite">
            <h3 class="font-semibold">Pratinjau · cutoff {{ preview.cutoff_date }}</h3>
            <dl class="mt-2 grid gap-2 sm:grid-cols-3"><div><dt>Laporan</dt><dd>{{ preview.summary.reports }} ({{ preview.summary.closed_reports }} ditutup, {{ preview.summary.open_reports }} terbuka)</dd></div><div><dt>Temuan</dt><dd>{{ preview.summary.findings }}</dd></div><div><dt>Saran</dt><dd>{{ preview.summary.recommendations }}</dd></div></dl>
            <p v-if="preview.importable" class="sip-tuntas-notice mt-3">Tidak ada masalah. Pastikan tanggal cutoff dan ringkasan sudah benar sebelum mengimpor.</p>
            <div v-else class="sip-tuntas-notice danger mt-3" role="alert"><strong>{{ preview.issues.length }} masalah perlu diperbaiki. Belum ada data yang disimpan.</strong><ul class="mt-2 list-disc pl-5"><li v-for="(issue, index) in preview.issues" :key="index">{{ issue.sheet }} · baris {{ issue.row || '—' }} · {{ issue.column }}: {{ issue.message }}</li></ul></div>
        </section>
    </details>
</template>
