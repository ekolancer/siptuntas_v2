# Implementasi dan validasi alur temuan v2

> **Jenis dokumen:** Catatan implementasi, migrasi, dan validasi
>
> **Status:** Kode diterapkan dan diperiksa pada lingkungan pengujian; bukan deployment produksi
>
> **Pemilik:** [TBD: penanggung jawab aplikasi]
>
> **Tanggal:** 1 November 2026, Asia/Jakarta
>
> **Dokumen terkait:** [Flowchart v2](05-flowchart-temuan-apip.md), [Rencana perbaikan](06-rencana-perbaikan-alur-temuan.md)

## 1. Perilaku yang diterapkan

- Label peran Auditor menjadi **Verifikator**; kode internal `auditor` dipertahankan agar assignment lama tidak perlu dipindah.
- Verifikator mengisi SS/BSS, nilai hanya untuk keuangan, deskripsi wajib, serta arahan wajib saat BSS. SS keuangan wajib memenuhi acuan; BSS menerima nilai nol sampai acuan.
- Admin menyetujui penilaian terbaru tanpa status atau nominal kedua. Server menyalin status dan nilai Verifikator ke rekaman persetujuan resmi.
- Penilaian yang tidak sesuai bukti dikembalikan ke Verifikator dengan alasan dan rekomendasi terdampak. Bukti yang sudah ada tidak diganti oleh aksi ini.
- BSS yang sesuai bukti disetujui dan dikembalikan ke PIC dalam satu transaksi. Seluruh rekomendasi BSS otomatis menjadi target perbaikan. Verifikasi ulang menunggu bukti baru dari PIC.
- Daftar temuan memiliki satu kolom **Status Rekomendasi**. Tahap proses ditampilkan terpisah dari keputusan resmi.
- IRTAMA berizin mengunggah PDF Pernyataan Tuntas maksimal 10 MiB setelah seluruh temuan memiliki SS yang berlaku. Berkas bersifat privat dan akses unduh memerlukan permission serta cakupan seluruh laporan.
- Close memerlukan seluruh SS, surat berlaku, permission, scope, alasan, dan versi laporan yang benar. Surat terikat pada fingerprint kondisi penyelesaian; revisi yang membatalkan penilaian, penambahan temuan, koreksi laporan, dan reopen membuat surat lama tidak berlaku.
- Reopen mempertahankan penilaian temuan yang tidak terdampak. Surat baru tetap wajib sebelum close berikutnya. Pengalihan inspektorat saja mempertahankan penilaian dan surat.

## 2. Perubahan data dan kontrak

Migration tambahan:

| Migration                                                     | Penambahan/perubahan                                                                                                                          |
| ------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| `2026_11_01_000001_add_verification_workflow`                 | `findings.workflow_stage`, `review_items.improvement_guidance`, tabel riwayat `finding_returns`; memetakan tahap dari pointer penilaian lama. |
| `2026_11_01_000002_create_completion_statements`              | `completion_statements`: laporan, aset surat, fingerprint penyelesaian, pengunggah/waktu, dan waktu invalidasi.                               |
| `2026_11_01_000003_update_verifier_and_statement_permissions` | Mengubah label default Auditor; menambah permission surat dan grant baru pada role awal tanpa menimpa grant lama.                             |

Keputusan historis tetap berada di `finalization_batches`/`finalization_items`. Persetujuan baru menggunakan struktur ini dengan `amount_source=review` untuk nilai keuangan. Nilai final BSS lama yang berbeda dari review tidak ditulis ulang. Tidak dibuat arahan perbaikan atau surat fiktif untuk data lama.

| Aksi                            | Endpoint dan kontrak penting                                                                                                            |
| ------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Verifikasi                      | `POST /findings/{id}/review`; item mencakup `recommended_status`, `reviewed_amount`, `review_description`, `improvement_guidance`.      |
| Persetujuan SS                  | `POST /findings/{id}/finalize`; `action=approve`; tidak menerima item status/nominal Admin.                                             |
| Persetujuan BSS dan kembali PIC | Endpoint finalize dengan `action=return_pic`, `reason`, dan seluruh ID rekomendasi BSS.                                                 |
| Kembali Verifikator             | `POST /findings/{id}/return-to-verifier`; alasan dan ID rekomendasi terdampak wajib.                                                    |
| Surat                           | `POST /reports/{id}/statement`; `statement` berupa PDF dan `lock_version`; unduh lewat `/reports/{id}/statements/{statement}/download`. |

