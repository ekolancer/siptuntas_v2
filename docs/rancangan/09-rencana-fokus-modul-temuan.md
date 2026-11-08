# Rencana pemfokusan SIP-TUNTAS pada temuan dan tindak lanjut

> **Jenis dokumen:** Rencana perubahan cakupan dan implementasi
>
> **Status:** Implementasi kode/UI dan migration tersedia; database aplikasi belum dimigrasikan
>
> **Tanggal:** 6 November 2026, Asia/Jakarta
>
> **Pemilik:** [TBD: penanggung jawab aplikasi dan pemilik data]
>
> **Dokumen terkait:** [Flowchart temuan](05-flowchart-temuan-apip.md), [Aturan satu saran per temuan](08-single-recommendation.md), [Indeks dokumentasi](../README.md)

## 1. Tujuan dan keputusan cakupan

SIP-TUNTAS difokuskan pada pencatatan laporan pemeriksaan, penyelesaian temuan, dan tindak lanjut. Berita, Dokumen publik, Persuratan, Disposisi surat, dan portal publik konten dikeluarkan dari aplikasi sampai ke kode, endpoint, permission, dan schema khususnya.

| Dipertahankan                                                            | Dikeluarkan                                                                      |
| ------------------------------------------------------------------------ | -------------------------------------------------------------------------------- |
| Laporan APIP/BPK/BPKP, temuan, satu saran aktif per temuan               | Berita dan publikasinya                                                          |
| Pengajuan bukti, penilaian Verifikator, validasi Admin, pengembalian     | Modul Dokumen publik/privat mandiri                                              |
| Pernyataan Tuntas, close/reopen, riwayat                                 | Surat masuk/keluar dan ekspor persuratan                                         |
| Dashboard, analitik, ekspor laporan, notifikasi tindak lanjut            | Disposisi surat                                                                  |
| Organisasi, pegawai, akun, role, assignment                              | Portal publik berita/dokumen dan modul diklat                                  |
| Audit aktivitas, keamanan akun/TOTP, pengaturan dan monitoring pendukung | Permission serta role khusus pengelolaan konten yang tidak lagi mempunyai fungsi |

Bukti tindak lanjut dan surat Pernyataan Tuntas tetap merupakan bagian inti aplikasi. Foto pegawai dan hasil ekspor laporan juga tetap dipertahankan. Diklat bukan bagian dari SIP-TUNTAS dan dihapus bersama tabel serta permission-nya.

Halaman `/` menjadi pintu masuk ke `/login`; middleware autentikasi yang mengarahkan pengguna yang sudah masuk ke tujuan sesuai status sesi/akses. Nama route `home` tetap tersedia untuk kompatibilitas. Akun tanpa assignment mengikuti dashboard akun yang sudah diterapkan. Pengaturan TOTP tetap mengikuti kebijakan yang berlaku.

## 2. Peta ketergantungan yang diverifikasi

| Area              | Bukti kode saat penyusunan                                                                                                                                                          | Implikasi pekerjaan                                                                                                                                    |
| ----------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Endpoint konten   | [routes/web.php](../../routes/web.php) memuat `/konten`, `/konten-publik`, `/persuratan/ekspor`, unduhan dokumen publik, `/berkas/{asset}`, dan `/aset/{asset}/unduh`               | Periksa pemakaian kedua jalur unduhan aset sebelum melepas route; route lama konten akhirnya tidak dapat digunakan.                                    |
| Controller konten | [ContentController](../../app/Http/Controllers/ContentController.php), [PublicPortalController](../../app/Http/Controllers/PublicPortalController.php)                              | Fungsi unduh foto pegawai dipindahkan; sertifikat diklat tidak lagi menjadi aset aplikasi.                                                              |
| Berkas bersama    | `ContentController::download()` juga melayani foto pegawai; `file_assets` juga direferensikan bukti, Pernyataan Tuntas, dan ekspor                                             | Buat endpoint unduhan pendukung dengan pemeriksaan akses setara. Jangan menghapus tabel `file_assets` atau membersihkan seluruh direktori penyimpanan. |
| Schema khusus     | [Migration schema awal](../../database/migrations/2026_10_27_000001_create_sidilan_schema.php): `news_articles`, `documents`, `correspondence_items`, `correspondence_dispositions` | Hapus melalui migration tambahan setelah arsip terverifikasi; urutan disposisi sebelum surat karena foreign key.                                       |
| UI                | `Welcome.vue`, `pages/Public/`, `PublicLayout.vue`, `AppSidebar.vue`, `CommandPalette.vue`, `pages/Admin/Index.vue`, layout login/auth                                              | Bersihkan menu, pencarian perintah, formulir konten generik, tombol kembali ke portal, layout, serta CSS khusus yang tidak lagi dipakai.               |
| Permission        | [Katalog permission](../../config/sip-tuntas/permissions.json): `news.*`, `documents.*`, `correspondence.*`, role `content_manager`                                                 | Bersihkan seed dan instalasi berjalan; pertahankan akun serta riwayat assignment, jangan memberi role pengganti otomatis.                              |
| Audit             | `resources/js/lib/auditPresentation.ts`, filter audit pada `Admin/Index.vue`                                                                                                        | Kejadian historis tetap dapat dibaca; label historis boleh dipertahankan walaupun menu transaksi dihapus.                                              |
| Pengujian         | `AdministrationSmokeTest` masih menguji publikasi berita; suite workflow/surat menguji aset inti terpisah                                                                           | Pisahkan pengujian konten yang dihapus dari pengujian pengaturan dan akses yang tetap diperlukan.                                                      |

