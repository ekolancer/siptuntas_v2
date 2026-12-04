# Panduan deployment dev SIP-TUNTAS

Panduan ini merangkum konfigurasi yang ada di repository untuk Linux, Nginx, PHP-FPM, dan PostgreSQL. Sesuaikan path, domain, user layanan, dan versi binary dengan host. Dokumen ini bukan bukti bahwa deployment, backup, atau restore telah diuji.

## Persyaratan dan sumber konfigurasi

- PHP `^8.3` dan ekstensi yang dibutuhkan `composer.lock`; Composer 2.
- Node.js 22 (versi CI) dan npm; gunakan `package-lock.json` melalui `npm ci`.
- PostgreSQL; `.env.example` menetapkan `DB_CONNECTION=pgsql`.
- Nginx/PHP-FPM, HTTPS, dan pengelola proses seperti Supervisor atau systemd.
- Pengguna deployment dan layanan harus memiliki akses minimum yang diperlukan ke source, `.env`, `storage`, dan `bootstrap/cache`.

CI saat ini menggunakan PHP 8.3/Node 22 dan menjalankan `composer setup`, lalu `composer ci:check`. CI tidak menguji provisioning host, PostgreSQL produksi, HTTPS, worker, atau backup/restore. `composer setup` menjalankan migration; jangan gunakan sebagai langkah setup deployment.

## Instalasi baru

Siapkan host dan database kosong secara terpisah terlebih dahulu. Jalankan sebagai pengguna deployment:

```bash
git clone <URL_REPOSITORY> /var/www/siptuntas
cd /var/www/siptuntas
git checkout <BRANCH_DEV>
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
cp .env.example .env
```

Edit `.env` secara langsung; setidaknya konfigurasi `APP_ENV=production` (atau environment staging yang sesuai), `APP_DEBUG=false`, URL HTTPS, zona waktu `Asia/Jakarta`, kredensial PostgreSQL unik, `MAIL_*` sesuai provider, dan:

```dotenv
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=file
FILESYSTEM_DISK=local
SIP_TUNTAS_RETENTION_ENABLED=false
```

`.env.example` adalah template lokal: `APP_DEBUG=true`, `LOG_LEVEL=debug`, `MAIL_MAILER=log`, dan `SESSION_SECURE_COOKIE` tidak diatur. Jangan salin nilai lokal tersebut tanpa meninjau konfigurasi server. Jangan commit `.env`/secret. Gunakan HTTPS saat mengaktifkan secure cookie. Simpan `APP_KEY` secara aman; backup key bersama data terenkripsi. Jangan jalankan `key:generate` lagi pada instalasi yang sudah memiliki data terenkripsi.