Aksi penilaian/persetujuan membawa token versi temuan/substansi dan identitas pengajuan/penilaian yang berlaku. Controller dan service menolak penilaian lama, aksi berulang yang sudah selesai, serta request di luar permission/scope. Aksi surat/close dan mutasi temuan mengambil lock laporan terlebih dahulu agar kondisi penyelesaian tidak berubah di tengah transaksi.

## 3. Bukti pengujian

Hasil aktual perintah akhir dicatat setelah integrasi. Pengujian memakai fixture sintetis; database utama tidak dimigrasikan.

| Pemeriksaan                                                                    | Hasil                                                                                                                                                                                                                                                                                          |
| ------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Suite aplikasi `php artisan test --compact`                                    | 86 tes: 70 lulus, 16 skip, 524 assertions, exit 0. Skip berasal dari fitur Fortify yang tidak aktif pada konfigurasi pengujian.                                                                                                                                                                |
| PostgreSQL `vendor/bin/phpunit --configuration phpunit.postgres.xml`           | 15 tes lulus, 72 assertions, exit 0. Termasuk workflow, administrasi, constraint assignment, dan uji penguncian dua koneksi.                                                                                                                                                                   |
| PHPStan `vendor/bin/phpstan analyse --debug --memory-limit=512M --no-progress` | Lulus, nol error. Mode debug menjalankan pemeriksaan tanpa worker TCP lokal yang dibatasi sandbox.                                                                                                                                                                                             |
| TypeScript `npm run types:check`                                               | Lulus.                                                                                                                                                                                                                                                                                         |
| Build `npm run build`                                                          | Lulus.                                                                                                                                                                                                                                                                                         |
| Pint pada seluruh PHP yang diubah                                              | Lulus.                                                                                                                                                                                                                                                                                         |
| Format/diff                                                                    | `git diff --check` lulus. Formatter/lint kedelapan berkas frontend perubahan lulus. `npm run check` untuk seluruh repo masih gagal pada enam berkas yang tidak diubah dalam pekerjaan ini: `app.ts`, `AppSidebar.vue`, `NavMain.vue`, `FileUpload.vue`, `FormInput.vue`, dan `FormSelect.vue`. |

Cakupan utama:

| Kriteria rencana                                 | Bukti                                                                                                                                                                                                                         |
| ------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| AP-01, AP-15: migrasi dan data lama              | `WorkflowMigrationTest`: label/assignment/grant lama, nilai BSS historis 75 dibanding review 80, seed ulang, laporan tertutup lama tanpa surat fiktif.                                                                        |
| AP-02 sampai AP-08: penilaian dan pengembalian   | `VerificationApprovalTest`: validasi wajib, SS kurang dari acuan, larangan keputusan kedua, kedua tujuan, target BSS, rekomendasi campuran, versi stale, duplikasi aksi, serta permission/scope.                              |
| AP-09 sampai AP-12 dan AP-14: surat/close/reopen | `CompletionStatementTest` dan `WorkflowSmokeTest`: kelayakan, format PDF, scope, surat kosong/stale/hilang, pergantian surat, close/reopen, dan pengalihan yang mempertahankan keberlakuan.                                   |
| AP-13: concurrency                               | `WorkflowConcurrencyTest`: koneksi lain menahan lock laporan; persetujuan, revisi bukti, upload surat, dan close gagal bersih dengan timeout lock lalu berhasil setelah lock dilepas. Tidak ada duplikasi surat/berkas/event. |
| AP-16: konsistensi lintas tampilan/sumber        | `VerificationApprovalTest`: detail temuan/laporan, dashboard, dan CSV menampilkan status/nilai aktif yang sama; bukti baru menghapus pengakuan aktif. Fixture mencakup APIP, BPK, dan BPKP.                                   |

Uji concurrency menggunakan schema acak yang dibuang setelah pengujian pada database berakhiran `_test`. Ini membuktikan batas penguncian dengan dua koneksi, bukan uji beban banyak pengguna.

## 4. Uji browser

