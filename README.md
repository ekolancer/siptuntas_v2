# SIP-TUNTAS

Implementasi aplikasi pengawasan dan tindak lanjut audit berbasis Laravel 13, Vue, TypeScript, Inertia, dan PostgreSQL. Paket ini disiapkan untuk integrasi database serta pengujian penerimaan di komputer/server pengembangan Anda.

## Dokumentasi

- [Indeks dokumentasi](docs/README.md)
- [Panduan custom layout seluruh halaman](docs/panduan-custom-layout.md)

## Isi aplikasi

- Portal berita dan dokumen publik, terpisah dari ruang kerja pegawai.
- Master organisasi Eselon I/II, klasifikasi inspektorat, pegawai, foto, dan riwayat diklat/sertifikat.
- Akun berbasis pegawai; login email atau username, pemulihan password, TOTP dan recovery codes.
- Role/permission yang dapat diubah UI; satu penugasan cakupan aktif per akun.
- Scope global, unit diperiksa Eselon I, unit diperiksa Eselon II, dan inspektorat penanggung jawab.
- Laporan APIP/BPK/BPKP dengan banyak temuan independen, saran keuangan/nonkeuangan, dan inisialisasi BTL.
- Bukti berversi dengan banyak unggahan/tautan serta hubungan ke saran.
- Nilai pengajuan dan penilaian terpisah. Status/nilai resmi SS maupun BSS berasal dari penilaian Verifikator yang disetujui Admin. Nominal dihitung sebagai string desimal eksak.
- Finalisasi, koreksi, pengalihan inspektorat, penutupan laporan dan pembukaan kembali selektif, dengan versi serta riwayat.
- Dashboard, rekap nilai diakui/sisa, ekspor CSV privat melalui queue, dan pemeriksaan ulang akses saat unduh.
- Administrasi berita, dokumen, surat masuk/keluar, dan disposisi.
- Pengaturan situs/tema, SMTP terenkripsi, kewajiban TOTP, retensi, dan monitoring; audit aktivitas, ekspor audit, serta log operasional tersanitasi.

Role awal adalah konfigurasi seed. Kode tidak memberikan bypass berdasarkan nama Sysadmin/Admin. Hak finalisasi, close, dan reopen dapat dipindahkan melalui permission.

## 1. Prasyarat lokal

- PHP 8.3 atau versi yang memenuhi `composer.lock`, Composer 2.
- Ekstensi PHP: PDO, pdo_pgsql, pgsql, BCMath, mbstring, ctype, curl, DOM/XML, fileinfo, tokenizer, OpenSSL, Phar, session, dan ZIP. Aktifkan pdo_sqlite/sqlite3 bila menjalankan smoke test bawaan.
- PostgreSQL dengan database baru berencoding UTF-8. Buat akun database khusus aplikasi.
- Node.js 24 sesuai lingkungan build paket, atau versi yang memenuhi persyaratan dependency dalam lockfile; npm tersedia untuk `npm ci` dan build.
- Web server mengarah ke folder `public`; untuk pengembangan dapat memakai `php artisan serve`.

Arsip menyertakan source, lockfile, migration, seed, pengujian, dan asset frontend hasil build. `vendor` dan `node_modules` tidak disertakan; dependency dipasang dari lockfile. Database, kredensial, file bukti, dan sesi pengembangan tidak disertakan.

## 2. Instalasi

Ekstrak ZIP ke direktori baru, lalu buka terminal di folder `sip-tuntas-app`.

```bash
composer install
```

Salin `.env.example` menjadi `.env`. Pada PowerShell:

```powershell
Copy-Item .env.example .env
```

Pada macOS/Linux:

```bash
cp .env.example .env
```

Isi konfigurasi database yang sudah Anda buat:

```dotenv
APP_NAME=SIP-TUNTAS
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sip_tuntas
DB_USERNAME=sip_tuntas
DB_PASSWORD=isi_password_database_lokal
QUEUE_CONNECTION=database
SESSION_DRIVER=file
CACHE_STORE=file
SIP_TUNTAS_RETENTION_ENABLED=false
```

Sesudah konfigurasi:

```bash
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan sip-tuntas:bootstrap
php artisan serve
```

Perintah bootstrap meminta nama pegawai, email, username, dan password secara interaktif. Tidak ada password/akun bawaan. Bootstrap menolak membuat pengelola pertama lagi jika pengelola akses sudah tersedia. Jangan menjalankan migration baru ini pada database CodeIgniter lama.

`APP_KEY` harus disimpan dan dicadangkan. Menggantinya tanpa rencana migrasi menyebabkan secret TOTP/SMTP yang sudah terenkripsi tidak dapat dibaca.

