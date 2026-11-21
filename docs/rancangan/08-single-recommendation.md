# Perubahan dan validasi: satu rekomendasi aktif per temuan

> **Riwayat:** aturan satu saran dalam dokumen ini digantikan oleh [workflow mandiri per saran](11-workflow-per-saran.md). Hasil validasi berikut hanya berlaku untuk implementasi 2 November 2026.

> **Jenis dokumen:** Catatan perubahan, migrasi, dan validasi
>
> **Status:** Diterapkan pada kode dan database pengembangan lokal; tes alur terkait lulus
>
> **Tanggal:** 2 November 2026, Asia/Jakarta
>
> **Pemilik:** [TBD: penanggung jawab aplikasi]
>
> **Dokumen terkait:** [Flowchart v3](05-flowchart-temuan-apip.md), [Rencana dan addendum task](06-rencana-perbaikan-alur-temuan.md), [Validasi alur v2 sebelumnya](07-validasi-alur-temuan.md)

## 1. Aturan yang menggantikan rancangan sebelumnya

**Satu laporan dapat memiliki banyak temuan. Setiap temuan wajib memiliki tepat satu rekomendasi aktif.** Rekomendasi yang diarsipkan hanya menjadi riwayat dan tidak dihitung sebagai rekomendasi aktif tambahan.

Status Rekomendasi pada baris temuan adalah status rekomendasi tunggalnya yang disetujui Admin. Tidak ada agregasi SS/BSS antar-rekomendasi dalam satu temuan. Sebuah laporan dapat memiliki Temuan A berstatus SS dan Temuan B berstatus BSS; masing-masing tetap memiliki satu rekomendasi aktif dan menjalani tindak lanjut secara terpisah.

Ketentuan ini menggantikan bagian tentang banyak rekomendasi per temuan pada dokumen rancangan 01–04, flowchart versi sebelumnya, dan laporan validasi 07. Hasil pengujian yang dicatat pada dokumen 07 tetap merupakan riwayat pengujian saat itu, bukan bukti bahwa perubahan kardinalitas terbaru sudah diuji.

Pembagian peran dan alur v2 tetap berlaku: PIC mengajukan bukti, Verifikator memberi penilaian, Admin menyetujui atau mengembalikan, IRTAMA mengunggah Pernyataan Tuntas, dan Sekretariat menutup laporan. Penutupan tetap memerlukan seluruh temuan SS yang berlaku beserta surat yang berlaku.

## 2. Invariant dan kontrak

| Area                             | Aturan                                                                                                                               |
| -------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| Pencatatan/koreksi               | Tepat satu rekomendasi aktif untuk setiap temuan. Tolak input kosong atau lebih dari satu.                                           |
| Pengajuan/verifikasi/persetujuan | Hanya satu rekomendasi aktif temuan yang menjadi dasar proses. Tolak item tambahan, hilang, atau milik temuan lain.                  |
| Keuangan                         | Nilai acuan rekomendasi tunggal sama dengan nilai acuan temuan. Nilai SS memenuhi acuan; nilai BSS pada rentang nol sampai acuan.    |
| Nonkeuangan                      | Tidak menerima nominal. Deskripsi dan penilaian substansi tetap wajib.                                                               |
| Status resmi                     | Mengikuti persetujuan Admin atas penilaian Verifikator terkini untuk rekomendasi aktif. Penilaian yang dibatalkan tidak dipakai.     |
| Pengembalian                     | Menunjuk satu rekomendasi aktif temuan, dengan alasan wajib dan jalur Verifikator/PIC sesuai alur.                                   |
| Riwayat                          | Rekomendasi terarsip serta bukti/penilaian lama tetap dipertahankan. Tidak ada penghapusan otomatis untuk menyesuaikan kardinalitas. |
| Laporan                          | Banyak temuan diperbolehkan; semua temuan harus selesai sebelum surat dan penutupan.                                                 |

## 3. Migration dan data lama

Migration baru: [`2026_11_02_000001_enforce_single_active_recommendation.php`](../../database/migrations/2026_11_02_000001_enforce_single_active_recommendation.php).

Indeks unik parsial `recommendations_one_active_per_finding` membatasi satu baris aktif per `finding_id`, dengan kondisi `archived_at IS NULL`. Indeks tidak membatasi jumlah baris historis yang diarsipkan. Indeks menjamin **paling banyak satu** rekomendasi aktif; validasi aplikasi melengkapi aturan **tepat satu** saat pencatatan, koreksi, dan proses bisnis.

Sebelum membuat indeks, migration memeriksa temuan yang mempunyai lebih dari satu rekomendasi aktif serta temuan aktif tanpa rekomendasi aktif. Jika ditemukan, migration berhenti dengan pesan yang menyebut ID temuan terkait. Migration tidak memilih, menggabungkan, mengarsipkan, atau menghapus rekomendasi secara otomatis. Penataan data harus ditinjau pemilik proses agar hubungan bukti dan riwayat tidak berubah tanpa dasar.

Pemeriksaan baca database utama yang dilaporkan dalam pekerjaan ini menemukan **1 temuan dengan 1 rekomendasi aktif, tanpa duplikasi aktif**. Ini hanya gambaran saat pemeriksaan dan bukan jaminan data tidak berubah setelahnya. Pemeriksaan perlu diulang sebelum migrasi instalasi berjalan.