Dilakukan pada server lokal dengan SQLite terpisah `/tmp/siptuntas-flow-ui.sqlite`, akun dan laporan sintetis:

1. PIC mengirim bukti tautan; tahap menjadi Menunggu Verifikator.
2. Verifikator mengajukan BSS dengan deskripsi dan arahan.
3. Admin mengembalikan ke Verifikator; bukti tetap sama dan alasan tampil.
4. Verifikator memperbaiki penilaian; Admin menyetujui BSS dan mengembalikan ke PIC.
5. PIC mengirim bukti revisi; status menjadi BTL dan penilaian aktif lama dibatalkan.
6. Verifikator mengusulkan SS; Admin menyetujui tanpa input status/nominal kedua.
7. Semua SS tanpa surat: tombol close nonaktif.
8. Setelah surat dimasukkan melalui service aplikasi, surat tampil berlaku dan close berhasil melalui dialog browser.
9. Reopen melalui browser: temuan terpilih BTL, surat lama menjadi riwayat, dan close kembali nonaktif.

Uji browser menemukan dan memperbaiki validasi yang semula menolak persetujuan SS saat frontend mengirim `recommendation_ids=[]`. Kasus payload tersebut sekarang masuk tes regresi. Alasan dialog lifecycle juga dikosongkan ketika membuka tindakan baru agar alasan penutupan tidak otomatis terbawa ke reopen.

**Batas bukti:** pemilih berkas browser terintegrasi tidak menghasilkan event file chooser dan aplikasi native pemilik dialog tidak diizinkan alat otomasi. Karena itu klik-pilih-upload PDF melalui UI belum terverifikasi; endpoint unggah, validasi, penyimpanan privat, dan akses unduh sudah diuji melalui HTTP. Pengujian browser memakai satu akun sintetis dengan gabungan izin untuk menguji alur, sedangkan pembatasan hak diuji secara terpisah oleh feature tests.

Browser juga mencatat peringatan hydration pada sidebar/ikon responsif, di luar komponen workflow yang diubah. Alur sampai close/reopen tetap berfungsi; peringatan shell ini belum diperbaiki dalam cakupan perubahan alur.

## 5. Status rencana dan penerapan instalasi

| Tahap | Status aktual                                                                                                                  |
| ----- | ------------------------------------------------------------------------------------------------------------------------------ |
| T-01  | Flowchart/kontrak baru menjadi acuan; dokumen awal diberi penanda historis. Schema tambahan dan endpoint dijelaskan di sini.   |
| T-02  | Migration tambahan dan pelestarian data lama diuji. Pencadangan/pemulihan database instalasi utama belum dijalankan.           |
| T-03  | Label, katalog permission, grant baru, dan kompatibilitas assignment diterapkan serta diuji.                                   |
| T-04  | Penilaian dan persetujuan server diterapkan serta diuji.                                                                       |
| T-05  | Kedua pengembalian diterapkan serta diuji HTTP dan browser.                                                                    |
| T-06  | Surat, fingerprint, akses, dan gerbang close/reopen diterapkan serta diuji.                                                    |
| T-07  | Form dan tampilan diterapkan; TypeScript/build lulus. Klik pemilih PDF masih memiliki batas alat uji seperti di atas.          |
| T-08  | Tes otomatis, concurrency, static checks, dan siklus browser selesai. UAT organisasi serta penerapan produksi belum dilakukan. |

Pada instalasi utama, cadangkan database, berkas privat, dan kunci aplikasi sebelum migration. Jalankan migration tambahan tanpa menghapus schema/data:

```bash
php artisan migrate
php artisan queue:restart
```

Asset frontend sudah dibangun pada workspace. Jika paket deployment tidak menyertakan asset hasil build, jalankan `npm run build` pada tahap build deployment. Tinjau role custom: migration memberikan permission surat pada role awal; role custom memerlukan mapping sesuai mandat organisasi. Kode internal role tidak harus diganti menjadi `verifikator`.

Jangan menjalankan `migrate:fresh` pada instalasi utama. Untuk pemulihan rilis, gunakan cadangan terverifikasi bersama kode/asset yang sesuai; rollback permission migration sengaja tidak menghapus grant/label agar keputusan akses setelah deployment tidak terhapus. Latihan pemulihan instalasi utama belum menjadi bukti pengujian pada pekerjaan ini.
