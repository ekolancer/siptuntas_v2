# Deployment SIP-TUNTAS

Root aplikasi: `/var/www/html/siptuntas_v2`. Panduan ini untuk Ubuntu/Debian dengan PHP CLI 8.3, queue database, Supervisor dan cron. User deployment adalah `sip-tuntas`; worker dan scheduler berjalan sebagai `www-data`, bukan root. [Konfigurasi Nginx](nginx/README.md) terpisah dari konfigurasi proses di sini.

## 1. Periksa prasyarat

Jalankan sebagai user deployment:

```bash
cd /var/www/html/siptuntas_v2
/usr/bin/php8.3 -v
/usr/bin/php8.3 -r 'echo extension_loaded("pcntl") ? "pcntl OK\n" : "pcntl BELUM TERSEDIA\n";'
sudo -u www-data /usr/bin/php8.3 artisan migrate:status
sudo -u www-data test -r .env
sudo -u www-data test -w storage/logs
sudo -u www-data test -w bootstrap/cache
```

Command `test` harus memiliki exit code 0 (tidak mencetak output). Pastikan PHP CLI memiliki ekstensi database yang dipakai dan `pcntl` untuk timeout worker. Tabel `jobs`, `job_batches`, dan `failed_jobs` harus tersedia dari migration proyek. Tinjau migration pending dan backup sebelum menjalankan migration produksi; panduan ini tidak menjalankannya otomatis.

Source dimiliki user deployment dan tidak writable oleh `www-data`; akses tulis aplikasi hanya pada `storage` dan `bootstrap/cache`. Jangan menjalankan `chown -R www-data` untuk seluruh proyek atau `chmod 777`. Pastikan kedua direktori runtime dapat dibaca/ditulis worker dan user deployment. Setgid pada direktori mempertahankan grup, tetapi permission file baru tetap dipengaruhi umask proses. Umask worker dan cron di sini adalah `0007`.

## 2. Atur environment

Edit `.env`, jangan mengganti APP_KEY atau menampilkan kredensial:

```bash
nano /var/www/html/siptuntas_v2/.env
```