**Migration tambahan berhasil dijalankan pada database pengembangan lokal pada 2 November 2026** melalui `php artisan migrate --path=database/migrations/2026_11_02_000001_enforce_single_active_recommendation.php`. Environment dipastikan `local`. Hanya migration tersebut yang dijalankan; tidak ada penghapusan atau pemecahan data otomatis. Ini bukan deployment produksi.

## 4. Hasil validasi aktual

| Pemeriksaan                                                   | Perintah atau bukti                                                                                                                                                  | Hasil aktual                                                                                                                                                                                                    |
| ------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Backend, kardinalitas, koreksi, status dan close              | `php artisan test --compact` dengan lima berkas: SingleRecommendationTest, VerificationApprovalTest, WorkflowSmokeTest, CompletionStatementTest, ReportWorkspaceTest | 31 tes lulus, 418 assertions, exit 0.                                                                                                                                                                           |
| PostgreSQL, indeks aktif, data legacy, penguncian dua koneksi | `vendor/bin/phpunit --configuration phpunit.postgres.xml` dengan SingleRecommendationTest, WorkflowPostgresTest, WorkflowConcurrencyTest                             | 19 tes lulus, 113 assertions, exit 0.                                                                                                                                                                           |
| TypeScript dan build frontend                                 | `npm run types:check` dan `npm run build`                                                                                                                            | Lulus, exit 0.                                                                                                                                                                                                  |
| Tipe PHP pada backend yang diubah                             | PHPStan untuk FindingWorkflow dan ReportController                                                                                                                   | Lulus, nol error.                                                                                                                                                                                               |
| Integritas patch                                              | `git diff --check`, Pint pada PHP perubahan                                                                                                                          | Lulus.                                                                                                                                                                                                          |
| UI                                                            | FindingFields menampilkan satu rekomendasi tanpa tambah/hapus; legacy tidak dipotong dan submit diblokir                                                             | Diperiksa melalui source, TypeScript, dan build; klik browser belum dilakukan untuk perubahan ini.                                                                                                              |
| Suite seluruh aplikasi                                        | `php artisan test --compact`                                                                                                                                         | 100 tes: 75 lulus, 9 gagal, 16 skip. Kegagalan tersisa pada tes administrasi/login/dashboard yang masih menggunakan URL lama atau ekspektasi redirect sebelum lokalisasi route; di luar perubahan kardinalitas. |
| PHPStan seluruh aplikasi                                      | `vendor/bin/phpstan analyse --debug --memory-limit=512M --no-progress`                                                                                               | Satu error pada ExportController baris 54: `abort_unless` menerima objek/null. Berkas itu sudah berubah sebelum pekerjaan ini dan tidak diperbaiki dalam cakupan ini.                                           |

Uji baru membuktikan penolakan nol/ganda berlangsung atomik, pemanggilan service langsung tidak dapat melewati aturan, koreksi dengan/tanpa ID menjaga satu rekomendasi aktif, riwayat terarsip boleh disimpan, dan migration menolak data legacy bermasalah tanpa menghapusnya. Uji laporan campuran keuangan/nonkeuangan sekarang menggunakan dua temuan terpisah, masing-masing satu rekomendasi. Uji dua koneksi membuktikan penguncian proses workflow; ini bukan stress test insert paralel atau banyak pengguna.

## 5. Kriteria penerimaan perubahan

1. Pencatatan satu laporan dengan beberapa temuan berhasil; setiap temuan mempunyai tepat satu rekomendasi aktif.
2. Pencatatan/koreksi dengan nol atau lebih dari satu rekomendasi ditolak tanpa penyimpanan sebagian.
3. Pengajuan/verifikasi dengan item tambahan, hilang, atau milik temuan lain ditolak.
4. Indeks PostgreSQL menolak rekomendasi aktif kedua; rekomendasi terarsip tambahan tetap diperbolehkan.
5. Migration atas data aktif ganda berhenti tanpa menghapus atau mengubah data bisnis.
6. Temuan A SS dan Temuan B BSS ditampilkan terpisah; tidak ada agregasi antar-rekomendasi dalam satu temuan.
7. Revisi bukti/penilaian membatalkan persetujuan yang terkait tanpa mengubah temuan lain.
8. Close tetap ditolak sampai seluruh temuan mempunyai SS berlaku dan surat Pernyataan Tuntas yang sesuai kondisi laporan.
9. Riwayat rekomendasi terarsip dan nominal keputusan lama tetap dapat ditelusuri.

## 6. Penerapan instalasi berjalan

Penerapan database pengembangan lokal sudah dicatat di atas. Untuk instalasi lain atau produksi, sebelum penerapan cadangkan database/berkas, periksa kembali kardinalitas aktif per temuan, tangani konflik melalui koreksi yang direview, lalu jalankan migration yang sesuai status instalasi. Setelah penerapan, periksa keberadaan indeks dan lakukan uji alur dengan data yang diizinkan. Catat hasil dan batas yang masih belum diverifikasi secara terpisah dari hasil database pengujian.