Inventaris kode ini berasal dari pembacaan source. Jumlah data pada database instalasi dan pemakaian role belum berhasil diperiksa dari workspace ini; kebutuhan retensi juga menunggu pemilik data.

## 3. Urutan task dan hasil yang harus tersedia

Status task diperbarui setelah perubahan aplikasi. Penghapusan fisik data lama tidak dijalankan; migration menolak tabel nonkosong kecuali arsip dan pemulihan telah diverifikasi operator serta konfirmasi deployment diaktifkan.

### F-01 — Inventaris data dan tetapkan arsip

- [x] Catat baseline route/schema dan ketergantungan kode. Inventaris jumlah data/assignment pada instalasi tidak dapat diperiksa di sandbox ini; migration akan menghapus tabel modul tanpa gerbang konfirmasi.
- [ ] Susun daftar referensi aset inti dan konten, termasuk jika satu aset atau storage key dipakai lebih dari satu record/modul.
- [ ] Tentukan kebutuhan arsip bersama pemilik data: format, lokasi privat, masa simpan, dan pengguna yang boleh mengaksesnya. Belum ada masa simpan yang diasumsikan.
- [ ] Siapkan arsip data relasional dan berkas beserta manifest ID, relasi, ukuran, dan checksum; uji pembacaannya serta pemulihan pada database terpisah.
- [ ] Catat pengguna yang hanya memiliki role Pengelola Konten untuk penanganan akses. Belum dilakukan karena inventaris database instalasi belum tersedia. Role pengganti harus ditetapkan berdasarkan mandat organisasi.

**Hasil:** inventaris dan arsip yang dapat diperiksa. Tidak ada penghapusan data pada tahap inventaris. Jika tabel khusus kosong, tetap catat bukti kekosongannya dan periksa aset/assignment sebelum migrasi.

### F-02 — Pisahkan unduhan pendukung dari modul konten

Dependensi: F-01.

- [x] Pindahkan unduhan foto pegawai ke `SupportAssetController`; pertahankan permission, scope, status berkas, dan audit.
- [x] Pertahankan URL unduhan aset di bawah autentikasi pada `/berkas/{asset}`; endpoint publik lama telah dihapus.
- [x] Uji regresi workflow laporan, bukti, surat, ekspor dan migrasi. Unduhan foto/sertifikat belum diuji melalui browser; aksesnya tetap diperiksa pada endpoint privat.

**Hasil:** fungsi berkas inti tidak lagi bergantung pada `ContentController` atau tabel konten.

### F-03 — Hapus modul dari navigasi, halaman, dan endpoint

Dependensi: F-02.

- [x] Ubah `/` menjadi redirect `/login`; pertahankan route bernama `home`.
- [x] Hapus route CRUD, publikasi, halaman publik, dan ekspor modul; URL langsung tidak lagi terdaftar.
- [x] Hapus controller konten/portal, halaman Welcome/Public, dan layout publik.
- [x] Bersihkan sidebar, Command Palette, variasi form konten pada Admin generik, serta tautan portal autentikasi.
- [x] Hapus CSS khusus portal dan regenerasi Wayfinder.

