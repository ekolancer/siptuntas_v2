# Panduan custom layout seluruh halaman

| Metadata            | Keterangan                                                                                                                              |
| ------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Jenis dokumen       | Panduan teknis frontend                                                                                                                 |
| Status              | Peta source saat ini; rincian lama dipertahankan hanya bila cocok dengan kode                                                           |
| Pemilik             | TBD                                                                                                                                     |
| Terakhir diperbarui | 2026-11-23                                                                                                                              |
| Cakupan             | Halaman Vue, route, dan komponen yang dirujuk di bawah; source dapat bertambah                                                          |
| Dokumen terkait     | [Indeks dokumentasi](./README.md), [Design system](./design-system.md), [Token warna](./color-tokens.md), [README proyek](../README.md) |

## 1. Tujuan dan batas perubahan

Panduan ini membantu menentukan file yang disentuh ketika mengganti **seluruh susunan konten halaman tanpa mengganti sidebar/header aplikasi**. UI berarti antarmuka pengguna. Inertia menghubungkan route/controller Laravel dengan halaman Vue dan data halaman (props).

Tidak ada folder override tema otomatis dalam proyek ini. Template Vue dan CSS aplikasi adalah titik kustomisasi. File baru tidak menggantikan file lama hanya karena namanya sama: file harus diimpor dan dipakai oleh halaman.

**Arti kolom tindakan:**

- **Ubah:** file utama yang memang perlu diedit untuk menyusun ulang halaman.
- **Opsional:** ubah hanya bila bagian tersebut ikut didesain ulang; tidak semuanya wajib disentuh.
- **Pertahankan:** sumber perilaku/data yang tidak perlu diubah untuk perubahan visual.
- **Buat (usulan):** belum ada saat panduan disusun, bukan instruksi membuat semuanya.

```mermaid
flowchart TD
    R[Route Laravel] --> C[Controller mengirim props]
    C --> P[Halaman Vue]
    A[AppLayout: sidebar dan header tetap] --> P
    P --> W[Pembungkus konten]
    W --> S[Judul, aksi, bagian informasi dan formulir]
    S --> U[Komponen dasar dan CSS]
```

### Fondasi bersama yang sudah ada

| File                                                                     | Tanggung jawab                                                        | Aturan custom                                                                        |
| ------------------------------------------------------------------------ | --------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| [app.ts](../resources/js/app.ts)                                         | Memilih layout berdasarkan nama halaman                               | Pertahankan untuk custom konten; edit hanya bila pemilihan layout memang berubah     |
| [AppLayout.vue](../resources/js/layouts/AppLayout.vue)                   | Layout utama pegawai                                                  | Pertahankan                                                                          |
| [AppSidebarLayout.vue](../resources/js/layouts/app/AppSidebarLayout.vue) | Shell: susunan sidebar, header dan area konten                        | Pertahankan                                                                          |
| [AppSidebar.vue](../resources/js/components/AppSidebar.vue)              | Navigasi sidebar                                                      | Di luar cakupan                                                                      |
| [AppSidebarHeader.vue](../resources/js/components/AppSidebarHeader.vue)  | Header aplikasi                                                       | Di luar cakupan                                                                      |
| [Page.vue](../resources/js/components/shared/Page.vue)                   | Judul, aksi, loading, error dan slot konten untuk halaman operasional | Ubah hanya jika semua pemakainya harus ikut berubah                                  |
| [Layout.vue pengaturan](../resources/js/layouts/settings/Layout.vue)     | Navigasi dan area konten pengaturan akun                              | Opsional untuk custom kelompok pengaturan; bukan sidebar utama                       |
| [LoginLayout.vue](../resources/js/layouts/auth/LoginLayout.vue)          | Pembungkus aktif seluruh halaman autentikasi                          | Ubah untuk tampilan bersama login, lupa/reset password, OTP, dan konfirmasi password |
| [app.css](../resources/css/app.css)                                      | Tokens warna, tema dan styling global                                 | Hindari perubahan global untuk kebutuhan satu halaman                                |

**Pemisahan penting:** header aplikasi tetap, tetapi judul halaman dan toolbar/tombol aksi di dalam konten boleh diubah.

## 2. Pola implementasi yang dipakai kembali

1. Cari route, kemudian nama halaman pada `Inertia::render(...)` atau `Route::inertia(...)`.
2. Ubah template halaman untuk mengatur urutan informasi, kolom, tab, daftar dan aksi. Pertahankan props, submit dan aturan izin.
3. Gunakan pembungkus yang ada bila cukup. Buat pembungkus khusus hanya ketika beberapa halaman memerlukan struktur bersama yang berbeda.
4. Letakkan styling lokal pada `<style scoped>` atau CSS yang dibatasi root class, bukan selector global `button`, `table`, atau `input`.
5. Ubah komponen fitur hanya jika susunan internalnya ikut berubah. Pakai variant/class komponen dasar sebelum mengedit implementasi globalnya.
6. Verifikasi halaman dengan data kosong, data panjang, error, loading, izin berbeda, keyboard dan mobile. Tema global saat ini terang (`color-scheme: light`); jangan mendokumentasikan tema gelap sebagai fitur aktif tanpa source evidence.