## 3. Menyiapkan akun dan organisasi

1. Login memakai akun hasil bootstrap. Sysadmin diarahkan ke monitoring bila belum memiliki permission dashboard bisnis.
2. Verifikasi profil/unit sementara `SYSTEM-SETUP`. Tambahkan struktur organisasi riil, Eselon I/II, dan Inspektorat I/II/III sebagai Eselon II berklasifikasi inspektorat.
3. Tambahkan pegawai, lalu akun yang ditautkan ke pegawai. Pilih role serta satu scope aktif melalui aksi Akses.
4. Berikan role Admin untuk pencatatan dan validasi penilaian, PIC untuk bukti, Verifikator untuk penilaian, Sekretariat untuk close, dan IRTAMA untuk unggah Pernyataan Tuntas serta reopen. Scope diberikan terpisah sesuai mandat.
5. Untuk pengguna scope inspektorat, pilih `handling_inspectorate`. Untuk PIC unit diperiksa pilih `audited_eselon2`; cakupan Eselon I memakai `audited_eselon1`.
6. Jika mapping role diubah, berikan permission baca prasyarat tindakan. Contohnya finalisasi memerlukan `findings.view`, `evidence.view`, `reviews.view`, dan `finalizations.view` selain `findings.finalize`.

Akun baru tanpa penugasan akses aktif tetap masuk ke dashboard akun dengan keterangan bahwa peran dan cakupan perlu ditetapkan. Kondisi tersebut tidak mengaktifkan TOTP dan tidak memberikan akses laporan/temuan otomatis. Pengelola menetapkan penugasan melalui Akun pengguna → Akses dan mengonfirmasi password akun pengelola pada formulir tersebut. Setelah tersimpan, akun penerima perlu login kembali karena sesi lama dicabut.

Seed tidak menimpa mapping role yang sudah ada. Ini menjaga pencabutan permission yang dilakukan melalui UI agar tidak dibatalkan oleh seed ulang. Katalog permission berada di `config/sip-tuntas/permissions.json`.

Pengaturan teknis sensitif meminta konfirmasi password. Sysadmin tidak otomatis mempunyai hak baca/finalisasi data bisnis atau audit bisnis. Permission ini dapat diberikan secara eksplisit kepada role yang ditentukan organisasi.

## 4. Alur penggunaan

Buat laporan dengan sumber, tanggal, dan judul. Kombinasi sumber/tanggal/judul yang dinormalisasi harus unik. Satu laporan dapat berisi beberapa temuan dan setiap temuan wajib memiliki tepat satu saran aktif.

Untuk saran keuangan, alokasi nilai harus cocok dengan nilai acuan temuan. Input nominal memakai titik desimal tanpa pemisah ribuan, misalnya `100000000.00`. Saran nonkeuangan memakai nominal kosong. Nilai asli/BTL awal tetap tersimpan ketika acuan dikoreksi.

PIC mengirim nominal/deskripsi dan bukti untuk satu saran pada temuan terkait. Verifikator menilai kiriman terbaru dengan usulan SS/BSS, nilai keuangan, deskripsi wajib, serta arahan perbaikan saat BSS. Admin menyetujui penilaian tanpa input status atau nominal kedua, atau mengembalikannya ke Verifikator. BSS yang disetujui dikembalikan ke PIC untuk perbaikan bukti. SS keuangan harus memenuhi acuan; BSS menerima nilai nol sampai acuan. Sisa nol sendiri tidak membuat SS.

Revisi bukti atau review membatalkan penilaian aktif temuan terkait. Riwayat lama tetap tersedia. Setelah seluruh temuan mempunyai SS yang disetujui Admin dan berlaku, IRTAMA mengunggah PDF Pernyataan Tuntas. Sekretariat berpermission close dan cakupan seluruh laporan baru dapat menutupnya dengan alasan jika surat tersebut masih berlaku. Laporan tidak ditutup otomatis. Laporan tertutup mengunci perubahan bisnis. Reopen memerlukan permission, alasan, dan pilihan temuan terdampak; penilaian temuan lain dipertahankan.

Koreksi substansi dilakukan melalui aksi Koreksi. Pengalihan inspektorat menggunakan aksi terpisah dan tidak otomatis membatalkan penilaian. Arsip transaksi temuan/laporan tidak dibuka sebagai jalan untuk melewati syarat penyelesaian.

## 5. TOTP

Default kewajiban TOTP nonaktif dan akun baru belum mempunyai faktor aktif. Pengguna boleh mengaktifkannya melalui Keamanan Akun. Setelah scan QR, kode harus dikonfirmasi; pembuatan QR saja belum mengaktifkan faktor.