Pastikan key berikut ada sekali saja:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Jakarta
QUEUE_CONNECTION=database
DB_QUEUE=default
DB_QUEUE_RETRY_AFTER=180
CACHE_STORE=file
SIP_TUNTAS_RETENTION_ENABLED=false
```

```bash
sudo -u www-data /usr/bin/php8.3 artisan config:cache
sudo -u www-data /usr/bin/php8.3 artisan schedule:list
```

Job `BuildReportExport` memiliki timeout 120 detik dan tiga percobaan; timeout job mengungguli opsi worker untuk job tersebut. Konfigurasi worker menggunakan timeout default 150 detik, `retry_after=180`, dan `stopwaitsecs=240`. Pertahankan timeout semua job di bawah `retry_after`; waktu tunggu Supervisor harus lebih panjang daripada job terlama. Jika waktu pemrosesan berubah, tinjau ketiganya bersama.

## 3. Install layanan

```bash
sudo apt update
sudo apt install supervisor cron logrotate
sudo systemctl enable --now supervisor
sudo systemctl enable --now cron
```

## 4. Pasang worker Supervisor

Dari root proyek, cadangkan file tujuan jika sudah ada sebelum menggantinya:

```bash
sudo install -d -o root -g root -m 0755 /var/log/supervisor
sudo install -o root -g root -m 0644 deploy/supervisor/sip-tuntas-worker.conf /etc/supervisor/conf.d/sip-tuntas-worker.conf
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status 'sip-tuntas-worker:*'
```

`update` menerapkan perubahan dan dapat memulai ulang worker yang konfigurasinya berubah. Status yang diharapkan adalah `RUNNING`; jangan jalankan worker manual paralel untuk pemasangan yang sama. Satu proses dipakai sebagai awal; tambah `numprocs` berdasarkan pengukuran RAM, antrean dan koneksi database. `--memory=256` diperiksa antarkerjaan, bukan batas keras memori satu job. `--max-time=3600` mendaur ulang worker dan Supervisor menghidupkannya kembali.

Log stdout/stderr worker disimpan di `/var/log/supervisor/sip-tuntas-worker.log` dan dirotasi Supervisor (10 MB, lima backup). Jangan tambahkan log ini ke logrotate lain. Log Laravel di `storage/logs` memiliki kebijakan terpisah; sesuaikan kanal dan retensinya dengan kebijakan operasi.

## 5. Pastikan scheduler tidak terpasang ganda

```bash
sudo crontab -u www-data -l
crontab -l
sudo crontab -l
sudo grep -RnsE 'schedule:(run|work)|siptuntas_v2' /etc/crontab /etc/cron.d /etc/supervisor/conf.d
```

`no crontab for ...` berarti user tersebut belum memiliki crontab. Tinjau entri yang ditemukan dan hentikan konfigurasi scheduler lama untuk proyek yang sama sebelum memasang yang baru. Periksa juga timer systemd atau host lain jika sebelumnya digunakan. Jangan menjalankan `schedule:work` bersamaan dengan cron ini. Untuk multi-server, pasang scheduler pada satu host yang ditunjuk; file cache lokal tidak memberikan lock lintas host.

## 6. Pasang cron dan logrotate

Pasang logrotate dahulu, lalu cron (langsung berlaku pada menit berikutnya):

```bash
sudo install -o root -g root -m 0644 deploy/logrotate/sip-tuntas-scheduler /etc/logrotate.d/sip-tuntas-scheduler
sudo logrotate --debug /etc/logrotate.d/sip-tuntas-scheduler
sudo install -o root -g root -m 0644 deploy/cron/sip-tuntas /etc/cron.d/sip-tuntas
sudo systemctl is-active cron
```

`--debug` memeriksa konfigurasi tanpa merotasi log. Cron membaca `/etc/cron.d` otomatis; file memiliki kolom user dan newline terakhir. Jangan menyalin baris ini ke `crontab -e` karena format crontab user tidak memiliki kolom user.

Jadwal berasal dari `routes/console.php`: health check setiap menit, notifikasi SLA pukul 08.00, dan retensi pukul 02.00 menurut timezone aplikasi (`Asia/Jakarta`). Retensi hanya berjalan jika diaktifkan; biarkan `false` sampai kebijakan retensi dan pemulihan disetujui. `withoutOverlapping()` aplikasi memakai cache untuk lock. Jangan membersihkan cache atau lock saat tugas masih berjalan tanpa diagnosis.

Log cron masuk ke `storage/logs/scheduler.log`, dirotasi harian dengan 14 arsip. Rename/create dipakai tanpa `copytruncate`; proses cron berikutnya membuka file baru. Proses yang masih berjalan saat rotasi dapat menyelesaikan output ke arsip lama, sehingga `delaycompress` digunakan.

## 7. Verifikasi operasi

```bash
sudo supervisorctl status 'sip-tuntas-worker:*'
sudo -u www-data /usr/bin/php8.3 artisan schedule:list
sudo -u www-data /usr/bin/php8.3 artisan queue:failed
sudo tail -n 100 /var/log/supervisor/sip-tuntas-worker.log
```

Setelah melewati satu menit:

```bash
sudo tail -n 50 /var/www/html/siptuntas_v2/storage/logs/scheduler.log
```

Periksa timestamp/output scheduler, bukan sekadar keberadaan file. Log kosong pada satu pemanggilan belum membuktikan kegagalan; tinjau pula journal cron (`sudo journalctl -u cron --since '10 minutes ago'`) dan log aplikasi. Buat satu ekspor melalui akun uji, pastikan selesai dan dapat diunduh sesuai hak akses. Status `RUNNING` saja tidak membuktikan job berhasil. Jangan melakukan `queue:retry all` tanpa meninjau penyebab kegagalan dan kemungkinan efek ganda.

### Probe antrean dan status kedaluwarsa

Health command sekarang mengantrekan `QueueHealthProbe` pada koneksi/queue default. Lock unik cache menahan duplikasi selama maksimal lima menit saat worker berhenti; tidak ada payload bisnis atau kredensial. Probe yang baru diproses setelah lima menit tidak memperbarui heartbeat. Worker harus mendengarkan queue default tersebut. Cache web, cron, dan worker harus persisten serta sama; cache `array` tidak cocok. File cache hanya sesuai satu filesystem bersama. Gunakan cache terpusat untuk beberapa host.

Di `/operasional`, “Probe antrean” menunjukkan penyelesaian job nyata, berbeda dari heartbeat loop worker. Hasil ambang error yang lewat `expires_at` ditandai `stale`; cache/hasil tidak terbaca menjadi `unknown`, bukan sehat. Statistik gagal dibaca ditampilkan “Tidak tersedia”, bukan nol. Metrik antrean database mencakup seluruh tabel jobs pada koneksi/tabel yang dikonfigurasi, termasuk job tertunda, terjadwal, dan sedang diambil worker. Umur tertua bukan waktu tunggu murni. Koneksi antrean selain database tidak memiliki metrik umur/jumlah pada halaman ini.

`sip-tuntas:health` menghasilkan JSON dan exit code nonnol bila dependency, penyimpanan hasil, atau penyelesaian probe bermasalah. Pemanggilan pertama sebelum probe pertama selesai dapat gagal; jalankan lagi setelah worker memproses probe. Jangan menjalankan command ini dari monitoring eksternal dan cron secara bersamaan setiap beberapa detik.

### Alert di luar aplikasi

Pasang pemeriksaan berikut pada monitoring infrastruktur yang sudah digunakan tim, bukan endpoint publik yang membocorkan metrik:

- HTTPS `GET /up`: interval satu menit, timeout 10 detik, alert setelah tiga kegagalan berurutan. Endpoint ini membuktikan boot aplikasi, bukan koneksi DB atau penyelesaian job.
- Masa berlaku sertifikat TLS, layanan PHP-FPM/Nginx/Supervisor/cron, kapasitas disk, dan inodes.
- Melalui agent lokal tepercaya, pantau JSON/exit code health command yang sudah dijalankan scheduler serta waktu terakhir output; jangan hanya keberadaan log. Alert bila hasil tidak baru selama lima menit atau probe terus gagal setelah masa pemanasan.
- Alert umur job tertua sesuai durasi bisnis yang disepakati dan perubahan jumlah failed jobs. Tinjau exception hanya di log privat; jangan mengirim payload/exception lengkap ke layanan pihak ketiga.

Target monitoring, penerima alert, dan ambang kapasitas harus ditetapkan operator sesuai host; repository tidak mengaktifkan layanan eksternal atau memasang cron di mesin authoring.

Di staging, hentikan hanya worker proyek ini melalui Supervisor, tunggu lebih dari lima menit, lalu pastikan heartbeat worker/probe menjadi `stale`. Hidupkan kembali dan pastikan probe baru pulih. Uji scheduler terpisah pada staging tanpa menghentikan daemon cron global; nonaktifkan hanya entri proyek ini dan pulihkan setelah pengujian. Untuk kegagalan DB total, autentikasi dan otorisasi halaman juga dapat gagal; gunakan `/up`, log host, dan monitoring eksternal. Jangan melewati otorisasi untuk membuat halaman monitoring tetap terbuka.

## 8. Pembaruan aplikasi dan operasi worker

Sesudah source/dependency dan cache deployment diperbarui dengan prosedur proyek:

```bash
cd /var/www/html/siptuntas_v2
sudo -u www-data /usr/bin/php8.3 artisan config:cache
sudo -u www-data /usr/bin/php8.3 artisan queue:restart
sudo supervisorctl status 'sip-tuntas-worker:*'
```

`queue:restart` memberi sinyal melalui cache; worker menyelesaikan job aktif lalu keluar dan diganti Supervisor. Pastikan cache store/path konsisten. Jika konfigurasi cache store/path berubah, worker lama mungkin tidak melihat sinyal pada cache baru; lakukan restart terkontrol melalui Supervisor. Verifikasi PID/start time setelah job aktif selesai. Bila file Supervisor berubah, gunakan `reread` dan `update`.

Untuk menghentikan atau memulai worker secara eksplisit:

```bash
sudo supervisorctl stop 'sip-tuntas-worker:*'
sudo supervisorctl start 'sip-tuntas-worker:*'
```

Jalankan hanya command yang dibutuhkan. Penghentian menunggu job aktif hingga `stopwaitsecs`, lalu dapat memaksanya berhenti. Jangan mengganti graceful restart rutin dengan restart seluruh layanan Supervisor yang dapat memengaruhi aplikasi lain.

## Batas verifikasi

File ini disesuaikan dengan konfigurasi queue dan jadwal dalam repository. Supervisor, cron, logrotate, permission, koneksi database, serta penyelesaian job harus diuji pada server tujuan; pemasangan server tidak dijalankan dari lingkungan authoring.

Referensi: [Laravel queues dan Supervisor](https://laravel.com/framework/docs/queues), [Laravel scheduler](https://laravel.com/php/docs/13.x/scheduling).
