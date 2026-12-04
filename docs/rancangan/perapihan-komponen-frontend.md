# Perapihan komponen frontend

Status: diterapkan pada 2026-11-30. Perubahan browser interaktif tidak diklaim sudah diuji.

## Tujuan dan batas perubahan

Mengelompokkan komponen menurut tanggung jawab dan pemakai tanpa mengubah perilaku aplikasi. Laravel tidak mewajibkan satu susunan folder komponen Vue; struktur berikut adalah konvensi proyek, bukan aturan framework.

- Pertahankan halaman Inertia, nama route, controller, permission, kontrak props/events/slots, validasi, styling, dan database.
- Pertahankan primitive di `resources/js/components/ui/` dan dashboard di `resources/js/components/dashboard/`.
- Jangan memindahkan keluaran Wayfinder: `actions/`, `routes/`, dan `wayfinder/`.
- Jangan menambah dependency, repository, service, barrel export, auto-import, atau abstraksi baru.
- Jangan sekaligus mengganti nama komponen atau memecah logika. Perubahan isi dibatasi pada import dan referensi lokasi.
- Refactor sebelumnya masih memiliki perubahan lokal. Inventarisasi dan pertahankan perubahan itu; jangan reset, menimpa, atau memasukkannya ke commit tanpa persetujuan.

## Struktur tujuan

```text
resources/js/
  components/
    ui/                 # Primitive yang sudah tersedia
    shared/             # Kontrol aplikasi lintas fitur
    administration/     # Administrasi dan audit trail
    findings/           # Temuan dan workflow rekomendasi
    reports/            # Impor temuan historis
    security/           # Konfirmasi password lintas aplikasi
    notifications/      # Pengingat SLA pada shell
    settings/           # Tampilan preferensi
    dashboard/          # Hasil refactor sebelumnya
  types/
    findings.ts         # Tipe temuan dan rekomendasi
  pages/                # Nama dan lokasi halaman tetap
  layouts/              # Tetap, hanya import disesuaikan
```

Folder dibuat hanya saat berisi file yang dipindahkan. Folder satu file tetap layak bila menunjukkan kepemilikan fitur nyata, bukan abstraksi hipotetis. Dependensi diperbolehkan: halaman/layout memakai fitur dan shared; fitur memakai shared dan ui; shared tidak mengimpor fitur atau halaman. Shared boleh memakai composable/lib/types bersama yang sudah ada. Jangan menambahkan enforcement tooling untuk aturan ini.

## Peta pemindahan

Sumber seluruh entri tabel: `resources/js/components/sip-tuntas/`. Nama file tetap. Peta berdasarkan review import sebelumnya; validasi ulang terhadap checkout saat implementasi sebelum memindahkan.

| Tujuan di `resources/js/`    | File                                                                                                                                                                                                                                                   | Alasan                                                                                                              |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------- |
| `components/shared/`         | ActionButton.vue, ActionTooltip.vue, DataTable.vue, FileUpload.vue, FormField.vue, FormInput.vue, FormSelect.vue, FormTextarea.vue, MoneyInput.vue, Page.vue, Pagination.vue, PermanentDeleteButton.vue, ReportPage.vue, StatItem.vue, StatusBadge.vue | Kontrol presentasi atau aksi yang dipakai lintas fitur; pemakai tunggal tidak otomatis berarti milik fitur tersebut |
| `components/shared/`         | WorkspaceDateInput.vue, WorkspaceDialog.vue, WorkspaceInput.vue, WorkspacePageSearch.vue, WorkspaceSelect.vue, WorkspaceValidation.vue, WorkspaceValue.vue                                                                                             | Kontrol workspace dan presentasi; pencarian juga dipakai CommandPalette, validasi dipakai layout                    |
| `components/administration/` | AdminRowActions.vue, AuditTrailTable.vue, AuditValue.vue, EmployeeImport.vue                                                                                                                                                                           | Pemakai langsung atau transitif pada administrasi                                                                   |
| `components/findings/`       | EvidenceForm.vue, EvidenceLinkFields.vue, FinalizationForm.vue, FindingFields.vue, FindingSelect.vue, RecommendationTimeline.vue, RecommendationWorkflow.vue, ReviewForm.vue                                                                           | Konsep temuan dan rekomendasi; FindingFields tetap dimiliki domain temuan walau ditanam pada halaman laporan        |
| `components/reports/`        | HistoricalFindingImport.vue                                                                                                                                                                                                                            | Titik masuk impor pada daftar laporan                                                                               |
| `components/security/`       | PasswordConfirmation.vue                                                                                                                                                                                                                               | Konfirmasi aksi sensitif pada layout aplikasi                                                                       |
| `components/notifications/`  | SlaReminderDialog.vue                                                                                                                                                                                                                                  | Pengingat pada header/sidebar aplikasi                                                                              |
| `components/settings/`       | WorkspaceAppearance.vue                                                                                                                                                                                                                                | Halaman pengaturan tampilan                                                                                         |
| `types/findings.ts`          | domain.ts                                                                                                                                                                                                                                              | Definisi tipe bersama terpisah dari implementasi tampilan                                                           |

