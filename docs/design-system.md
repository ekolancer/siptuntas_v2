# Komponen antarmuka SIP-TUNTAS

| Metadata | Nilai |
|---|---|
| Diperbarui | 2026-11-23 |
| Status | Referensi turunan implementasi komponen yang tersedia |
| Pemilik | TBD |
| Terkait | [Token warna](./color-tokens.md), [Panduan custom layout](./panduan-custom-layout.md), [Dashboard](./dashboard-design.md) |

Komponen domain berada di `resources/js/components/sip-tuntas/`. Primitive UI
berada di `resources/js/components/ui/`; komponen domain menggunakan primitive
yang sudah tersedia dan mempertahankan token serta kelas visual aplikasi.

## ActionButton

Gunakan untuk tombol aksi dan tautan yang tampil sebagai tombol. Komponen ini
menggunakan `Button` bersama, termasuk state disabled, focus, dan hover.

| Prop      | Nilai                            | Default   |
| --------- | -------------------------------- | --------- |
| `variant` | `primary`, `secondary`, `danger` | `primary` |
| `asChild` | boolean                          | `false`   |

Atribut seperti `type`, `disabled`, `aria-label`, serta event `click` diteruskan
ke kontrol. Tetapkan `type="button"` untuk aksi di dalam form yang tidak boleh
melakukan submit. Gunakan `type="submit"` untuk menyimpan form.

```vue
<ActionButton type="submit" :disabled="form.processing">Simpan</ActionButton>
<ActionButton
    variant="secondary"
    type="button"
    @click="close"
>Batal</ActionButton>
<ActionButton
    variant="danger"
    type="button"
    @click="archive"
>Arsipkan</ActionButton>
<ActionButton variant="secondary" as-child>
    <Link href="/laporan">Buka laporan</Link>
</ActionButton>
```

Mode `as-child` membutuhkan satu anak berupa tautan atau komponen kontrol.
Ini menghasilkan satu elemen interaktif, sehingga tautan tidak berada di dalam
tombol. Unduhan memakai elemen `a`; navigasi Inertia memakai `Link`.

## ContentSection

Panel berjudul untuk mengelompokkan isi halaman. Prop `title` wajib berupa
string; slot default berisi konten. Struktur semantiknya `section` dengan `h2`.
Gunakan pada bagian halaman di bawah judul utama, bukan di dalam section lain
yang membutuhkan heading lebih rendah.

```vue
<ContentSection title="Posisi nilai keuangan">
    <dl><!-- Data keuangan --></dl>
</ContentSection>
```

## StatItem

Satu nilai ringkasan dengan label. Prop `label` berupa string dan `value` berupa
string atau number. Nilai yang memerlukan format mata uang diformat sebelum
diteruskan. Komponen tidak mengambil data atau menghitung nilai bisnis.

```vue
<div class="sip-tuntas-stats">
    <StatItem label="Temuan" :value="summary.findings" />
    <StatItem label="Job menunggu" :value="metrics.queue_pending" />
</div>
```

## Cakupan yang dirujuk

Catatan migrasi berikut berasal dari dokumentasi terdahulu. Keberadaan/prop aktual setiap komponen harus dicocokkan ke berkas Vue; daftar ini bukan jaminan seluruh halaman masih memakai tiap primitive.

- Dashboard memiliki komponen khusus dan shared components; cek `resources/js/pages/Dashboard.vue` sebelum mengubah.
- Halaman administrasi bersama menggunakan ActionButton untuk tombol serta
  tautan ekspor CSV.
- Monitoring menggunakan ActionButton dan StatItem.

Page dan Pagination tetap menjadi komponen bersama. Badge dan kontrol pada
halaman lain masih memakai pola HTML/CSS yang ada. Kelas CSS tombol lama tetap diperlukan oleh halaman yang belum
dimigrasikan. Permission, endpoint, data, dan aksi form tidak berubah.

## FormField

Menyatukan label, penanda wajib, petunjuk, dan pesan error untuk satu kontrol.
Prop `id` dan `label` wajib. `required`, `hint`, dan `error` opsional. Slot
memberikan `controlAttrs`; pasang dengan `v-bind` pada satu kontrol supaya `id`,
`aria-invalid`, dan `aria-describedby` terhubung ke label dan pesan yang tepat.

```vue
<FormField
    id="employee-name"
    label="Nama pegawai"
    required
    :error="form.errors.name"
    hint="Gunakan nama lengkap."
    v-slot="{ controlAttrs }"
>
    <input v-bind="controlAttrs" v-model="form.name" required />
</FormField>
```