### Pembungkus khusus laporan dan temuan

Redesign halaman laporan menggunakan `ReportPage.vue` dan `report-workspace.css`.
Keduanya sudah diimplementasikan dan digunakan oleh `Reports/Index.vue`,
`Reports/Show.vue`, dan `Findings/Show.vue`. `Page.vue` tetap dipakai halaman lain.

- `ReportPage.vue` mengelola judul browser, navigasi kembali, header konten,
  aksi, status request Inertia, serta ringkasan error. Pada daftar laporan, baris konteks
  beserta separatornya disembunyikan; judul dan subjudul tetap tampil.
- `report-workspace.css` membatasi gaya pada kelompok laporan/temuan. Token
  navy dan warna teks memiliki versi terang/gelap, tanpa mengubah shell aplikasi.
- Detail laporan menggunakan satu kolom penuh. Surat Pernyataan Tuntas berada
  paling atas, diikuti identitas, rekap keuangan, daftar temuan, dan riwayat.
- Detail temuan menggunakan satu kolom penuh, diikuti identitas dan ruang tindak
  lanjut. Bagan ringkas riwayat menampilkan nama akun pelaku, waktu, status, dan
  penanda batch aktif tanpa filter atau kontrol rincian. Implementasi komponen
  FindingTimeline sudah dihapus karena tidak memiliki pemakai aktif.
- Temuan dan rekomendasi menggunakan daftar terstruktur; register laporan tetap
  menggunakan tabel dengan area gulir dan pagination.

Pemanggilan ekspor, surat pernyataan, unggahan/unduhan bukti, dan pengembalian ke
Verifikator mengikuti route berbahasa Indonesia dalam `routes/web.php`.

### Alternatif pembungkus berdasarkan kebutuhan, bukan kewajiban

| File baru (belum ada)                                       | Kapan dibutuhkan                                                      | Cara mengaktifkan                                               |
| ----------------------------------------------------------- | --------------------------------------------------------------------- | --------------------------------------------------------------- |
| `resources/js/components/shared/WorkspacePage.vue`          | Beberapa halaman pegawai membutuhkan pembungkus konten baru yang sama | Impor dan pakai menggantikan `Page` pada halaman terpilih       |
| `resources/css/workspace.css`                               | Styling konten baru berlaku lintas halaman pegawai                    | Impor dari pembungkus; batasi selector dengan `.workspace-page` |
| `resources/js/components/shared/ReportPage.vue` (sudah ada) | Pembungkus khusus laporan/temuan                                      | Sudah diimpor oleh ketiga halaman laporan/temuan                |
| `resources/css/report-workspace.css` (sudah ada)            | Styling khusus kelompok laporan/temuan                                | Sudah diimpor dari pembungkus laporan                           |

Nama usulan bebas disesuaikan. Satu pembungkus bersama biasanya cukup. Jangan membuat satu layout baru untuk setiap halaman secara otomatis.

Jika pembungkus memiliki beberapa root node, atribut seperti `class` tidak otomatis jatuh pada elemen konten. Atur penerusan `$attrs` secara eksplisit pada root visual, atau terapkan class langsung di dalam pembungkus. Pertahankan pengelolaan judul browser, status loading dan pesan error saat mengganti pembungkus.

## 3. Root dan konten publik

Source saat ini mendaftarkan `/` sebagai redirect ke `/login` (`routes/web.php`); tidak ada route aktif `/konten-publik/...`, halaman `Welcome.vue` atau halaman `Public/*` pada `resources/js/pages/`. Bagian portal publik pada catatan redesign lama tidak berlaku sebagai panduan implementasi. Untuk menambahkan portal, terlebih dahulu tetapkan requirement dan implementasikan route/controller/page; jangan mengarahkan perubahan ke berkas yang tidak ada.

## 6. Dashboard pegawai

Route: `/dasbor`; `/dashboard` mengalihkan ke route tersebut.