Sysadmin berpermission `security_policy.manage` dapat mengubah kebijakan menjadi wajib. Pada login berikutnya, pengguna yang belum terkonfirmasi dibatasi ke aktivasi/konfirmasi/logout sampai selesai. Mode wajib menolak penonaktifan TOTP mandiri. Mengembalikan kebijakan menjadi opsional tidak menghapus faktor yang sudah aktif.

Simpan recovery codes secara aman. Reset faktor oleh petugas membutuhkan verifikasi identitas di luar aplikasi dan alasan; aplikasi mencatat tindakan serta mencabut sesi terkait. Prosedur verifikasi identitas dan pemulihan pengelola terakhir harus ditetapkan organisasi sebelum produksi.

## 6. Worker, scheduler, ekspor, dan SMTP

Jalankan terminal tambahan untuk queue:

```bash
php artisan queue:work --tries=3 --timeout=120
```

Jalankan scheduler pengembangan:

```bash
php artisan schedule:work
```

Impor historis menerima 1–200 saran berbeda untuk satu ID temuan sumber pada laporan yang sama. Kolom identitas, unit, judul, dan uraian temuan harus konsisten antarbaris. Nilai acuan temuan merupakan total saran keuangan; status, nilai tindak lanjut, dan tautan bukti tetap terpisah per saran.

CSV memuat satu baris per saran aktif. Status dan nilai final dibaca dari pointer finalisasi serta versi konten saran, bukan pointer temuan. Surat Pernyataan Tuntas memakai fingerprint versi konten dan pointer kiriman, penilaian, serta finalisasi setiap saran aktif.

Ekspor masuk antrean, lalu tersedia di halaman Laporan. Perbarui status untuk mengambil hasil. Unduhan privat memeriksa ulang permission dan scope. Hasil ekspor kedaluwarsa setelah 24 jam sebagai nilai awal teknis. Job gagal dapat diperiksa dengan `php artisan queue:failed` dan dicoba ulang setelah penyebabnya diselesaikan.

SMTP dapat dikonfigurasi di Pengaturan Aplikasi. Password tersimpan terenkripsi dan tidak dikirim kembali sebagai nilai form. Tombol uji mengirim email hanya ketika operator mengeksekusinya dengan alamat penerima yang disetujui. Status transport menerima pesan tidak membuktikan email tiba di inbox.

`php artisan sip-tuntas:health` memeriksa dependensi dan menulis heartbeat scheduler. Worker menulis heartbeat saat loop berjalan. Dashboard menampilkan heartbeat yang belum tersedia atau sudah lama sebagai stale. Log operasional memakai JSON dan request_id, serta kanal stderr untuk kegagalan audit.

## 7. Frontend dan pengembangan

Asset build sudah disertakan. Untuk mengubah frontend:

```bash
npm ci
npm run dev
```

Untuk membangun ulang:

```bash
npm run types:check
npm run build
```

PHP harus tersedia pada PATH karena plugin Wayfinder menjalankan Artisan saat build. Font sistem dipakai sebagai fallback; build tidak membutuhkan pengunduhan font dari CDN.

## 8. Pengujian

Pengujian bawaan menggunakan SQLite in-memory untuk unit dan smoke test plumbing. Ini tidak membuktikan partial index, CHECK PostgreSQL, atau row lock/concurrency PostgreSQL.

```bash
php artisan test
```

Pengujian PostgreSQL disediakan terpisah. Buat database khusus yang namanya berakhir `_test`, misalnya `sip_tuntas_test`. Pastikan host/username/password pengujian benar. Suite ini menjalankan `migrate:fresh` pada database pengujian; jangan menunjuk data yang perlu dipertahankan.

```bash
php artisan test --configuration=phpunit.postgres.xml
```

Lihat [arsip verifikasi awal](docs/archive/verification-status-2026-10-28.md) untuk bukti historis dan batas pemeriksaan paket awal. Catatan tersebut bukan status pengujian versi terkini. Uji beban, backup/restore, review keamanan independen, dan UAT organisasi tetap harus dilakukan sebelum produksi.

## 9. Konfigurasi teknis awal

