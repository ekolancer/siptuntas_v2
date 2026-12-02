# Nginx produksi SIP-TUNTAS

Target: `sip-tuntas.bnpb.go.id`, direktori aplikasi `/var/www/html/siptuntas_v2`, document root **`/var/www/html/siptuntas_v2/public`**. Konfigurasi ini mengasumsikan Ubuntu/Debian, Nginx ≥1.25.1 dengan HTTP/2, OpenSSL yang mendukung TLS 1.3, PHP-FPM 8.3, dan TLS berakhir langsung di Nginx. Gunakan paket yang masih menerima pembaruan keamanan. Untuk Nginx lama yang masih didukung vendor, hapus `http2 on;` dan tambahkan `http2` pada kedua `listen 443 ... ssl;`.

## Sebelum aktivasi

- Pastikan DNS A/AAAA benar, port 80/443 tersedia, dan tidak ada virtual host lain dengan domain sama. Hapus listener IPv6 jika host tidak mendukung IPv6.
- Periksa socket nyata melalui `ls /run/php/`; ubah `fastcgi_pass` jika PHP-FPM memakai versi/path lain. Gunakan PHP ≥8.3 sesuai Composer.
- Path SSL operator dipertahankan: `/etc/SSL/bnpb.go.id/bnpb.go.id_2026_fullchain.crt` dan `/etc/SSL/bnpb.go.id/bnpb_go_id_2026.key`. Pastikan SAN mencakup domain aplikasi, sertifikat belum kedaluwarsa, chain lengkap dan key cocok. Nama file saja tidak membuktikan validitasnya. Master Nginx di server berjalan sebagai root; key dapat dibatasi `root:root` mode `0600` tanpa memberi akses ke worker `www-data`.
- Build aplikasi dan pastikan `public/build/manifest.json` tersedia serta `public/hot` tidak ada. Ikuti [panduan deployment](../../docs/deployment-dev.md) untuk dependency, database, worker, dan scheduler; sesuaikan seluruh path ke `/var/www/html/siptuntas_v2`.
- Hasil pemeriksaan operator: user deployment `sip-tuntas`, worker Nginx/PHP-FPM `www-data`; pemeriksaan source writable di luar runtime sudah kosong. Pertahankan kondisi ini setiap deployment. Symlink `public/storage` tetap ditolak oleh Nginx.
- Pengguna deployment memiliki source; user Nginx/PHP-FPM hanya memperoleh akses baca yang diperlukan. Akses tulis PHP/worker hanya pada `storage` dan `bootstrap/cache`. Jangan gunakan `chmod -R 777` atau membuat seluruh source writable oleh PHP.