| Tindakan    | File                                                                                                                                                                                                           | Bagian yang dicustom                                                                                          |
| ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| Ubah        | [Dashboard.vue](../resources/js/pages/Dashboard.vue)                                                                                                                                                           | Filter tahun audit, sumber dan unit; grafik persentase/nilai saran serta tabel rekap tahunan                  |
| Ubah        | [DashboardChart.vue](../resources/js/components/dashboard/DashboardChart.vue)                                                                                                                                  | Grafik Chart.js, tooltip jumlah/rupiah, sorotan segmen, animasi reduced-motion, tema dan pembersihan instance |
| Ubah        | [DashboardStatusWidget.vue](../resources/js/components/dashboard/DashboardStatusWidget.vue)                                                                                                                    | Kedua doughnut dengan struktur dan legend yang sama; tombol legend menyorot segmen lewat klik atau keyboard   |
| Opsional    | [Page.vue](../resources/js/components/shared/Page.vue)                                                                                                                                                         | Pembungkus bersama; gunakan pembungkus khusus bila perubahan hanya untuk dashboard                            |
| Opsional    | [StatItem.vue](../resources/js/components/shared/StatItem.vue)                                                                                                                                                 | Angka ringkasan                                                                                               |
| Opsional    | [DataTable.vue](../resources/js/components/shared/DataTable.vue), [StatusBadge.vue](../resources/js/components/shared/StatusBadge.vue), [ActionButton.vue](../resources/js/components/shared/ActionButton.vue) | Tabel, status dan aksi                                                                                        |
| Pertahankan | [DashboardController.php](../app/Http/Controllers/DashboardController.php), [useAccess.ts](../resources/js/composables/useAccess.ts)                                                                           | Data, izin dan format nilai                                                                                   |

Dashboard memakai ReportPage dan style scoped. Chart.js dimuat bersama halaman dashboard.
Toolbar filter ringkas mendahului empat summary card: total temuan, total saran, nilai acuan saran, dan persentase saran SS.
Data dan pilihan filter berasal dari temuan aktif yang dapat dilihat pengguna, bukan seluruh organisasi.
Tahun memakai audit_year; nilai kosong dikelompokkan sebagai “Belum diisi”.
Persentase dihitung dari jumlah saran aktif. Status memakai item final aktif yang cocok dengan versi saran;
tanpa item final berlaku dihitung BTL. Nominal memakai nilai acuan saran keuangan, bukan pengakuan pengembalian.
Jumlah dan nominal tabel memiliki total yang sama dengan grafik; perhitungan uang di server memakai BCMath.
Izin dashboards.view serta penugasan aktif tetap berlaku; akun administrasi tanpa izin bisnis tidak memperoleh data bisnis.

## 7. Daftar laporan

Route: `/laporan`.

| Tindakan    | File                                                                                                                                       | Bagian yang dicustom                                                                                               |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------ |
| Ubah        | [Reports/Index.vue](../resources/js/pages/Reports/Index.vue)                                                                               | Empat total sesuai filter/cakupan akses, pencarian, daftar, formulir pencatatan dan ekspor dengan unduhan otomatis |
| Opsional    | [FindingFields.vue](../resources/js/components/findings/FindingFields.vue)                                                                 | Formulir temuan dan rekomendasi dalam pencatatan laporan                                                           |
| Opsional    | [Pagination.vue](../resources/js/components/shared/Pagination.vue), [StatusBadge.vue](../resources/js/components/shared/StatusBadge.vue)   | Navigasi daftar dan label status                                                                                   |
| Opsional    | [FormInput.vue](../resources/js/components/shared/FormInput.vue), [FormSelect.vue](../resources/js/components/shared/FormSelect.vue)       | Input laporan dan filter                                                                                           |
| Pertahankan | [ReportController.php](../app/Http/Controllers/ReportController.php), [ExportController.php](../app/Http/Controllers/ExportController.php) | Props, pencatatan laporan dan ekspor                                                                               |

## 8. Detail laporan

Route: `/laporan/{report}`.

| Tindakan    | File                                                                                                                                                                                                           | Bagian yang dicustom                                                                                                |
| ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| Ubah        | [Reports/Show.vue](../resources/js/pages/Reports/Show.vue)                                                                                                                                                     | Ringkasan, syarat penutupan, surat pernyataan, rekap keuangan, daftar temuan, koreksi metadata dan dialog lifecycle |
| Opsional    | [FindingFields.vue](../resources/js/components/findings/FindingFields.vue)                                                                                                                                     | Formulir tambah temuan                                                                                              |
| Opsional    | [FileUpload.vue](../resources/js/components/shared/FileUpload.vue)                                                                                                                                             | Kontrol unggah surat pernyataan                                                                                     |
| Opsional    | [FormInput.vue](../resources/js/components/shared/FormInput.vue), [FormTextarea.vue](../resources/js/components/shared/FormTextarea.vue), [StatusBadge.vue](../resources/js/components/shared/StatusBadge.vue) | Formulir koreksi, alasan dan status                                                                                 |
| Pertahankan | [ReportController.php](../app/Http/Controllers/ReportController.php)                                                                                                                                           | Data, kelayakan tutup/buka, versi dan aturan surat                                                                  |

Dialog penutupan/pembukaan kembali berada pada halaman ini. Jangan menganggap perubahan komponen dialog bersama otomatis mengubah dialog tersebut; periksa template yang benar-benar digunakan.

## 9. Detail temuan

Route: `/temuan/{finding}`.