Pastikan `domain.ts` tidak mengekspor nilai runtime sebelum menggunakan `import type` di seluruh konsumennya. Jangan menggandakan tipe atau memecah satu tipe per file. Jika kontrak ternyata lebih luas dari temuan/rekomendasi, tentukan nama berdasarkan isi yang diverifikasi sebelum pindah.

### Kandidat penghapusan, bukan langsung dihapus

Kandidat yang diaudit dan dihapus setelah pemindahan: CheckGroup.vue, ContentSection.vue, Notice.vue, FindingTimeline.vue, dan ModalDialog.vue (implementasi lama yang duplikat WorkspaceDialog.vue). Pencarian mencakup import, registrasi dinamis, pemakaian nama, tes, source, serta dokumentasi aktif. FindingTimeline tercatat oleh tes hanya sebagai larangan render, bukan pemakaian runtime. Dokumentasi yang menjelaskan perilaku lama diperbarui agar tidak menyatakan komponen tersebut masih ada.

## Tahap implementasi

### 1. Inventaris dan baseline

1. Catat status Git dan diff lokal, termasuk pemindahan dashboard yang belum diselesaikan dalam Git.
2. Verifikasi setiap file sumber dan seluruh pemakainya: halaman, layout, komponen, tes Node, PHP, dokumentasi, dan konfigurasi generator.
3. Catat peta sumber/tujuan final, kandidat penghapusan beserta bukti, dan jumlah tes baseline.
4. Jalankan type check, tes Node yang tersedia, serta tes Laravel terarah. Catat kegagalan awal terpisah agar tidak dianggap regresi.

Syarat lanjut: tidak ada file hilang/tidak terpetakan; baseline diketahui. Kegagalan yang menghalangi validasi harus diselesaikan atau dilaporkan sebelum migrasi, bukan disembunyikan.

### 2. Pindahkan tipe domain

Pindahkan `domain.ts` ke `types/findings.ts`. Perbarui semua import type, termasuk pemakai dalam file yang mungkin akan dihapus kemudian. Pertahankan kontrak tipe. Jalankan `npm run types:check` sebelum lanjut.

### 3. Pindahkan kontrol shared

Pindahkan file ke `components/shared/` dan perbarui semua import dalam satu batch utuh, termasuk dashboard, shell, autentikasi, pengaturan, dan fitur yang masih berada di folder lama. Import relatif untuk file saudara dalam kelompok sama; alias `@/` untuk referensi lintas kelompok. Tidak perlu re-export dari folder lama karena semua konsumen berada dalam repository yang sama.

Perbarui lokasi source yang dibaca oleh tes pada batch yang sama. Jalankan type check dan tes Node yang relevan. Jangan mencampurkan migrasi lokasi tes ke `tests/Frontend/` dalam pekerjaan ini.

### 4. Pindahkan kelompok fitur

Urutan: administrasi; temuan/workflow; laporan; security/notifications/settings. Setiap batch memindahkan file, memperbaiki seluruh import dan fixture path, lalu menjalankan pemeriksaan terarah sebelum batch berikutnya. Periksa dependensi relatif transitif, misalnya workflow ke formulir bukti dan audit trail ke dialog bersama.

Syarat lanjut setiap batch: source tidak memiliki import rusak dan hasil tes tidak memburuk dari baseline.

### 5. Hapus file mati yang terbukti

Hapus hanya kandidat yang lolos pemeriksaan tahap 1 dan tidak memiliki kontrak pemakaian yang perlu dipertahankan. Hapus referensi dokumentasi usang, bukan mengganti contoh dengan kontrol yang kontraknya berbeda. Hapus folder `sip-tuntas/` hanya setelah kosong; jika masih ada file yang sengaja dipertahankan, catat alasannya.

### 6. Dokumentasi dan pemeriksaan akhir

Perbarui [design system](../design-system.md), [panduan layout](../panduan-custom-layout.md), [dashboard](../dashboard-design.md), serta tautan aktif lain yang benar-benar merujuk lokasi lama. Tambahkan konvensi kepemilikan komponen pada design system, bukan membuat dokumentasi duplikat. Dokumen arsip historis tidak perlu ditulis ulang kecuali menjadi navigasi aktif yang rusak.

## Validasi

Perintah yang sudah tersedia saat rencana dibuat:

```bash
npm run types:check
node --test scripts/*.test.mjs
php artisan test --filter='DashboardTest|DashboardAnalyticsTest|DashboardRecapTest|AdministrationTest|AdministrationSmokeTest|ReportWorkspaceTest|HistoricalFindingImportTest|RecommendationLifecycleTest|SingleRecommendationTest|VerificationApprovalTest|PermanentDeletionTest'
```