Inisialisasi hanya pada database baru yang telah dipastikan benar:

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan sip-tuntas:bootstrap
```

Bootstrap membuat akun pengelola awal secara interaktif; simpan kredensial secara aman. Sebelum `migrate --force`, baca migration yang pending dan pastikan target database benar. Migration historis dapat menghapus data modul lama; backup database dan uji pemulihan sebelum upgrade. Jangan pernah gunakan `migrate:fresh` pada data yang perlu dipertahankan.

Build dan cache aplikasi:

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Build menjalankan pemeriksaan token warna lalu `vp build`. Pastikan `public/build/manifest.json` tersedia dan `public/hot` tidak tertinggal. Atur Nginx document root hanya ke `/var/www/siptuntas/public`, aktifkan TLS, dan jangan sajikan root repository atau `storage` secara publik. Atur hak akses secara sempit; PHP-FPM, worker, scheduler dan deployment perlu akses konsisten ke `storage`/`bootstrap/cache`.

## Queue worker

`QUEUE_CONNECTION=database` adalah default; tabel jobs harus tersedia dari migration. `BuildReportExport` menetapkan timeout job 120 detik. Contoh worker berikut memakai timeout 150 detik; atur konfigurasi `.env` agar `DB_QUEUE_RETRY_AFTER=180` (default di `config/queue.php` adalah 180 detik):

```dotenv
DB_QUEUE_RETRY_AFTER=180
```

```bash
php /var/www/siptuntas/artisan queue:work --sleep=3 --tries=3 --timeout=150
```

`retry_after` harus lebih besar daripada timeout worker untuk mencegah job diambil ulang saat proses lama masih berjalan. Sesuaikan keduanya bila job lain memerlukan durasi lebih panjang. Kelola auto-start/restart dan waktu penghentian layanan di Supervisor/systemd. Setelah deployment, `php artisan queue:restart` meminta worker restart dengan aman; pastikan process manager menghidupkannya kembali.

## Scheduler

Jadwalkan Laravel scheduler sekali per menit sebagai user aplikasi:

```cron
* * * * * cd /var/www/siptuntas && php artisan schedule:run >> /dev/null 2>&1
```

Pakai path absolut PHP bila cron memakai PATH berbeda. `routes/console.php` menjadwalkan health check setiap menit, notifikasi SLA harian pukul 08:00, dan retensi harian pukul 02:00. Eksekusi retensi bersyarat pada `SIP_TUNTAS_RETENTION_ENABLED`; nilainya tetap `false` secara default. Jangan aktifkan retensi sebelum kebijakan retensi, akses, arsip dan pemulihan disetujui.

## Upgrade

Sebelum upgrade: rencanakan maintenance, backup database, berkas privat, `.env` dan `APP_KEY`; pastikan restore dapat dilakukan; baca diff serta semua migration pending. Migration penghapusan modul lama dapat menghapus tabel/data terkait. **Jangan lanjutkan bila database target salah atau data yang diperlukan belum dipulihkan/diarsipkan.** Source rollback tidak membatalkan perubahan schema atau mengembalikan data.

Perbaikan Tim Verifikator menambahkan migration snapshot kewenangan review `2026_12_02_000004_add_review_authority_snapshots`. Periksa target koneksi dan migration pending dengan `php artisan migrate:status`; jalankan upgrade melalui langkah di bawah. Migration ini menambah kolom nullable dan tidak menghapus data review yang telah ada. Setelah migration, review lama menampilkan keterangan bahwa konteks tim historis tidak tersedia; jangan mengisinya berdasarkan keanggotaan saat ini.

```bash
cd /var/www/siptuntas
php artisan down
git pull --ff-only
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
php artisan optimize:clear
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```

Bila langkah gagal, tahan aplikasi dalam maintenance sampai penyebab dan kondisi schema dinilai; jangan jalankan `up` secara otomatis. `migrate --force` mengubah schema/data. Jangan menjalankan `key:generate`, `migrate:fresh`, seeder bootstrap, atau seed ulang secara rutin pada instalasi berjalan. Seeder organisasi hanya dijalankan atas keputusan operator setelah meninjau dampaknya:

```bash
php artisan db:seed --class=BnpbOrganizationSeeder --force
```

## Pemeriksaan operasional

```bash
php artisan migrate:status
php artisan sip-tuntas:health
php artisan queue:failed
```

Lakukan UAT dengan akun/role uji untuk login, scope akses, bukti privat, ekspor dan penyelesaian job. Periksa status worker, scheduler, log aplikasi/PHP-FPM/Nginx, HTTPS/cookie, email jika dikonfigurasi, serta kebijakan backup/restore. `sip-tuntas:health` dan command di atas bukan pengganti UAT atau restore drill. Belum ada bukti di dokumen ini bahwa langkah-langkah tersebut telah dijalankan pada host tertentu.

## Monitoring kesehatan dan alert

Health command mengirim `QueueHealthProbe` ke koneksi/queue default. Worker harus memproses queue tersebut. Lock unik cache membatasi probe menunggu menjadi satu per lima menit; job yang baru dijalankan setelah lima menit tidak membuat heartbeat sehat. Cache web, worker dan scheduler harus persisten serta sama. `sync`, `null`, `deferred` dan `background` bukan bukti worker antrean dan menghasilkan status probe tidak tersedia/gagal. Pemanggilan health pertama dapat gagal sampai probe pertama selesai; jalankan lagi setelah worker bekerja.

Halaman `/operasional` membedakan heartbeat loop worker dan penyelesaian probe. Hasil ambang error yang melewati `expires_at` menjadi `stale`; cache/hasil yang tidak dapat dibaca menjadi `unknown`. Statistik yang gagal dibaca tampil “Tidak tersedia”, bukan nol. Umur job tertua tersedia untuk backend database dan mencakup job terjadwal maupun sedang diproses, bukan waktu tunggu murni. Timestamp kegagalan terbaru tidak memuat exception/payload job.

Otorisasi halaman tetap diperiksa melalui DB. Bila DB gagal sebelum autentikasi/otorisasi selesai, halaman mungkin tetap tidak dapat dibuka; jangan menggantinya dengan akses tanpa otorisasi. Gunakan monitoring eksternal:

- Pantau HTTPS `GET /up` setiap menit dengan timeout 10 detik; alert setelah tiga kegagalan berurutan. HTTP 200 membuktikan boot aplikasi, bukan seluruh dependency sehat.
- Pantau sertifikat TLS, PHP-FPM/Nginx, Supervisor/cron, kapasitas disk dan inodes dari agent infrastruktur.
- Pantau waktu dan JSON/exit code keluaran health terjadwal dari agent lokal. Alert bila output lebih lama dari lima menit atau probe terus gagal sesudah pemanasan. Jangan menjalankan health command tambahan terus-menerus dari monitor eksternal.
- Tentukan ambang umur antrean serta kenaikan failed jobs berdasarkan beban dan durasi bisnis. Jangan mengirim exception, kredensial, atau payload bisnis ke layanan pihak ketiga.

Konfigurasi Supervisor/cron/logrotate dan langkah penerapan: [panduan layanan](../deploy/README.md). Server tujuan, penerima alert dan penyedia monitoring ditetapkan operator. Tidak ada layanan host atau integrasi alert eksternal yang otomatis dipasang oleh perubahan kode ini.

Di staging, hentikan hanya worker proyek, tunggu lebih dari lima menit, periksa status `stale`, lalu hidupkan kembali dan pastikan probe baru selesai. Uji scheduler terpisah dengan menonaktifkan hanya entri proyek, bukan daemon cron global. Jangan mengaktifkan retensi demi status sehat.

Verifikasi kode: `php artisan test tests/Feature/OperationsHealthTest.php tests/Feature/HttpErrorResponseTest.php` lulus 17 tes/127 assertions. Tes mencakup expiry, DB/cache gagal, statistik gagal setelah koneksi berhasil, umur antrean, penolakan sync sebagai worker, deduplikasi probe dan penyelesaian melalui worker database. Type-check, build produksi dan Pint lulus. Browser tanpa login memverifikasi `/operasional` dialihkan ke login; tampilan terautentikasi serta simulasi layanan mati pada host belum diverifikasi. Health endpoint lokal `/up` merespons HTTP 200. Ini bukan pengesahan deployment produksi.

## Diagnosis kegagalan

Gunakan output command, `storage/logs`/kanal log terkonfigurasi, log PHP-FPM/Nginx, dan log process manager. Jangan aktifkan `APP_DEBUG=true` di host publik. Sebelum pemulihan, identifikasi migration yang sudah diterapkan. Pulihkan source dan backup database/berkas yang konsisten; commit rollback saja tidak memulihkan tabel maupun data yang terhapus.