| Tindakan      | File                                                                                                                                                                                                             | Bagian yang dicustom                                                                                    |
| ------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| Ubah          | [Findings/Show.vue](../resources/js/pages/Findings/Show.vue)                                                                                                                                                     | Ringkasan, status, unit/nilai, navigasi bagian, saran, keputusan aktif, koreksi, pengalihan dan riwayat |
| Tidak dipakai | `FindingTimeline.vue`                                                                                                                                                                                            | Implementasi tidak memiliki pemakai aktif; komponen dihapus setelah audit referensi                     |
| Opsional      | [FindingFields.vue](../resources/js/components/findings/FindingFields.vue)                                                                                                                                       | Formulir koreksi substansi                                                                              |
| Opsional      | [EvidenceForm.vue](../resources/js/components/findings/EvidenceForm.vue)                                                                                                                                         | Formulir bukti dan pengajuan PIC                                                                        |
| Opsional      | [EvidenceLinkFields.vue](../resources/js/components/findings/EvidenceLinkFields.vue)                                                                                                                             | Tautan bukti dan hubungan dengan rekomendasi                                                            |
| Opsional      | [ReviewForm.vue](../resources/js/components/findings/ReviewForm.vue)                                                                                                                                             | Penilaian Verifikator                                                                                   |
| Opsional      | [FinalizationForm.vue](../resources/js/components/findings/FinalizationForm.vue)                                                                                                                                 | Validasi/finalisasi Admin dan pengembalian                                                              |
| Opsional      | [FormSelect.vue](../resources/js/components/shared/FormSelect.vue), [FormTextarea.vue](../resources/js/components/shared/FormTextarea.vue), [StatusBadge.vue](../resources/js/components/shared/StatusBadge.vue) | Pilihan unit, alasan dan label status                                                                   |
| Pertahankan   | [FindingController.php](../app/Http/Controllers/FindingController.php), [domain.ts](../resources/js/types/findings.ts), [useAccess.ts](../resources/js/composables/useAccess.ts)                                 | Props, tipe data, izin dan format nilai                                                                 |

Mengubah halaman induk saja tidak mengubah susunan internal formulir bukti, review dan finalisasi. Untuk redesign menyeluruh, periksa masing-masing komponen fitur tersebut.

## 10. Administrasi master

Semua variasi berikut memakai **satu halaman**, bukan file Vue terpisah.

| Halaman/variasi     | Route                         | File utama yang diubah                                   |
| ------------------- | ----------------------------- | -------------------------------------------------------- |
| Unit organisasi     | `/administrasi/organizations` | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue) |
| Pegawai             | `/administrasi/employees`     | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue) |
| Diklat pegawai      | `/administrasi/trainings`     | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue) |
| Akun pengguna       | `/administrasi/users`         | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue) |
| Role dan permission | `/administrasi/roles`         | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue) |

| Tindakan    | File                                                                                                                                                                                                                                                                                 | Bagian yang dicustom                                                       |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------- |
| Ubah        | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue)                                                                                                                                                                                                                             | Judul, filter, daftar, formulir, dialog dan kontrol khusus setiap resource |
| Opsional    | [FormField.vue](../resources/js/components/shared/FormField.vue)                                                                                                                                                                                                                     | Label, helper dan error field                                              |
| Opsional    | [WorkspaceDialog.vue](../resources/js/components/shared/WorkspaceDialog.vue)                                                                                                                                                                                                         | Dialog tambah/edit dan aksi administratif yang memakai komponen ini        |
| Opsional    | [DataTable.vue](../resources/js/components/shared/DataTable.vue), [Pagination.vue](../resources/js/components/shared/Pagination.vue)                                                                                                                                                 | Daftar dan perpindahan halaman                                             |
| Opsional    | [FormInput.vue](../resources/js/components/shared/FormInput.vue), [FormSelect.vue](../resources/js/components/shared/FormSelect.vue), [FormTextarea.vue](../resources/js/components/shared/FormTextarea.vue), [ActionButton.vue](../resources/js/components/shared/ActionButton.vue) | Kontrol formulir dan aksi                                                  |
| Pertahankan | [AdministrationController.php](../app/Http/Controllers/AdministrationController.php)                                                                                                                                                                                                 | Definisi resource/field, validasi dan izin                                 |

Jika custom hanya untuk pegawai, batasi perubahan berdasarkan prop `resource`. Jangan mengganti seluruh template generik tanpa memeriksa resource lain. Ekstrak komponen khusus hanya jika struktur memang berbeda jauh.

## 11. Pengelolaan konten internal

Variasi ini juga memakai halaman administrasi generik.

| Variasi                                    | Route aktif                                                                           | File utama                                                                      |
| ------------------------------------------ | ------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------- |
| Administrasi generik                       | `/administrasi/{resource}` (resource diizinkan ditentukan controller)                 | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue)                        |
| Konten berita/dokumen/persuratan/disposisi | Route `konten/*` dari dokumentasi lama tidak terdaftar pada `routes/web.php` saat ini | Jangan menganggap modul aktif; cek route dan registry resource sebelum mengubah |