| Area                    | Nilai awal implementasi                                               |
| ----------------------- | --------------------------------------------------------------------- |
| ID database             | Bigint, sebagai penyesuaian teknis atas usulan UUID pada ERD          |
| Role/assignment         | Satu role pada satu assignment cakupan aktif; grant role modular      |
| Nominal                 | `numeric(24,2)`, string desimal eksak dan BCMath                      |
| Bukti                   | Maksimal 10 berkas, masing-masing 10 MiB, dan 20 tautan per pengajuan |
| Format bukti            | PDF, PNG/JPEG, DOCX, XLSX, CSV, TXT                                   |
| Foto pegawai            | PNG/JPEG, maksimal 5 MiB                                              |
| Sertifikat diklat       | PDF, maksimal 10 MiB                                                  |
| Lampiran konten/surat   | PDF/DOC/DOCX/XLS/XLSX/PNG/JPEG, maksimal 10 MiB                       |
| Retensi audit           | 365 hari; batas konfigurasi 30–3650 hari                              |
| Retensi log operasional | 30 hari; batas konfigurasi 7–3650 hari                                |
| Heartbeat stale         | Lima menit                                                            |
| Retensi otomatis        | Nonaktif sampai operator mengaktifkan konfigurasi maintenance         |

Sesuaikan `upload_max_filesize`, `post_max_size`, dan batas reverse proxy dengan total unggahan, bukan hanya ukuran per berkas. Sepuluh berkas 10 MiB membutuhkan batas total lebih dari 100 MiB termasuk overhead request.

Status berkas `validated` berarti validasi tipe/ukuran pada aplikasi, bukan hasil antivirus. Integrasi pemindai malware, pengumpul log eksternal, peringatan keluar aplikasi, dan target infrastruktur/backup memerlukan konfigurasi/integrasi lokal tersendiri. Tampilan log internal dibatasi kejadian terbaru; arsip dan pengumpulan log jangka panjang dikelola operator.

Retensi memakai dry-run secara default:

```bash
php artisan sip-tuntas:retention
```

Proses pemeliharaan berwenang dapat mengaktifkan `SIP_TUNTAS_RETENTION_ENABLED=true` sebelum `sip-tuntas:retention --execute`. Proses mengarsipkan audit menjadi gzip dengan checksum sebelum menghapus baris yang telah diarsipkan. Hak DELETE audit untuk akun aplikasi harian sebaiknya ditolak pada deployment; jalankan retensi memakai kredensial maintenance terpisah. Arsip perlu dicadangkan bersama DB/berkas/kunci enkripsi.

## 10. Sebelum produksi

Set `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, cookie/session yang sesuai proxy, akun DB dengan hak minimum, serta backup teruji. Jalankan migration yang direview, bukan `migrate:fresh`. Verifikasi master organisasi, seluruh mapping role/scope, nilai acuan, alur TOTP/recovery, worker, scheduler, dan prosedur pemulihan.

Dokumen rancangan sumber disertakan di `docs/rancangan`. Referensi awal adalah SIP-TUNTAS; data riil harus diinput ulang. Starter berasal dari proyek resmi [Laravel Vue Starter Kit](https://github.com/laravel/vue-starter-kit).

## Koreksi nama aplikasi

Nama resmi aplikasi adalah **SIP-TUNTAS**. Command operasional sekarang memakai
`php artisan sip-tuntas:bootstrap`, `php artisan sip-tuntas:health`, dan
`php artisan sip-tuntas:retention`. Perbarui pemanggilan command pada cron atau
skrip deployment yang dibuat sebelumnya. Variabel lingkungan memakai prefix
`SIP_TUNTAS_`, termasuk `SIP_TUNTAS_BOOTSTRAP_PASSWORD` dan
`SIP_TUNTAS_RETENTION_ENABLED`; konfigurasi aplikasi berada di `config/sip-tuntas.php`.

Pada instalasi yang sudah berjalan, gunakan `APP_NAME=SIP-TUNTAS` dan jalankan
`php artisan config:clear`, lalu mulai ulang worker melalui proses deployment.
Nama database dan username database yang sudah ada tetap dapat digunakan;
contoh konfigurasi baru tidak mengharuskan penggantian database.
Jika nama lama telah disimpan melalui pengaturan platform, ubah nama situs dan
nama pengirim SMTP menjadi SIP-TUNTAS melalui pengaturan tersebut.
Nama file migration schema awal dipertahankan untuk menjaga riwayat migration.

## Komponen antarmuka

Panduan instalasi server dev, worker, scheduler, dan pembaruan tersedia di
[Panduan deployment server dev](docs/deployment-dev.md).

Dokumentasi proses bisnis tersedia di [indeks rancangan](docs/rancangan/README.md),
termasuk [flowchart temuan APIP](docs/rancangan/05-flowchart-temuan-apip.md)
dan [rencana perbaikan alur](docs/rancangan/06-rencana-perbaikan-alur-temuan.md).

Panduan komponen bersama dan cakupan migrasi antarmuka tersedia di
[docs/design-system.md](docs/design-system.md). Gunakan komponen domain tersebut
untuk menjaga konsistensi tombol, field, dialog, tabel, panel, dan statistik.