Prop `required` menampilkan penanda pada label; validasi native tetap ditetapkan
pada kontrol. Input, select, textarea, checkbox, dan file mempertahankan binding
masing-masing. Gunakan `class="wide"` untuk field selebar grid. Error umum atau
error array tetap ditampilkan melalui ringkasan form.

## ModalDialog

Dialog native bersama dengan judul wajib (`title`) dan deskripsi opsional
(`description`). ID judul/deskripsi dibuat unik dan dipasang melalui
`aria-labelledby` serta `aria-describedby`. Slot default berisi form atau detail.

```vue
<script setup lang="ts">
import { ref } from 'vue';
import ModalDialog from '@/components/sip-tuntas/ModalDialog.vue';
const editor = ref<InstanceType<typeof ModalDialog>>();
</script>

<template>
    <ActionButton type="button" @click="editor?.showModal()"
        >Tambah</ActionButton
    >
    <ModalDialog ref="editor" title="Tambah pegawai">
        <form @submit.prevent="save">
            <ActionButton type="submit">Simpan</ActionButton>
            <ActionButton type="button" @click="editor?.close()"
                >Batal</ActionButton
            >
        </form>
    </ModalDialog>
</template>
```

Metode `showModal()` dan `close(returnValue?)` diekspos melalui ref. Escape,
modalitas, dan pemulihan fokus mengikuti perilaku dialog browser. Pembukaan ulang
ketika dialog sudah terbuka diabaikan. Pengaturan data, error, dan submit tetap
menjadi tanggung jawab halaman pemakai.

## DataTable

Kerangka tabel bersama untuk Admin, Dashboard, dan Monitoring. Prop wajib:
`caption`, `columnCount`, `empty`, dan `emptyText`. Caption tersedia untuk pembaca
layar. Pembungkus tabel dapat difokuskan untuk menggulir tabel yang lebar.

```vue
<DataTable
    caption="Daftar pegawai"
    :column-count="2"
    :empty="records.length === 0"
    empty-text="Belum ada pegawai."
>
    <template #header>
        <th scope="col">Nama</th>
        <th scope="col">Unit</th>
    </template>
    <tr v-for="row in records" :key="row.id">
        <td>{{ row.name }}</td>
        <td>{{ row.unit_name }}</td>
    </tr>
</DataTable>
```

Slot `header` berisi sel `th`, slot default berisi baris `tr`. Saat `empty`,
komponen menampilkan satu pesan dengan colspan yang sesuai. Pemformatan data,
action permission, sorting, pagination, dan pengambilan data tetap berada di
halaman pemakai.

## Cakupan migrasi tahap kedua

- Semua field tunggal di Admin/Index memakai FormField, termasuk pencarian,
  filter, editor dinamis, alasan, penugasan akses, dan reset password.
- Dialog tambah/ubah, tindakan, dan detail memakai ModalDialog.
- Tabel Admin, Dashboard, dan Monitoring memakai DataTable.
- Checkbox permission tetap berupa fieldset dengan legend dan label per opsi;
  error grup dihubungkan melalui aria-describedby.

Endpoint, permission, tipe nilai, upload, dan submit Inertia tetap sama.

## StatusBadge, Notice, dan CheckGroup

`StatusBadge` menerjemahkan status bisnis atau operasional ke variant Badge
bersama. Gunakan `status` sebagai nilai mesin dan `label` jika teks pengguna
berbeda. Status positif, tertunda, dan gagal memiliki variant yang konsisten.

`Notice` membungkus pesan netral, sukses, atau bahaya dengan role `status` atau
`alert`. Gunakan untuk pesan yang berdiri sendiri; error field tetap memakai
`FormField` agar terhubung ke kontrolnya.

`CheckGroup` menyediakan `fieldset`, `legend`, dan hubungan error grup untuk
checkbox yang memiliki satu keputusan. Setiap checkbox tetap memiliki label
sendiri dan binding nilai di halaman pemakai.

Komponen domain tidak mengambil data atau mengubah permission. Endpoint,
validasi server, dan bentuk payload tetap dimiliki oleh halaman pemakai.

## Cakupan migrasi tahap ketiga

- Status pada Dashboard, Monitoring, Reports, dan Findings memakai StatusBadge.
- ActionButton dipakai pada form Evidence, Review, Finalization, dan
  FindingFields.
- Notice dan CheckGroup tersedia sebagai primitive domain untuk migrasi
  berikutnya.
