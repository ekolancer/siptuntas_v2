# Panduan Deployment Server Dev SIP-TUNTAS

Panduan ini menggunakan Linux, Nginx, PHP-FPM, dan PostgreSQL. Ganti URL repository, branch, domain, lokasi proyek, pengguna proses, dan versi PHP sesuai server.

## 1. Prasyarat

- PHP 8.3 atau lebih baru yang kompatibel dengan `composer.lock`, berikut ekstensi PHP yang dibutuhkan dependency.
- Composer, Git, Node.js, dan npm yang kompatibel dengan lockfile proyek.
- PostgreSQL dengan database serta pengguna khusus aplikasi yang sudah dibuat.
- Nginx dan PHP-FPM.
- Domain dev dengan HTTPS.
- Supervisor atau systemd untuk menjalankan queue worker secara persisten.

Pastikan perubahan lokal, termasuk seeder unit BNPB, telah di-commit dan di-push ke branch deployment.

## 2. Instalasi pertama

### 2.1. Ambil source dan dependency

Jalankan sebagai pengguna deployment yang memiliki akses tulis ke direktori proyek:

```bash
git clone <URL_REPOSITORY> /var/www/siptuntas
cd /var/www/siptuntas
git checkout <BRANCH_DEV>

composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
```

### 2.2. Konfigurasi environment

```bash
cp .env.example .env
nano .env
```

Isi konfigurasi server:

```dotenv
APP_NAME=SIP-TUNTAS
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://dev.domain-anda.id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sip_tuntas_dev
DB_USERNAME=sip_tuntas_dev
DB_PASSWORD=password_database

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
SIP_TUNTAS_RETENTION_ENABLED=false
```

Sesuaikan konfigurasi SMTP jika aplikasi akan mengirim email. Jangan memasukkan `.env` atau password server ke repository. `SESSION_SECURE_COOKIE=true` membutuhkan akses melalui HTTPS.

### 2.3. Inisialisasi database dan akun pengelola

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan sip-tuntas:bootstrap
```

Seeder utama mengisi permission, role, konfigurasi awal, serta 33 unit BNPB. Bootstrap meminta nama, email, username, dan password akun pengelola pertama. Password minimal 12 karakter; tidak ada akun atau password bawaan.

Simpan dan cadangkan `APP_KEY`. Jalankan `key:generate` hanya pada instalasi pertama; mengganti kunci pada instalasi berjalan dapat membuat data terenkripsi tidak terbaca.

### 2.4. Build frontend dan cache

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Build menjalankan pemeriksaan token warna. Jika ada command yang gagal, hentikan langkah deployment dan selesaikan penyebabnya. Pastikan `public/build/manifest.json` terbentuk dan tidak ada file `public/hot` yang terbawa dari komputer lokal.

### 2.5. Permission direktori

Contoh untuk proses web dengan grup `www-data`:

```bash
sudo chgrp -R www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

Pengguna PHP-FPM, worker, scheduler, dan deployment harus memiliki akses yang sesuai ke direktori tersebut. Pastikan PHP-FPM dapat membaca source aplikasi dan `.env` tanpa menjadikan `.env` dapat diakses publik.

### 2.6. Konfigurasi web server

Atur document root Nginx ke:

```text
/var/www/siptuntas/public
```

Arahkan request aplikasi ke `public/index.php`, hubungkan ke PHP-FPM, dan aktifkan HTTPS. Jangan gunakan root repository sebagai document root. Berkas bukti memakai penyimpanan privat; jangan mengekspos seluruh direktori `storage` melalui web server.

## 3. Worker dan scheduler

### 3.1. Queue worker

Daftarkan command berikut sebagai layanan Supervisor atau systemd dengan working directory `/var/www/siptuntas`:

```bash
php /var/www/siptuntas/artisan queue:work --sleep=3 --tries=3 --timeout=120
```