Pakai subset tes sesuai batch; selector gabungan di atas untuk penutupan migrasi. Bila menyentuh konsumen autentikasi/pengaturan, sertakan tes terkait di `tests/Feature/Auth/` dan `tests/Feature/Settings/`. Jangan mengasumsikan tes Laravel memverifikasi interaksi Vue di browser.

Penutupan:

```bash
npm run check
npm run types:check
npm run build
node --test scripts/*.test.mjs
git diff --check
```

- Pastikan PHPUnit memakai konfigurasi testing dan database terisolasi, bukan database aplikasi.
- Bandingkan hasil dengan baseline; jangan memperbaiki masalah tak terkait atau menambah dependency tanpa kebutuhan.
- Cari referensi aktif ke lokasi lama. Referensi dalam rencana/histori bukan import rusak.
- Bandingkan isi file sebelum/sesudah dengan memperhitungkan perubahan import. Props, template, style, dan logika bisnis harus tetap.
- Uji browser memakai akun/data uji yang diizinkan: dashboard dan filter/chart; laporan dan impor; temuan serta submit/review/finalisasi; administrasi dan impor pegawai; dialog konfirmasi password; pengingat SLA; pengaturan tampilan.
- Periksa console, keyboard/focus/Escape, validasi form, serta viewport desktop/mobile. Aksi destruktif dan submit yang mengubah data hanya dijalankan pada lingkungan uji dengan fixture yang aman. Catat jalur yang tidak bisa diuji, jangan klaim lulus.
- Tidak perlu tes baru yang hanya mengecek nama folder. Pertahankan tes perilaku yang ada; tambah tes hanya bila migrasi menemukan perilaku yang belum terjaga dan perlu diperbaiki.

## Hasil penerapan

- `resources/js/components/sip-tuntas/` dihapus setelah seluruh komponen aktif dipetakan ke folder pemilik.
- `domain.ts` dipindahkan ke `resources/js/types/findings.ts`; seluruh consumer memakai import tipe dari lokasi baru.
- 42 file komponen dipindah ke `shared/`, `administration/`, `findings/`, `reports/`, `security/`, `notifications/`, dan `settings/`. Tujuh komponen dashboard tetap di folder dashboard yang sudah ada.
- CheckGroup.vue, ContentSection.vue, Notice.vue, FindingTimeline.vue, serta ModalDialog.vue lama dihapus setelah pencarian source, registrasi dinamis, tes, dan dokumentasi. WorkspaceDialog.vue tetap menjadi dialog aktif; CSS pesan/notice yang dipakai halaman tetap dipertahankan.
- Test fixture Node dan dokumentasi aktif diperbarui. Kontrak komponen, halaman Inertia, route, permission, dan perilaku tidak sengaja diubah.
- Validasi: `npm run types:check`, `npm run build`, 17 tes Node, dan 80 tes Laravel terpilih lulus (67 passed, 13 skipped; 1.208 assertions). `git diff --check` bersih.
- `npm run check` penuh gagal pada baseline format: 84 file workspace dilaporkan tidak terformat; temuannya mencakup file yang tidak diubah dan file hasil pindah. Auto-format tidak dijalankan agar tidak mengubah seluruh repository. Lint seluruh repository juga melaporkan 27 warning yang sudah ada; lint pada direktori dan file yang berubah memiliki warning pada Admin/Index serta tes Node (`Function` constructor), bukan error. Build dan type check tetap bersih.
- Pengujian browser/manual dashboard, impor, dialog, keyboard, dan breakpoint belum dilakukan pada implementasi ini.

## Kriteria selesai dan rollback

- Seluruh file lama sudah dipindah atau memiliki keputusan penghapusan/penahanan yang jelas.
- Tidak ada import atau fixture path aktif yang menunjuk lokasi yang hilang.
- Tidak ada siklus dependensi baru atau import shared ke fitur.
- Halaman Inertia, endpoint, permission, kontrak data, serta UI tetap sama.
- Type check, lint/check, build, dan tes relevan tidak memiliki regresi; hasil browser dicatat dengan batasannya.
- Dokumentasi aktif menunjukkan struktur aktual.
- Laporkan rename, penghapusan terverifikasi, dan pengecualian. Jangan otomatis membuat commit.
- Setiap batch memiliki diff terbatas agar dapat dibatalkan terpisah. Rollback hanya perubahan batch pekerjaan ini; jangan gunakan reset/clean yang menghapus perubahan pengguna.

## Di luar lingkup

Merombak backend Laravel, mengganti penamaan seluruh komponen, menulis ulang workflow, mendesain ulang UI, memindahkan tes Node, menambah framework tes, dan menata seluruh root repository. Pekerjaan ini memerlukan lingkup terpisah, bukan prasyarat perapihan komponen.