**Hasil:** aplikasi hanya menawarkan fitur inti dan pendukung yang dipertahankan; URL khusus modul yang dihapus tidak aktif.

### F-04 — Rapikan role dan permission instalasi baru/lama

Dependensi: F-01; terintegrasi dengan F-03.

- [x] Hapus permission modul dari katalog seed. Migration mencabut grant aktif dan permission custom berdasarkan kode/module.
- [x] Hapus role `content_manager` dari seed. Migration menonaktifkan role tersebut dan mencabut assignment aktifnya, sambil mempertahankan baris historis.
- [x] Role custom yang hanya mempunyai grant konten dinonaktifkan; role gabungan tetap aktif. Migration menghentikan perubahan jika grant pengelola akses terakhir berisiko hilang.
- [x] Role custom dievaluasi berdasarkan grant aktif, bukan nama; migration hanya menonaktifkan role yang seluruh grant-nya masuk modul konten.
- [x] Migration mempertahankan akun/riwayat dan menghentikan pencabutan permission jika menghapus grant pengelola akses aktif terakhir.

**Hasil:** tidak ada permission aktif untuk menjalankan modul lama, dan riwayat akses masih dapat ditelusuri.

### F-05 — Hapus schema khusus dan bersihkan aset secara terkendali

Dependensi: F-01 sampai F-04; arsip/pemulihan sudah diverifikasi dan tidak ada writer aplikasi versi lama yang masih aktif.

- [x] Tambahkan migration baru; migration awal tetap utuh.
- [x] Migration menghapus empat tabel modul tanpa flag konfirmasi; penghapusan data konten perlu diterima sebelum menjalankannya.
- [x] Migration menghapus `correspondence_dispositions`, `correspondence_items`, `documents`, dan `news_articles` sesuai urutan foreign key ketika gerbang diizinkan.
- [ ] Gunakan manifest aset dari F-01. Pisahkan pembersihan record/aset dan penghapusan berkas fisik dari migration schema karena operasi filesystem tidak mengikuti rollback transaksi database.
- [ ] Pembersihan aset mempunyai mode pratinjau. Hanya aset milik modul yang dihapus dan tidak direferensikan modul lain yang boleh dibersihkan setelah arsipnya terverifikasi.
- [x] `file_assets`, tabel pegawai, workflow, surat Pernyataan Tuntas, ekspor, audit, serta notifikasi inti tidak dihapus migration.
- [x] Hapus tabel `employee_trainings` beserta datanya dan permission diklat melalui migration `2026_11_07_000001_remove_training_module`.
- [x] Test migration memverifikasi penghapusan tabel modul, perlindungan role pengelola akses, serta keberlangsungan tabel aset inti; `down()` migration tidak mengklaim dapat memulihkan data.

**Hasil:** schema akhir tidak memuat keempat tabel khusus; aset inti dan seluruh relasinya tetap utuh. Berkas arsip berada di luar jalur publik aplikasi.

### F-06 — Validasi integrasi, dokumentasi, dan penerapan

Dependensi: F-02 sampai F-05.

- [x] Jalankan smoke fitur pada fixture sintetis serta migration dengan data kosong/berisi.
- [ ] Perbarui README, scope kebutuhan, ERD/kamus data, matriks akses, panduan layout, serta panduan pengguna/deployment. Dokumen desain lama masih memuat rancangan modul terdahulu.
- [x] Jalankan smoke suite, PHPStan pada controller/migration baru, Pint terarah, TypeScript, dan build.
- [x] Check TypeScript mengisolasi error yang tersisa pada 12 helper Fortify `.form` yang tidak terkait; build, PHPStan terarah, Pint terarah, dan smoke suite lulus.
- [ ] Buat manifest arsip dan bukti pemulihan pada lingkungan pemilik data; belum dapat dibuat dari workspace ini.

**Hasil:** perubahan siap diperiksa dengan bukti pengujian; status implementasi dan penghapusan data dilaporkan terpisah.

## 4. Kriteria penerimaan