| Tindakan    | File                                                                                                                                                                                                                                                                                 | Bagian yang dicustom                                                            |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------- |
| Ubah        | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue)                                                                                                                                                                                                                             | Daftar konten, pencarian, field dinamis, publikasi dan pengarsipan              |
| Opsional    | [FormField.vue](../resources/js/components/shared/FormField.vue), [WorkspaceDialog.vue](../resources/js/components/shared/WorkspaceDialog.vue), [DataTable.vue](../resources/js/components/shared/DataTable.vue), [Pagination.vue](../resources/js/components/shared/Pagination.vue) | Struktur formulir, dialog dan daftar                                            |
| Opsional    | [FormInput.vue](../resources/js/components/shared/FormInput.vue), [FormSelect.vue](../resources/js/components/shared/FormSelect.vue), [FormTextarea.vue](../resources/js/components/shared/FormTextarea.vue), [ActionButton.vue](../resources/js/components/shared/ActionButton.vue) | Kontrol yang dipakai template generik                                           |
| Pertahankan | [AdministrationController.php](../app/Http/Controllers/AdministrationController.php)                                                                                                                                                                                                 | Registry resource, props, validasi dan izin untuk resource yang route-nya aktif |

## 12. Monitoring operasional

Route: `/operasional`.

| Tindakan    | File                                                                                                                                                                                                                                                                           | Bagian yang dicustom                                               |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------ |
| Ubah        | [Operations/Index.vue](../resources/js/pages/Operations/Index.vue)                                                                                                                                                                                                             | Kesehatan dependensi, metrik operasional dan navigasi ke log/audit |
| Opsional    | [StatItem.vue](../resources/js/components/shared/StatItem.vue), [DataTable.vue](../resources/js/components/shared/DataTable.vue), [StatusBadge.vue](../resources/js/components/shared/StatusBadge.vue), [ActionButton.vue](../resources/js/components/shared/ActionButton.vue) | Angka, daftar pemeriksaan, status dan aksi                         |
| Pertahankan | [OperationsController.php](../app/Http/Controllers/OperationsController.php)                                                                                                                                                                                                   | Hasil pemeriksaan dependensi dan metrik                            |

## 13. Audit aktivitas dan log operasional

| Halaman/variasi | Route                | File utama yang diubah                                   |
| --------------- | -------------------- | -------------------------------------------------------- |
| Audit aktivitas | `/operasional/audit` | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue) |
| Log operasional | `/operasional/log`   | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue) |

| Tindakan    | File                                                                                                                                                                                                                                                                                                                                               | Bagian yang dicustom                                           |
| ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------- |
| Ubah        | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue)                                                                                                                                                                                                                                                                                           | Filter, daftar kejadian, rincian dan aksi ekspor yang tersedia |
| Opsional    | [DataTable.vue](../resources/js/components/shared/DataTable.vue), [Pagination.vue](../resources/js/components/shared/Pagination.vue), [FormInput.vue](../resources/js/components/shared/FormInput.vue), [FormSelect.vue](../resources/js/components/shared/FormSelect.vue), [ActionButton.vue](../resources/js/components/shared/ActionButton.vue) | Daftar/filter bersama                                          |
| Pertahankan | [OperationsController.php](../app/Http/Controllers/OperationsController.php)                                                                                                                                                                                                                                                                       | Props `audit_logs`/`system_logs`, akses, batas data dan ekspor |

## 14. Pengaturan aplikasi

Route: `/pengaturan/aplikasi`. Ini berbeda dari pengaturan akun pribadi dan tidak memakai layout pengaturan akun.

| Tindakan    | File                                                                                                                                                                                             | Bagian yang dicustom                                                               |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------- |
| Ubah        | [Settings/Platform.vue](../resources/js/pages/Settings/Platform.vue)                                                                                                                             | Kelompok konfigurasi, field, petunjuk, aksi simpan dan uji SMTP (pengiriman email) |
| Opsional    | [Page.vue](../resources/js/components/shared/Page.vue), [FormInput.vue](../resources/js/components/shared/FormInput.vue), [FormTextarea.vue](../resources/js/components/shared/FormTextarea.vue) | Pembungkus dan kontrol formulir                                                    |
| Pertahankan | [OperationsController.php](../app/Http/Controllers/OperationsController.php)                                                                                                                     | Izin konfigurasi, perlindungan kredensial dan validasi                             |

## 15. Profil akun

Route: `/settings/profile`. Pembungkus: layout aplikasi dan layout pengaturan akun.

| Tindakan    | File                                                                                                                                             | Bagian yang dicustom                                                 |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------- |
| Ubah        | [Settings/Profile.vue](../resources/js/pages/Settings/Profile.vue)                                                                               | Susunan profil, informasi akun, field dan feedback simpan            |
| Opsional    | [Layout.vue pengaturan](../resources/js/layouts/settings/Layout.vue)                                                                             | Navigasi kelompok pengaturan; berdampak juga pada keamanan/tampilan  |
| Opsional    | [Heading.vue](../resources/js/components/Heading.vue), [InputError.vue](../resources/js/components/InputError.vue)                               | Judul bagian dan pesan validasi                                      |
| Opsional    | [button/](../resources/js/components/ui/button/), [input/](../resources/js/components/ui/input/), [label/](../resources/js/components/ui/label/) | Gunakan class/variant dulu; edit dasar hanya untuk perubahan bersama |
| Pertahankan | [ProfileController.php](../app/Http/Controllers/Settings/ProfileController.php)                                                                  | Data profil dan penyimpanan                                          |