Set `.env` produksi:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://sip-tuntas.bnpb.go.id
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
FILESYSTEM_DISK=local
LOG_LEVEL=warning
```

Setelah perubahan environment, jalankan `php artisan config:cache` sebagai user deployment di direktori aplikasi. Jangan mengganti APP_KEY instalasi berjalan.

## Sertifikat pertama (opsional, Let's Encrypt)

Konfigurasi saat ini menggunakan sertifikat BNPB, sehingga bagian ini dapat dilewati. Jika beralih ke Let's Encrypt, sesuaikan kedua path SSL ke `/etc/letsencrypt/live/sip-tuntas.bnpb.go.id/fullchain.pem` dan `/etc/letsencrypt/live/sip-tuntas.bnpb.go.id/privkey.pem` setelah penerbitan.

Jika belum ada sertifikat, jangan aktifkan konfigurasi HTTPS dahulu karena `nginx -t` akan gagal. Buat direktori challenge:

```bash
sudo install -d -m 0755 /var/www/letsencrypt/.well-known/acme-challenge
```

Aktifkan sementara **hanya blok server port 80** dari `sip-tuntas.conf`; jalankan `sudo nginx -t` lalu `sudo systemctl reload nginx`. Pastikan tidak ada vhost lain untuk domain ini. Dengan Certbot yang sudah terpasang:

```bash
sudo certbot certonly --webroot -w /var/www/letsencrypt -d sip-tuntas.bnpb.go.id
```

Setelah terbit, pasang konfigurasi lengkap di bawah. Pastikan timer pembaruan Certbot aktif, uji `sudo certbot renew --dry-run`, dan pasang deploy hook `systemctl reload nginx` pada mekanisme pembaruan agar sertifikat baru dibaca. HTTP challenge tetap tersedia setelah redirect HTTPS aktif.

## Pasang konfigurasi lengkap

Jalankan dari root checkout yang berisi direktori `deploy/nginx`. Cadangkan konfigurasi lama apabila mengganti instalasi yang sudah berjalan.

```bash
sudo install -m 0644 deploy/nginx/sip-tuntas-http.conf /etc/nginx/conf.d/sip-tuntas-http.conf
sudo install -m 0644 deploy/nginx/sip-tuntas.conf /etc/nginx/sites-available/sip-tuntas
sudo ln -s /etc/nginx/sites-available/sip-tuntas /etc/nginx/sites-enabled/sip-tuntas
sudo nginx -t
sudo systemctl reload nginx
```

Jalankan reload hanya jika `nginx -t` berhasil. Lewati `ln -s` bila symlink yang benar sudah ada. File `conf.d/sip-tuntas-http.conf` harus dimuat dalam konteks `http {}` sebelum `sites-enabled/*`; ini urutan bawaan Debian/Ubuntu. Pastikan `mime.types` dimuat oleh konfigurasi utama. Jangan mengganti `nginx.conf` global dengan file server ini.

## PHP-FPM dan kapasitas

Atur pada `php.ini` milik **FPM**, bukan hanya CLI:

```ini
expose_php = Off
upload_max_filesize = 40M
post_max_size = 128M
max_file_uploads = 10
max_execution_time = 120
opcache.enable = 1
opcache.validate_timestamps = 1
```

Batas file aplikasi tetap 10 MiB per bukti, maksimal 10 berkas, 10 MiB untuk surat, dan 40 MiB untuk impor XLSX. Batas request Nginx/PHP 128 MiB menyediakan ruang multipart; respons 413 dari Nginx tidak melewati halaman error Laravel. Timeout FastCGI adalah batas jeda baca, bukan batas total eksekusi. Uji impor 40 MiB dengan data representatif untuk menetapkan `memory_limit` dan kapasitas pool. Sesuaikan `pm.max_children` dari RAM yang dialokasikan dibagi penggunaan memori worker terukur, sisakan RAM untuk OS/PostgreSQL/queue; jangan menyalin angka pool tanpa pengukuran. Reload layanan FPM sesuai versi setelah mengubah konfigurasi.

## Keputusan keamanan dan performa

- Hanya `index.php` menerima FastCGI, melalui redirect internal Laravel. Akses langsung `/index.php` menghasilkan 404; rute aplikasi seperti `/login` tetap berjalan.
- Dotfile, PHP lain, source map, manifest build, marker Vite dev dan `/storage/` diblokir. Bukti privat disajikan oleh controller berotorisasi; jangan buat alias publik ke `storage/app/private`. Aturan `/storage/` adalah penolakan akses statis dan juga menutup URL signed disk lokal di prefix tersebut; controller download yang digunakan proyek tetap berjalan.
- Aset Vite mempunyai cache satu tahun, aset tanpa fingerprint satu jam. Respons dinamis dipaksa `private, no-store`, termasuk download; FastCGI cache dimatikan. Header `Vary`/cookie Laravel tetap dipertahankan untuk Inertia.
- Gzip hanya untuk aset publik; HTML/JSON dinamis yang mengandung token/session tidak dikompresi oleh konfigurasi ini. Pastikan PHP `zlib.output_compression` juga Off dan proxy di depan tidak mengompresi respons sensitif.
- TLS 1.2/1.3, session cache, HTTP/2, sendfile dan FastCGI buffering diaktifkan. HSTS satu tahun berlaku hanya untuk host ini, tanpa `includeSubDomains` atau preload. HSTS membuat browser mewajibkan HTTPS hingga masa berlaku habis; pastikan HTTPS dan pembaruan sertifikat berfungsi sebelum aktivasi.
- CSP membatasi frame, object dan base URI. Ini **belum CSP penuh untuk mencegah XSS**; pembatasan script/style memerlukan nonce/hash yang diselaraskan dengan Inertia dan CSS palette inline. Tidak menambahkan `unsafe-inline` secara global.
- Log akses tidak merekam query/cookie/header otorisasi. `$uri` tetap dapat berisi identifier dan error log dapat memuat URL lengkap saat error: batasi akses, rotasi dan retensi kedua log. Integrasikan file `/var/log/nginx/sip-tuntas.*.log` ke logrotate setempat.
- Rate limit login sudah ditangani Fortify/aplikasi; limit Nginx global berbasis IP tidak dipasang agar pengguna kantor dengan NAT bersama tidak terblokir. Evaluasi limit dari trafik nyata. Konfigurasi ini bukan pengganti kontrol akses, patch OS, firewall atau mitigasi volumetrik.
- Jika ada load balancer/reverse proxy, sesuaikan terminasi TLS, trusted proxy Laravel dan real IP Nginx hanya untuk CIDR proxy yang benar. Jangan mempercayai `X-Forwarded-*` dari internet secara umum. Untuk menolak host/SNI lain sebelum mencapai aplikasi, gunakan default vhost penolak terpisah pada host setelah meninjau seluruh situs yang sudah ada; file ini tidak mengambil alih `default_server` global.

## Verifikasi pada server

```bash
sudo nginx -t
curl -I http://sip-tuntas.bnpb.go.id/login
curl -I https://sip-tuntas.bnpb.go.id/login
curl -I https://sip-tuntas.bnpb.go.id/.env
curl -I https://sip-tuntas.bnpb.go.id/storage/example.pdf
curl -I https://sip-tuntas.bnpb.go.id/other.php
```

Harapan: HTTP 308 menuju domain HTTPS tetap; login memiliki header keamanan dan `Cache-Control: private, no-store`; tiga URL terlarang 404. Periksa satu URL aset nyata dari manifest: 200, tipe MIME benar, cache panjang dan header keamanan. Uji login/logout, passkey/TOTP, navigasi Inertia, unggah multi berkas, impor XLSX, download bukti sesuai role, dan ekspor dengan akun uji. Pastikan download tanpa izin tetap ditolak Laravel.

Konfigurasi telah ditinjau terhadap source proyek; `nginx -t`, TLS, socket FPM dan UAT harus diverifikasi pada host tujuan. Nginx tidak tersedia di lingkungan authoring ini.

Referensi: [deployment Laravel](https://laravel.com/framework/docs/deployment), [TLS Nginx](https://nginx.org/en/docs/http/ngx_http_ssl_module.html), [header dan pewarisan](https://nginx.org/en/docs/http/ngx_http_headers_module.html), [FastCGI](https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html), [gzip/BREACH](https://nginx.org/en/docs/http/ngx_http_gzip_module.html).
