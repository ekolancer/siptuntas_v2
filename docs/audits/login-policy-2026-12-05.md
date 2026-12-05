# Review implementasi kebijakan login dan sesi

Tanggal: 5 Desember 2026.

## Hasil review git changes

Perubahan awal sudah menyediakan pengaturan batas login dan sesi, middleware sebelum sesi dimulai, pesan limit, serta pemulihan CSRF. Implementasi dilanjutkan dengan perbaikan berikut:

- Sesi dicabut atau akun nonaktif mengembalikan JSON 401 untuk fetch, sehingga polling dapat menampilkan pemberitahuan sesi berakhir.
- Identifier login berupa array mendapat validasi 422 dan tetap terkena rate limit, tanpa kesalahan konversi string.
- Default pengaturan keamanan tambahan hanya dikirim kepada pengguna dengan akses bagian keamanan.
- Pesan kredensial salah memakai bahasa Indonesia, dengan pesan yang sama untuk akun tidak dikenal maupun password salah.
- Peringatan limit/sesi menggunakan token warna peringatan; petunjuk sesi menggunakan teks netral. Tipografi, jarak dan struktur mengikuti halaman yang sudah ada untuk mempertahankan konsistensi.
- Dua masalah tipe timestamp monitoring diperbaiki dengan `getTimestamp()`. Formatting pada dokumen rencana keamanan dan halaman monitoring dirapikan agar pemeriksaan repository lulus.

## Perilaku yang diterapkan

Pengaturan berada di **Pengaturan aplikasi → Keamanan akun**:

| Pengaturan               | Batas       | Default                              |
| ------------------------ | ----------- | ------------------------------------ |
| Maksimal request login   | 1–20        | 5                                    |
| Jendela pembatasan login | 1–60 menit  | 1 menit                              |
| Batas sesi tidak aktif   | 5–480 menit | SESSION_LIFETIME, biasanya 120 menit |

Penyimpanan memerlukan `security_policy.manage`, konfirmasi password, validasi server dan pencatatan audit. Perubahan berlaku pada request berikutnya. Menurunkan timeout dapat mengeluarkan sesi yang sudah melewati batas baru.

Pembatasan menghitung request login berdasarkan identitas dan IP. Respons JSON/HTML memakai 429 dan Retry-After; Inertia diarahkan kembali dengan pesan validasi dan toast waktu tunggu. Penghitung lama tidak dihapus ketika pengaturan berubah.

Polling notifikasi tidak memperpanjang sesi idle. Permintaan pengguna lainnya, termasuk menandai notifikasi dibaca, memperpanjang sesi. Ini mengukur request, bukan gerakan mouse atau pengetikan. Ingat saya dinonaktifkan di server dan UI agar cookie lama tidak memulihkan login setelah sesi habis.

Sesi kedaluwarsa ditolak sebelum aksi bisnis diproses. Sesi login yang berakhir otomatis mengarahkan pengguna ke halaman login, dengan pesan penyebabnya. HTTP 419 menawarkan muat ulang halaman; permintaan perubahan tidak diulang otomatis. Pada tab aktif, polling biasanya mendeteksi kedaluwarsa dalam sekitar 30 detik. Penjadwalan tab background oleh browser dapat menundanya. HTTP 419 dibedakan dari 401 karena token CSRF kedaluwarsa tidak selalu berarti autentikasi berakhir.

## Validasi otomatis

- PASS: `composer ci:check`, 243/243 tes backend dan 35/35 tes frontend, tanpa tes dilewati.
- PASS: PHPStan 0 temuan, Pint, pemeriksaan tipe frontend, formatting dan lint.
- PASS: `npm run build` dan `git diff --check`.
- Regresi mencakup izin, konfirmasi password, rentang nilai, audit, limit dan pemulihannya, normalisasi identifier, identifier malformed, remember cookie, TOTP tertunda, sesi idle, polling, penurunan timeout, pencabutan sesi, CSRF, dan storage sesi database.
- Tes database sesi memakai SQLite sementara dalam suite; tidak menjalankan migrasi atau perubahan pengaturan pada database aplikasi pengguna.

## Smoke test browser

- PASS: halaman login tampil di Arc.
- PASS: melalui browser in-app localhost, login sintetis keenam ditolak dan menampilkan waktu tunggu serta toast, tanpa pesan sukses palsu.
- PASS: setelah penambahan terjemahan, login sintetis menampilkan pesan kredensial Indonesia.
- Form penyimpanan pengaturan, dialog konfirmasi password, tampilan mobile, serta toast sesi kedaluwarsa belum menjalani click-through browser pada review ini. Kontrak server dan logika toast sudah diuji otomatis; hasil tersebut tidak dianggap sebagai verifikasi visual penuh.

## Acuan dan batas deployment

Skill context7-mcp telah dibaca, tetapi tool resolve-library-id/query-docs tidak tersedia dalam sesi ini. Rujukan pengganti adalah dokumentasi resmi [Laravel rate limiting](https://laravel.com/php/docs/13.x/rate-limiting), [Laravel session](https://laravel.com/php/docs/13.x/session), [Inertia CSRF](https://inertiajs.com/docs/v3/security/csrf-protection), serta source dependency terpasang.

Deployment multi-instance memerlukan cache dan storage sesi bersama. HTTPS dan cookie Secure tetap tanggung jawab konfigurasi deployment. Tidak ada pengaturan keamanan pada database aplikasi pengguna yang diubah melalui review ini. Percobaan browser sintetis mencatat kegagalan login dan penghitung rate limit sementara pada aplikasi lokal.