## 16. Keamanan akun

Route: `/settings/security`. Halaman dapat meminta konfirmasi password sebelum ditampilkan.

| Tindakan    | File                                                                                                                                                                                  | Bagian yang dicustom                                      |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------- |
| Ubah        | [Settings/Security.vue](../resources/js/pages/Settings/Security.vue)                                                                                                                  | Bagian password, autentikasi dua faktor dan aksi keamanan |
| Opsional    | [ManageTwoFactor.vue](../resources/js/components/ManageTwoFactor.vue)                                                                                                                 | Pengaturan autentikasi dua faktor dan kode pemulihan      |
| Opsional    | [PasswordInput.vue](../resources/js/components/PasswordInput.vue), [InputError.vue](../resources/js/components/InputError.vue), [Heading.vue](../resources/js/components/Heading.vue) | Password, error dan judul                                 |
| Opsional    | [Layout.vue pengaturan](../resources/js/layouts/settings/Layout.vue), [button/](../resources/js/components/ui/button/), [label/](../resources/js/components/ui/label/)                | Pembungkus dan kontrol bersama                            |
| Pertahankan | [SecurityController.php](../app/Http/Controllers/Settings/SecurityController.php)                                                                                                     | Aturan perubahan password dan data keamanan               |

Komponen keamanan dapat memiliki dependensi turunannya sendiri. Jika merombak isi dialog/setup dua faktor, telusuri import di komponen tersebut, bukan hanya halaman induk. Jangan menghilangkan konfirmasi, kode pemulihan atau feedback error demi tampilan.

## 17. Tampilan akun

Route: `/settings/appearance`.

| Tindakan    | File                                                                                                                       | Bagian yang dicustom                      |
| ----------- | -------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------- |
| Ubah        | [Settings/Appearance.vue](../resources/js/pages/Settings/Appearance.vue)                                                   | Susunan pilihan tema dan penjelasan       |
| Opsional    | [AppearanceTabs.vue](../resources/js/components/AppearanceTabs.vue), [Heading.vue](../resources/js/components/Heading.vue) | Kontrol tema dan judul                    |
| Opsional    | [Layout.vue pengaturan](../resources/js/layouts/settings/Layout.vue)                                                       | Pembungkus konten kelompok pengaturan     |
| Pertahankan | [useAppearance.ts](../resources/js/composables/useAppearance.ts)                                                           | Penyimpanan dan penerapan preferensi tema |

## 18. Login

Route standar Fortify: `/login`. Fortify adalah backend autentikasi Laravel. Nama view terhubung melalui provider autentikasi.

Seluruh halaman `auth/*` dipetakan langsung ke [LoginLayout.vue](../resources/js/layouts/auth/LoginLayout.vue) melalui [app.ts](../resources/js/app.ts). Perubahan pembungkus ini memengaruhi login, lupa password, reset password, OTP beserta mode kode pemulihan, dan konfirmasi password. Judul login memuat nama aplikasi; halaman lain menampilkan judul masing-masing. Formulir dan endpoint tetap terpisah. Pada desktop kedua panel berbagi lebar dan tinggi yang sama; tablet/mobile memakai satu panel. Pergantian halaman atau judul OTP/kode pemulihan menganimasikan pembungkus form selama 220 ms tanpa memasang ulang form atau menghapus isian. Reduced motion menonaktifkan gerakan ini dan efek mengikuti kursor. `AuthLayout.vue` dan `AuthSimpleLayout.vue` tidak dipakai pemetaan aktif; varian lama dipertahankan, bukan sumber perubahan tampilan auth saat ini.

| Tindakan    | File                                                                                                                                                                                                                                                       | Bagian yang dicustom                                              |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------- |
| Ubah        | [auth/Login.vue](../resources/js/pages/auth/Login.vue)                                                                                                                                                                                                     | Formulir login, label, tautan pemulihan, ingat saya dan feedback  |
| Opsional    | [LoginLayout.vue](../resources/js/layouts/auth/LoginLayout.vue)                                                                                                                                                                                            | Pembungkus autentikasi bersama, panel visual, branding, dan judul |
| Opsional    | [PasswordInput.vue](../resources/js/components/PasswordInput.vue), [InputError.vue](../resources/js/components/InputError.vue), [TextLink.vue](../resources/js/components/TextLink.vue)                                                                    | Password, validasi dan tautan                                     |
| Opsional    | [button/](../resources/js/components/ui/button/), [checkbox/](../resources/js/components/ui/checkbox/), [input/](../resources/js/components/ui/input/), [label/](../resources/js/components/ui/label/), [spinner/](../resources/js/components/ui/spinner/) | Kontrol yang sudah dipakai halaman                                |
| Pertahankan | [FortifyServiceProvider.php](../app/Providers/FortifyServiceProvider.php)                                                                                                                                                                                  | Pemilihan view dan props autentikasi                              |

