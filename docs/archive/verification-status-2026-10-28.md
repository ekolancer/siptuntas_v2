# Status verifikasi SIP-TUNTAS v1

> Arsip historis paket awal. Hasil dan versi di bawah tidak menyatakan status pengujian source terkini. Screenshot preview sementara dan manifest checksum paket lama tidak disertakan dalam repository.

Paket implementasi untuk integrasi lokal, diperiksa pada 28 Oktober 2026. Ini bukan pernyataan siap produksi.

## Hasil pemeriksaan yang dijalankan

| Pemeriksaan                             | Hasil                                                   |
| --------------------------------------- | ------------------------------------------------------- |
| PHPUnit default (SQLite in-memory/unit) | Lulus: 51 tes, 225 assertion; 16 tes dilewati, total 67 |
| PHPStan level 7                         | Lulus, 0 error; tanpa baseline/penurunan level          |
| Vue/TypeScript `npm run types:check`    | Lulus                                                   |
| Format dan lint `npm run check`         | Lulus, 0 warning dan 0 lint error                       |
| PHP Pint `--dirty --test`               | Lulus                                                   |
| Build frontend `npm run build`          | Lulus, 3459 modul; hasil di `public/build`              |
| Composer validate                       | Lulus; lockfile selaras                                 |

Lingkungan verifikasi: PHP 8.3.6, Laravel 13.39.0, Node.js 24.22.1. Dependency dikunci di composer.lock dan package-lock.json. Smoke test menggunakan data sintetis. Tes yang dilewati mencakup fitur starter yang dinonaktifkan dan administrasi yang memerlukan PostgreSQL. Suite PostgreSQL terpisah tidak dijalankan.

## Cakupan bukti

- Alur laporan → temuan → saran → bukti → review → finalisasi → close/reopen, termasuk konflik versi dan perubahan yang membatalkan penilaian.
- Perhitungan nominal eksak, batas nilai, pemisahan nilai pengajuan/review/final, serta rekomendasi nonkeuangan.
- Pembatasan scope, prasyarat permission, kebijakan TOTP dan pembatasan akses saat aktivasi wajib.
- CRUD administrasi, pemetaan permission, penggantian satu assignment aktif, akun berbasis pegawai, pengaturan identitas dan publikasi konten.
- Ekspor laporan privat melalui job, format CSV, dan pencabutan hak unduh setelah permission dicabut.
- Sanitasi informasi sensitif dalam audit.

Hasil tes hanya membuktikan skenario yang dijalankan; bukan seluruh kemungkinan penggunaan.

## Pemeriksaan lanjutan di lingkungan lokal

1. Pasang dependency dari lockfile; buat PostgreSQL baru dan jalankan migration/seed/bootstrap sesuai README.
2. Jalankan `php artisan test --configuration=phpunit.postgres.xml` pada database khusus berakhiran `_test`. Suite memakai migrate:fresh dan menghapus isi database pengujian.
3. Periksa constraint, partial unique index satu assignment aktif, serta transaksi dan row lock pada PostgreSQL. Uji persaingan pengiriman/review/finalisasi/close dan penggantian akses serentak. Smoke SQLite tidak menggantikan pemeriksaan ini.
4. Lakukan UAT di browser desktop dan ponsel: navigasi keyboard, form/dialog, upload/unduh, seluruh role/scope, TOTP QR/recovery/reset, data kosong dan error. Pemeriksaan visual browser belum dijalankan pada paket ini.
5. Uji worker, scheduler, email melalui SMTP riil, kedaluwarsa ekspor, retensi dry-run/arsip, dan kegagalan dependensi. Email masuk inbox, monitoring eksternal, dan failover belum diverifikasi.
6. Lakukan uji beban, review keamanan independen, backup/restore database/berkas/APP_KEY, dan verifikasi hak database sebelum produksi.

PostgreSQL tersedia sebagai target implementasi, tetapi server pengujian tidak dapat diinisialisasi pada lingkungan build ini. Database pengguna tidak dihubungi dan tidak disertakan dalam arsip.

## Penyesuaian dan batas integrasi

- ID bigint menggantikan usulan UUID dalam ERD; nominal numeric(24,2).
- Satu role pada satu assignment aktif, dengan permission role yang dapat dipetakan ulang melalui UI.
- Validasi tipe/ukuran berkas telah disediakan; pemindaian antivirus memerlukan integrasi lokal.
- Log JSON/heartbeat internal tersedia; pengumpulan log dan peringatan eksternal memerlukan konfigurasi infrastruktur.
- Graphify belum dapat diperbarui: koneksi tidak memiliki workspace yang tersedia/terpilih. Dokumen rancangan dan status ini disertakan sebagai catatan proyek yang dapat dibaca kembali.

Source asli SIP-TUNTAS tidak ditimpa. Paket ini adalah aplikasi baru untuk database baru; migrasi data CodeIgniter lama tidak disediakan karena data riil diarahkan untuk diinput ulang.

## Verifikasi koreksi nama SIP-TUNTAS (28 Oktober 2026)