Atur layanan agar otomatis mulai saat server menyala dan otomatis hidup kembali ketika worker berhenti. Gunakan pengguna yang dapat membaca `.env` serta menulis ke `storage` dan `bootstrap/cache`. Pastikan batas `retry_after` koneksi queue lebih besar daripada timeout worker, dan waktu penghentian layanan cukup untuk menyelesaikan job.

### 3.2. Scheduler

Jalankan `crontab -e` sebagai pengguna aplikasi, lalu tambahkan:

```cron
* * * * * cd /var/www/siptuntas && php artisan schedule:run >> /dev/null 2>&1
```

Gunakan path absolut PHP jika binary yang tersedia pada cron berbeda dari terminal. Scheduler menjalankan health check, notifikasi SLA, dan retensi bila retensi diaktifkan.

## 4. Pemeriksaan setelah deployment

```bash
cd /var/www/siptuntas
php artisan migrate:status
php artisan sip-tuntas:health
php artisan queue:failed
```

Periksa melalui browser:

1. Login menggunakan akun bootstrap dan periksa profil pengelola.
2. Pastikan unit BNPB muncul beserta hubungan induknya.
3. Tetapkan role dan cakupan akses akun pengujian sesuai kebutuhan; Sysadmin tidak otomatis memiliki seluruh akses bisnis.
4. Buka daftar laporan APIP, BPK, dan BPKP dengan akun yang berwenang.
5. Coba unggah dan unduh bukti dukung menggunakan data pengujian.
6. Coba ekspor dan pastikan worker menyelesaikannya.
7. Periksa monitoring untuk heartbeat worker dan scheduler.

Seeder mengikuti mapping organisasi yang disepakati. Form unit kerja saat ini masih membatasi validasi hierarki dua tingkat; pengeditan unit Eselon I yang berinduk ke Kepala BNPB memerlukan penyesuaian validasi aplikasi.

## 5. Deployment pembaruan

Sebelum pembaruan, cadangkan database, berkas unggahan privat, serta `.env`/`APP_KEY`, dan pastikan backup dapat dipulihkan. Tinjau migration yang akan dijalankan.

Jalankan langkah berikut secara berurutan. Jika satu command gagal, hentikan proses; jangan langsung menjalankan `up` sebelum aplikasi siap.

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

Layanan pengelola worker harus menghidupkan worker kembali setelah `queue:restart`. Ulangi pemeriksaan pada bagian 4. Jika konfigurasi PHP-FPM atau Nginx berubah, validasi konfigurasi dan reload layanan sesuai pengaturan server.

Jangan menjalankan `key:generate`, `migrate:fresh`, atau bootstrap ulang pada instalasi yang sudah berjalan.

### Memperbarui unit kerja saja

Jalankan jika ingin menerapkan mapping pada `BnpbOrganizationSeeder`:

```bash
php artisan db:seed --class=BnpbOrganizationSeeder --force
```

Seeder mencocokkan unit berdasarkan kode, memperbarui nama, induk, tingkat, dan klasifikasi, serta mempertahankan ID dan status aktif unit yang sudah ada. Unit baru dibuat aktif. Kode merupakan identitas internal aplikasi, bukan kode resmi BNPB. Unit lama dengan kode berbeda tidak otomatis digabung atau dihapus.

## 6. Migration penghapusan modul lama

Migration proyek mencakup penghapusan tabel berita, dokumen, persuratan, disposisi, dan diklat. Pada database dev lama, data modul tersebut akan terhapus ketika migration terkait dijalankan. Gunakan database terpisah dari aplikasi lama dan cadangkan data yang masih diperlukan.

## 7. Jika deployment gagal

Periksa output command, log aplikasi pada `storage/logs` atau kanal log yang dikonfigurasi, log PHP-FPM/Nginx, dan log layanan worker. Jangan menampilkan `APP_DEBUG=true` pada server yang dapat diakses publik.

Pemulihan source dan database harus disesuaikan dengan migration yang telah berjalan. Mengembalikan commit saja tidak mengembalikan tabel atau data yang sudah dihapus; gunakan backup yang sesuai jika diperlukan.