## 19. Permintaan pemulihan password

Route standar Fortify: `/forgot-password`.

| Tindakan    | File                                                                                                                                                                                                 | Bagian yang dicustom                                             |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------- |
| Ubah        | [auth/ForgotPassword.vue](../resources/js/pages/auth/ForgotPassword.vue)                                                                                                                             | Penjelasan pemulihan, input email, feedback dan kembali ke login |
| Opsional    | [LoginLayout.vue](../resources/js/layouts/auth/LoginLayout.vue), [InputError.vue](../resources/js/components/InputError.vue), [TextLink.vue](../resources/js/components/TextLink.vue)                | Pembungkus, error dan tautan                                     |
| Opsional    | [button/](../resources/js/components/ui/button/), [input/](../resources/js/components/ui/input/), [label/](../resources/js/components/ui/label/), [spinner/](../resources/js/components/ui/spinner/) | Kontrol formulir                                                 |
| Pertahankan | [FortifyServiceProvider.php](../app/Providers/FortifyServiceProvider.php)                                                                                                                            | View dan alur autentikasi                                        |

## 20. Reset password

Route standar Fortify: `/reset-password/{token}`. Token adalah penanda pemulihan dari tautan email, bukan elemen dekoratif yang boleh dihapus.

| Tindakan    | File                                                                                                                                                                                                 | Bagian yang dicustom                                             |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------- |
| Ubah        | [auth/ResetPassword.vue](../resources/js/pages/auth/ResetPassword.vue)                                                                                                                               | Input password baru/konfirmasi, informasi akun, error dan submit |
| Opsional    | [LoginLayout.vue](../resources/js/layouts/auth/LoginLayout.vue), [PasswordInput.vue](../resources/js/components/PasswordInput.vue), [InputError.vue](../resources/js/components/InputError.vue)      | Pembungkus, kontrol password dan validasi                        |
| Opsional    | [button/](../resources/js/components/ui/button/), [input/](../resources/js/components/ui/input/), [label/](../resources/js/components/ui/label/), [spinner/](../resources/js/components/ui/spinner/) | Kontrol formulir                                                 |
| Pertahankan | [FortifyServiceProvider.php](../app/Providers/FortifyServiceProvider.php)                                                                                                                            | Props email/token dan view                                       |

## 21. Konfirmasi password

Route standar Fortify: `/user/confirm-password`.

| Tindakan    | File                                                                                                                                                                                            | Bagian yang dicustom                                |
| ----------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------- |
| Ubah        | [auth/ConfirmPassword.vue](../resources/js/pages/auth/ConfirmPassword.vue)                                                                                                                      | Penjelasan aksi sensitif, input password dan submit |
| Opsional    | [LoginLayout.vue](../resources/js/layouts/auth/LoginLayout.vue), [PasswordInput.vue](../resources/js/components/PasswordInput.vue), [InputError.vue](../resources/js/components/InputError.vue) | Pembungkus dan validasi                             |
| Opsional    | [button/](../resources/js/components/ui/button/), [label/](../resources/js/components/ui/label/), [spinner/](../resources/js/components/ui/spinner/)                                            | Kontrol formulir                                    |
| Pertahankan | [FortifyServiceProvider.php](../app/Providers/FortifyServiceProvider.php), [settings.php](../routes/settings.php)                                                                               | View serta proteksi route sensitif                  |

## 22. Tantangan autentikasi dua faktor

Route standar Fortify: `/two-factor-challenge`. TOTP adalah kode sekali pakai berbasis waktu; OTP adalah kode sekali pakai.

| Tindakan    | File                                                                                                                                                                                                     | Bagian yang dicustom                                 |
| ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------- |
| Ubah        | [auth/TwoFactorChallenge.vue](../resources/js/pages/auth/TwoFactorChallenge.vue)                                                                                                                         | Input OTP, perpindahan ke recovery code dan feedback |
| Opsional    | [LoginLayout.vue](../resources/js/layouts/auth/LoginLayout.vue), [InputError.vue](../resources/js/components/InputError.vue), [FormInput.vue](../resources/js/components/shared/FormInput.vue)           | Pembungkus, validasi dan kontrol                     |
| Opsional    | [input-otp/](../resources/js/components/ui/input-otp/), [button/](../resources/js/components/ui/button/), [input/](../resources/js/components/ui/input/), [label/](../resources/js/components/ui/label/) | Tampilan segmen kode dan aksi                        |
| Pertahankan | [FortifyServiceProvider.php](../app/Providers/FortifyServiceProvider.php)                                                                                                                                | View dan alur tantangan autentikasi                  |

## 23. Hal yang bukan halaman Vue tersendiri