Command Artisan dan scheduler memakai prefix `sip-tuntas:`, konfigurasi memakai
`config/sip-tuntas.php`, dan variabel lingkungan memakai `SIP_TUNTAS_`.
PHPUnit: 51 lulus, 225 assertion, 16 dilewati. PHPStan: 0 error.
TypeScript dan build frontend lulus. Composer validate dan Pint pada command,
konfigurasi, serta scheduler yang diubah lulus. Retensi dry-run pada PostgreSQL
lokal berhasil tanpa mengubah event atau berkas.

Nama file migration schema awal dipertahankan agar instalasi yang sudah pernah
bermigrasi tidak menjalankan ulang pembuatan schema. Nilai nama situs atau
pengirim SMTP yang sudah tersimpan perlu diperbarui melalui pengaturan platform.

## Perbaikan dashboard admin dan sidebar

Dashboard sekarang tersedia untuk assignment aktif tanpa memberikan akses
ringkasan audit di luar permission. Monitoring tetap memakai `/operations`.
Regression test dibuktikan gagal sebelum perbaikan, lalu lulus.
Suite terbaru: 54 lulus, 16 dilewati, 263 assertion. TypeScript, lint/format,
build, Pint terarah dan PHPStan lulus. Pemeriksaan browser terpisah diarahkan
ke login; tampilan dashboard setelah login belum diverifikasi.

## Konsistensi komponen admin — tahap awal

ActionButton menggunakan primitive Button bersama; ContentSection dan StatItem
menyatukan panel dashboard dan statistik. Dashboard, tombol pada halaman
administrasi, serta tombol/statistik Monitoring sudah dimigrasikan.
TypeScript, lint/format dan build lulus; 10 tes terkait lulus, 84 assertion.
Render SSR memverifikasi submit, cancel, disabled, tautan tanpa nested button,
variant danger, statistik nol, heading dan slot section. Detector: 0 temuan.
Pemeriksaan visual dashboard sesudah login belum dilakukan. Dokumentasi berada
di `docs/design-system.md`. Field, tabel dan dialog belum dimigrasikan.

## Konsistensi komponen admin — tahap kedua

FormField menyatukan label, hint, error, aria-invalid dan aria-describedby.
ModalDialog dipakai pada tiga dialog administrasi dengan ID judul/deskripsi
unik. DataTable dipakai pada Admin, Dashboard dan Monitoring, dengan caption,
header kolom, empty state dan pembungkus scroll yang dapat difokuskan.

TypeScript, lint/format dan build lulus; suite PHP 54 lulus, 16 dilewati,
263 assertion. Detector impeccable pada enam target yang diubah: 0 temuan.
SSR memverifikasi hubungan label/hint/error dan state bersih, ID dialog unik,
serta tabel kosong/berisi. Preview browser dengan data sintetis memverifikasi
buka dialog, fokus awal, pesan error, pemulihan setelah input, Escape, Batal,
dan pengembalian fokus ke pemicu. Server preview sudah dihentikan.
Pengujian browser pada halaman aplikasi setelah login dan viewport mobile
belum dilakukan; preview fungsional tidak menguji CSS aplikasi yang lengkap.
Bukti preview pada saat pemeriksaan berupa screenshot sementara; berkas tersebut tidak dipertahankan dalam repository.

## Penyelesaian konsistensi komponen — tahap ketiga dan final

StatusBadge menyatukan status Dashboard, Monitoring, Reports, dan Findings.
ActionButton diterapkan pada form Evidence, Review, Finalization, dan
FindingFields. Notice dan CheckGroup tersedia untuk pesan dan grup checkbox
yang memerlukan hubungan aksesibilitas konsisten. Detector impeccable final
untuk komponen domain serta halaman Admin, Dashboard, Monitoring, Reports, dan
Findings menghasilkan 0 temuan.

Verifikasi akhir: `npm run check`, `npm run types:check`, `npm run build`,
PHPUnit 54 lulus/16 dilewati/263 assertion, PHPStan 0 error, dan Pint/format
lulus. Pemeriksaan render sebelumnya mencakup desktop preview, dialog, fokus,
Escape, Batal, error, empty state, dan field terisi. Tampilan aplikasi riil
setelah login pada desktop/mobile, dark mode, dan semua breakpoint belum dapat
dibuktikan dalam browser karena sesi pengujian tidak memiliki kredensial.

## Token warna light/dark

Token tema diperbaiki pada `resources/css/app.css` dengan palet indigo navy,
ungu, cyan, oranye, dan merah yang konsisten dengan referensi visual. Seluruh
token panel, teks, input, border, focus ring, sidebar, popover, chart, dan
destructive memiliki nilai light serta dark. Default primary aplikasi berubah
ke `#7627e8`; nilai tema yang tersimpan tetap dapat mengoverride primary light.
HTML background inline dan fallback middleware juga mengikuti token baru.

Verifikasi setelah perubahan tema: lint/format, TypeScript, build, PHPUnit
54 lulus/16 dilewati/263 assertion, dan PHPStan 0 error. Browser runtime dengan
sesi login belum tersedia, sehingga kontras aktual pada setiap halaman dan
breakpoint perlu dikonfirmasi saat UAT.