| ID    | Skenario                                                                | Hasil wajib                                                                                                                                                                    |
| ----- | ----------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| FT-01 | Tamu/pengguna login membuka `/`; login dan logout                       | `/` ke login; middleware sesi mengatur tujuan pengguna login; tidak ada loop atau tautan portal rusak.                                                                         |
| FT-02 | Sidebar, pencarian perintah, halaman Admin, dan URL langsung modul lama | Menu/form konten tidak tersedia dan endpoint CRUD/publikasi/ekspor/unduh konten tidak berfungsi, termasuk bagi role global.                                                    |
| FT-03 | Buat laporan dengan dua temuan                                          | Setiap temuan tepat satu saran aktif; keduanya dapat diproses independen.                                                                                                      |
| FT-04 | PIC → Verifikator → Admin, kedua jalur pengembalian, revisi             | Status, nominal, bukti, versi, dan pembatalan tetap sesuai flowchart; tidak ada data inti yang hilang.                                                                         |
| FT-05 | Seluruh temuan SS, unggah Pernyataan Tuntas, close/reopen               | Surat tetap privat; close memerlukan surat berlaku; reopen membatalkan surat dan penilaian temuan terpilih sesuai aturan.                                                      |
| FT-06 | Unduh bukti, surat, ekspor, dan foto pegawai                              | Berhasil untuk pengguna berizin; pengguna tanpa permission/scope ditolak; tidak ada ketergantungan pada tabel konten yang sudah dihapus.                                       |
| FT-07 | Aset direferensikan konten dan modul yang dipertahankan                 | Aset/berkas tersebut tidak dihapus; pratinjau menjelaskan alasan dipertahankan.                                                                                                |
| FT-08 | Upgrade berisi konten dan assignment Pengelola Konten                   | Arsip diverifikasi lebih dulu; akun/riwayat tetap ada; tidak memperoleh hak pengganti otomatis; role custom yang masih mempunyai fungsi inti ditangani berdasarkan inventaris. |
| FT-09 | Migrasi pada data berisi tanpa bukti arsip                              | Penghapusan diblokir dengan alasan yang jelas; tidak terjadi penghapusan sebagian tanpa pelaporan.                                                                             |
| FT-10 | Instalasi baru dan seed ulang                                           | Empat tabel khusus akhirnya tidak tersedia; katalog/grant konten tidak muncul kembali; role dan akses inti tetap berfungsi.                                                    |
| FT-11 | Baca audit historis dan notifikasi tindak lanjut                        | Tetap dapat digunakan tanpa query ke tabel konten yang sudah hilang; label kejadian lama dapat dibaca.                                                                         |
| FT-12 | Pemulihan rilis/data pada lingkungan terpisah                           | Kode, database, berkas, dan akses dapat dipulihkan secara konsisten menggunakan cadangan; hasilnya dicatat, bukan diasumsikan dari rollback schema.                            |

### Hasil implementasi dan validasi

- Route `/` mengarah ke `/login`; endpoint konten/publikasi/persuratan sudah dilepas. Menu sidebar dan Command Palette hanya menawarkan fitur inti/pendukung.
- Unduhan foto pegawai memakai endpoint privat yang memeriksa role, scope unit, status berkas, dan audit. `file_assets` serta tabel bukti/surat/ekspor tetap dipertahankan.
- Migration schema belum dijalankan terhadap instalasi aplikasi. Saat dijalankan, migration langsung menghapus empat tabel khusus beserta baris di dalamnya. Data/file lampiran fisik tidak dibersihkan oleh migration; tabel aset bersama tetap dipertahankan.
- Smoke test terbaru: 36 test lulus, 486 assertion. `npm run build`, PHPStan terarah dan Pint terarah lulus. `npm run types:check` masih gagal pada 12 penggunaan Wayfinder `.form` route Fortify yang tidak terkait pekerjaan ini.
- Jumlah data pada database lokal tidak diketahui; akses inventaris DB tidak berhasil dalam sandbox. Data lama belum dihapus.

## 5. Batas dan keputusan sebelum penghapusan fisik

Migration penghapusan schema dan perubahan kode sudah ditambahkan, tetapi migration belum dijalankan pada database aplikasi dan tidak ada berkas data yang dihapus. Sebelum penghapusan fisik pada instalasi berisi data, arsip, lokasi, retensi, serta bukti pemulihan harus tersedia dari pemilik data. Rencana ini tidak menyatakan data konten saat ini kosong atau aman dihapus.

Durasi kalender dan tanggal rilis belum ditetapkan. Urutan rollout tetap F-01 → F-02 → F-03/F-04 → F-05 → F-06. F-01 tetap mencatat inventaris dan keputusan arsip; migration tidak lagi memaksa flag konfirmasi.