| Fitur                                                 | Tempat custom yang benar                                                                                                                                                                       |
| ----------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pencatatan laporan baru                               | Formulir dalam [Reports/Index.vue](../resources/js/pages/Reports/Index.vue), bukan halaman Create terpisah                                                                                     |
| Koreksi laporan, tambah temuan, tutup/buka kembali    | Bagian/dialog dalam [Reports/Show.vue](../resources/js/pages/Reports/Show.vue)                                                                                                                 |
| Koreksi temuan, pengalihan, bukti, review, finalisasi | [Findings/Show.vue](../resources/js/pages/Findings/Show.vue) dan komponen fitur terkait                                                                                                        |
| Tambah/edit master atau konten                        | [Admin/Index.vue](../resources/js/pages/Admin/Index.vue) dan dialognya                                                                                                                         |
| Ekspor laporan                                        | Tombol pada [Reports/Index.vue](../resources/js/pages/Reports/Index.vue) mengantrekan proses, memeriksa status job milik pengguna, lalu memulai unduhan otomatis; tidak ada panel hasil ekspor |
| Unduhan bukti/dokumen, ekspor CSV dan respons JSON    | Bukan layout halaman Vue                                                                                                                                                                       |
| Registrasi dan verifikasi email                       | Provider memiliki referensi nama view, tetapi file halaman Register/VerifyEmail tidak ada pada inventaris saat ini; jangan menganggap halaman tersebut tersedia                                |

## 24. Kontrol dasar dan batas dampak

| Kebutuhan                           | Lokasi yang disarankan                                                                                                 | Dampak                                                                  |
| ----------------------------------- | ---------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| Susunan hanya satu halaman          | Template halaman dan style scoped                                                                                      | Lokal                                                                   |
| Warna/jarak khusus kelompok halaman | Pembungkus/root class kelompok dan CSS khusus                                                                          | Kelompok terpilih                                                       |
| Susunan formulir fitur              | Komponen fitur seperti bukti/review/finalisasi                                                                         | Semua pemakai komponen fitur                                            |
| Gaya tombol/input khusus            | Props variant/class pada pemakaian                                                                                     | Lokal, tanpa mengubah default global                                    |
| Default kontrol aplikasi            | [shared/](../resources/js/components/shared/) atau [ui/](../resources/js/components/ui/) sesuai primitive yang dipakai | Semua pemakai; cek sebelum edit                                         |
| Tokens warna dan tema global        | [app.css](../resources/css/app.css)                                                                                    | Seluruh aplikasi, termasuk shell; di luar kebutuhan custom konten lokal |

Untuk kontrol tanpa tampilan browser default, gunakan komponen custom yang sudah terpasang. Tetap gunakan HTML semantik, label, keyboard dan focus. Dialog pemilih file milik OS tetap diperlukan saat unggah. Jangan menghapus validasi atau aksesibilitas agar terlihat custom.

## 25. Kontrak yang tidak boleh hilang saat redesign

- Props dari controller, tipe data dan format nilai uang.
- Endpoint, metode request dan field tersembunyi/token autentikasi.
- `useForm`, status `processing`, progress unggah dan pesan error.
- `lock_version` serta aturan kelayakan aksi.
- Pemeriksaan permission dan cakupan akses; menyembunyikan tombol bukan pengganti otorisasi backend.
- Status riwayat versus keputusan aktif, serta nilai pengajuan versus nilai diakui final.
- Loading, empty state, error, disabled, navigasi keyboard dan tema yang didukung.

Sumber route lokal: [web.php](../routes/web.php) dan [settings.php](../routes/settings.php). Route autentikasi disediakan Fortify; cocokkan konfigurasi dan daftar route bila fitur diaktifkan/diubah. Nama file Vue boleh tetap berbahasa Inggris walaupun URL memakai Bahasa Indonesia.

## 26. Checklist sebelum selesai

- [ ] Tentukan perubahan lokal, kelompok atau global; cek seluruh pemakai komponen bersama.
- [ ] Tidak mengubah sidebar/header aplikasi tanpa kebutuhan eksplisit.
- [ ] Tidak membuat komponen/pembungkus baru yang hanya menambah lapisan tanpa manfaat.
- [ ] Semua aksi dan aturan izin tetap bekerja; pesan menyebut tindakan berikutnya dengan jelas.
- [ ] Periksa data kosong/panjang, error, loading, mobile dan light/dark jika tersedia.
- [ ] Jalankan `npm run types:check` dan `npm run build` untuk perubahan frontend.
- [ ] Jalankan lint terfokus sesuai tooling proyek dan tes yang mencakup perilaku berubah.
- [ ] Uji navigasi, filter, tab, kalender, dialog, submit dan unggah yang terdampak pada akun berizin sesuai.
- [ ] Perbarui panduan ini jika file halaman, route atau dependensi fitur berubah.

Dokumentasi ini sendiri tidak mengganti layout. Pembungkus khusus laporan sudah
diimplementasikan; alternatif WorkspacePage dan workspace.css belum dibuat.
