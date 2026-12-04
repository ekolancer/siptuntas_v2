# Rencana optimasi pesan validasi dan penanganan error

> **Jenis dokumen:** Rencana implementasi dan penerimaan
>
> **Status:** Draft, belum diimplementasikan
>
> **Pemilik:** [TBD: penanggung jawab implementasi dan penerimaan]
>
> **Terakhir diperbarui:** 3 Desember 2026
>
> **Baseline source:** `b8deaef`
>
> **Dokumen terkait:** [Indeks rancangan](README.md), [Portal dokumentasi](../README.md)

## 1. Tujuan dan batas perubahan

Pengguna mengetahui tindakan yang gagal, alasan aman yang tersedia, dan langkah berikutnya. Kegagalan koneksi tidak boleh dinyatakan sebagai penolakan pasti jika server mungkin sudah menyelesaikan tindakan.

Lingkup awal: antrean/status ekspor, pemuatan/perubahan status notifikasi, serta kontrak pesan aman untuk kedua alur tersebut. Pemeriksaan aksesibilitas dan interaksi handler global dilakukan terarah, bukan penulisan ulang seluruh formulir.

Tetap dipertahankan:

- Validasi backend sebagai pemeriksaan utama; validasi frontend sebagai bantuan pengguna.
- Judul “Periksa kembali isian Anda”, rincian kesalahan, dan tautan fokus ke kolom.
- Tampilan, warna, tata letak, dan komponen yang sudah digunakan aplikasi.
- Penanganan Inertia global dan halaman HTTP standar sebagai fallback (pesan cadangan).
- Batas waktu ekspor, pembatalan request, dan pemeriksaan ekspor yang sudah diketahui ID-nya.
- Pembatasan akses, kepemilikan ekspor/notifikasi, dan mode impersonasi hanya-baca.

Tidak termasuk: migrasi database, penggantian pustaka request, framework error baru, perubahan aturan bisnis, penambahan antrean ulang otomatis, atau perombakan seluruh respons API.

## 2. Bukti baseline

Graphify digunakan sebagai peta, lalu perilaku berikut diperiksa langsung pada source baseline:

| Area                | Source                                                                                  | Perilaku terverifikasi                                                                                                                                                     |
| ------------------- | --------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Ekspor              | [Reports/Index.vue](../../resources/js/pages/Reports/Index.vue)                         | Respons HTTP gagal pada antrean/status menjadi pesan umum. Respons sukses dengan `status: failed` juga memakai pesan tetap. ID ekspor disimpan untuk pemeriksaan lanjutan. |
| Endpoint ekspor     | [ExportController.php](../../app/Http/Controllers/ExportController.php)                 | Antrean JSON sukses memakai HTTP 202; status mengembalikan ID dan status. Validasi serta otorisasi dapat menolak request.                                                  |
| Notifikasi          | [NotificationBell.vue](../../resources/js/components/NotificationBell.vue)              | Respons gagal menggunakan pesan lokal. Error menetap dengan `role="alert"`; tombol “Coba lagi” memuat ulang daftar, bukan mengulangi PATCH.                                |
| Endpoint notifikasi | [NotificationController.php](../../app/Http/Controllers/NotificationController.php)     | Penandaan dibaca dibatasi pada notifikasi pengguna; perubahan saat impersonasi ditolak.                                                                                    |
| Ringkasan formulir  | [WorkspaceValidation.vue](../../resources/js/components/shared/WorkspaceValidation.vue) | Sudah memiliki `role="alert"`, daftar kesalahan, serta fokus ke kolom/proxy kontrol. Tidak perlu membangun ulang fitur ini.                                                |
| Handler global      | [flashToast.ts](../../resources/js/lib/flashToast.ts)                                   | Menangani event Inertia, deduplikasi toast, dan hasil mutasi yang tidak pasti saat gangguan jaringan. Bukan handler otomatis untuk `fetch`.                                |
| HTTP                | [bootstrap/app.php](../../bootstrap/app.php)                                            | Respons JSON tidak melewati penggantian halaman error. Halaman HTML/Inertia menggunakan teks standar; respons server error memiliki referensi.                             |

Referensi baris Graphify dapat tertinggal; source menjadi acuan implementasi. Dokumen ini tidak menyatakan seluruh alur telah diuji browser. Hasil 9 tes/86 assertions berasal dari laporan sebelumnya, bukan eksekusi ulang dalam penyusunan rencana ini.

## 3. Kebijakan pesan

| Kondisi                                              | Penyajian yang dituju                                                              | Tindakan pengguna                                                        |
| ---------------------------------------------------- | ---------------------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Validasi isian                                       | Detail kolom yang aman, ditambah ringkasan bila relevan                            | Perbaiki kolom yang disebut                                              |
| Penolakan bisnis yang dikenal                        | Pesan aman sesuai kode error stabil                                                | Ikuti instruksi spesifik                                                 |
| 401 atau sesi berakhir/419                           | Pesan sesi, tanpa menganggap aksi pasti belum terjadi                              | Masuk kembali; periksa hasil sebelum mengulang mutasi                    |
| 403                                                  | Pesan akses standar, atau alasan aman yang secara eksplisit disediakan             | Hubungi pihak berwenang bila perlu; jangan membuka data/kepemilikan lain |
| 404                                                  | Pesan objek tidak tersedia; jangan mengungkap keberadaan objek milik pengguna lain | Muat ulang daftar/periksa pilihan                                        |
| 429                                                  | Pesan pembatasan request; gunakan `Retry-After` bila valid                         | Tunggu sebelum mencoba lagi                                              |
| 500/503 atau kode tidak dikenal                      | Pesan umum per operasi; referensi gangguan bila tersedia dan aman                  | Coba lagi sesuai jenis operasi/hubungi dukungan                          |
| Jaringan putus, timeout, HTML, atau JSON tidak valid | Fallback tetap terbaca dan sesuai operasi                                          | GET dapat diperiksa ulang; hasil mutasi mungkin belum diketahui          |
| Komponen dilepas/request dibatalkan                  | Tidak menampilkan error baru dari request lama                                     | Tidak ada                                                                |

Aturan kontrak yang diusulkan:

- Gunakan kode error stabil untuk kasus yang memang membutuhkan alasan bisnis spesifik. Nama kode final ditetapkan setelah memeriksa sumber penolakan endpoint.
- Backend menyediakan pesan khusus pengguna melalui field yang ditetapkan untuk pesan publik; frontend hanya menerimanya pada kode/status yang disetujui. Nama field harus konsisten pada endpoint yang disentuh, bukan migrasi global.
- Field `message` generik Laravel bukan bukti bahwa isinya aman. Jangan menampilkan exception mentah, SQL, stack trace, path server, token, atau HTML respons.
- Error per kolom memakai struktur `errors` yang sudah tersedia, hanya untuk validasi yang diketahui. Jangan mengambil seluruh payload atau mengubah objek arbitrer menjadi teks.
- Periksa bentuk, tipe, isi kosong, dan panjang pesan publik. Render sebagai teks biasa, bukan `v-html`. Respons tidak dikenal selalu menggunakan fallback.
- Pertahankan status HTTP dan header relevan. Respons sukses yang sudah ada tidak diubah tanpa kebutuhan.
- Gunakan fungsi kecil bersama hanya untuk parsing/pemilihan pesan yang benar-benar dipakai ekspor dan notifikasi. Tidak menambah HTTP client, kelas, atau dependensi baru.

## 4. Tahapan implementasi

Prioritas P1 berarti celah inti yang dikerjakan pertama; P2 berarti penyempurnaan terarah. Tidak ada bukti dalam pemeriksaan ini yang menetapkan masalah P0.

| ID  | Prioritas | Pekerjaan                                                                                                                                                                 | Ketergantungan | Kriteria penerimaan                                                                                                                                                                                 |
| --- | --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| T1  | P1        | Kunci matriks respons endpoint ekspor/notifikasi: sukses, validasi, autentikasi, akses, pembatasan, server error, serta middleware yang menghasilkan respons              | Tidak ada      | Setiap kasus memiliki status, sumber pesan, tingkat keamanan, dan tindakan pengguna yang jelas. Catat jalur redirect ke login bila ditemukan.                                                       |
| T2  | P1        | Tetapkan kontrak pesan publik terbatas, lalu tambahkan pemilih/parsing pesan kecil bersama. Tambahkan respons publik hanya untuk penolakan bisnis yang membutuhkan detail | T1             | Pesan yang dikenal tampil; payload salah, HTML, JSON rusak, dan exception memakai fallback. HTTP umum tidak disamakan dengan hasil mutasi yang tidak pasti.                                         |
| T3  | P1        | Terapkan pada antrean dan pemeriksaan status ekspor di [Reports/Index.vue](../../resources/js/pages/Reports/Index.vue)                                                    | T2             | Penolakan pasti menjelaskan penyebab aman. Koneksi putus saat POST tetap menyatakan hasil belum diketahui. ID ekspor yang diketahui tetap dapat diperiksa. Tidak membuat ekspor baru otomatis.      |
| T4  | P1        | Terapkan pada refresh, tandai satu, dan tandai semua di [NotificationBell.vue](../../resources/js/components/NotificationBell.vue)                                        | T2             | Pesan membedakan gagal memuat, gagal mengubah, dan status belum pasti. Daftar lama tidak dihapus saat refresh gagal. Retry tetap memuat ulang untuk rekonsiliasi, bukan mengulang mutasi diam-diam. |
| T5  | P2        | Periksa aksesibilitas dan kepemilikan pesan pada komponen yang disentuh; perbaiki hanya celah yang terbukti                                                               | T3, T4         | Error menetap, terbaca pembaca layar, dapat dicapai keyboard, dan tidak berulang sebagai toast global. Mekanisme fokus formulir yang sudah ada tidak rusak.                                         |
| T6  | P1        | Jalankan tes terarah dan pemeriksaan browser, lalu lengkapi catatan hasil penerimaan                                                                                      | T3, T4, T5     | Seluruh kasus wajib di bagian 5 lulus; perilaku sukses, izin akses, dan mode hanya-baca tetap sama.                                                                                                 |

Tes ditulis bersama T2–T5; T6 merupakan verifikasi gabungan, bukan penundaan penulisan tes sampai akhir. T3 dan T4 dapat dikerjakan terpisah setelah T2. Handler global dan halaman HTTP hanya diubah jika T1/T5 membuktikan kebutuhan; jangan meneruskan semua exception sebagai alasan publik.

## 5. Rencana pengujian

### Tes otomatis terarah

Gunakan tes dan runner proyek yang sudah ada. Tidak menambah framework hanya untuk perubahan ini.

- Tambahkan kasus endpoint yang relevan pada [ExportOptimizationTest.php](../../tests/Feature/ExportOptimizationTest.php) dan [NotificationOptimizationTest.php](../../tests/Feature/NotificationOptimizationTest.php): penolakan aman, struktur respons, pembatasan kepemilikan, dan impersonasi tetap berlaku.
- Jalankan [HttpErrorResponseTest.php](../../tests/Feature/HttpErrorResponseTest.php) sebagai regresi fallback terpusat; tambah kasus hanya jika perilaku HTTP diubah.
- Sisakan satu pemeriksaan frontend yang dapat dijalankan untuk pemilih pesan bersama: pesan publik dikenal, kode tak dikenal, payload salah, JSON rusak/non-JSON, dan detail internal tidak tampil. Gunakan runner tersedia; bila belum ada runner frontend yang cocok, gunakan `node:test` bawaan dengan cara eksekusi TypeScript yang didukung runtime proyek, tanpa framework baru.
- Jalankan `npm run types:check`; lint terbatas pada berkas yang berubah. Jalankan build produksi bila komponen/runtime frontend diubah. Perintah akhir menyesuaikan runner yang tersedia, bukan menambah tooling.

### Skenario penerimaan browser

| Skenario wajib                                                | Hasil yang diharapkan                                                                    |
| ------------------------------------------------------------- | ---------------------------------------------------------------------------------------- |
| Ekspor sukses: antre, polling, selesai, unduh                 | Alur lama tetap berfungsi; tombol tidak macet                                            |
| Antrean ditolak dengan alasan publik dikenal                  | Alasan aman tampil dekat aksi ekspor                                                     |
| POST ekspor putus setelah dikirim                             | Tidak mengklaim “belum dibuat”; tidak antre ulang otomatis                               |
| Status ekspor gagal dimuat setelah ID diterima                | ID tetap tersedia untuk pemeriksaan ulang                                                |
| Job ekspor berstatus `failed`                                 | Pesan kegagalan aman; tidak membuka exception worker                                     |
| Notifikasi gagal dimuat lalu retry berhasil                   | Error pulih; daftar dan jumlah diperbarui                                                |
| PATCH notifikasi ditolak/putus lalu daftar dimuat ulang       | Pesan sesuai kondisi; hasil akhir mengikuti server                                       |
| Sesi berakhir atau respons login HTML                         | Fallback sesi/operasi tampil, bukan error parsing mentah                                 |
| Respons 403, 429, 500, JSON rusak, atau kode tak dikenal      | Fallback aman; tidak ada kebocoran atau error JavaScript yang tidak tertangani           |
| Navigasi keluar saat request berjalan                         | Tidak ada pesan usang dari operasi yang dibatalkan                                       |
| Keyboard, pembaca layar, layar sempit, tema yang tersedia     | Error dan retry dapat diakses; pesan panjang tidak merusak layout; tidak ada toast ganda |
| Formulir kosong dan error backend pada formulir representatif | Ringkasan, detail kolom, dan perpindahan fokus yang sudah ada tetap bekerja              |

Gunakan data uji dan simulasi respons lokal, bukan mengganggu endpoint produksi. Tes otomatis dan browser dicatat terpisah; klaim lulus hanya setelah eksekusi nyata.

## 6. Penyelesaian dan penerapan

Selesai bila:

- T1–T6 memenuhi kriteria penerimaan, termasuk fallback dan hasil mutasi yang tidak pasti.
- Tidak ada exception/payload internal yang ditampilkan sebagai pesan pengguna.
- Tidak ada request mutasi ulang otomatis atau perubahan otorisasi.
- Tidak ada regresi pada ekspor sukses, notifikasi, formulir representatif, dan halaman HTTP.
- Dokumentasi mencatat kontrak yang benar-benar diterapkan, perintah tes, hasil, serta batas verifikasi browser.

Urutan pengiriman: satu perubahan kontrak/pemilih pesan beserta tes, kemudian integrasi ekspor/notifikasi dan penerimaan. Bila backend dan frontend dirilis terpisah, kontrak publik harus bersifat tambahan dan backend dirilis lebih dahulu; frontend tetap toleran terhadap respons lama.

Rollback cukup mengembalikan perubahan kode terkait, tanpa migrasi database. Jangan menghapus atau mengulang job ekspor sebagai bagian rollback. Perubahan aksesibilitas di luar komponen yang disentuh menjadi pekerjaan terpisah hanya jika ditemukan bukti kebutuhan.

## 7. Hasil implementasi

- [x] T1: respons antre ekspor, status ekspor, daftar notifikasi, dan mutasi notifikasi diperiksa pada controller, service akses, middleware, dan tes terkait. Controller ekspor memvalidasi filter dan mengembalikan ID job; middleware autentikasi dapat mengarahkan request yang sesi-nya habis ke halaman login HTML.
- [x] T2: parser frontend menerima hanya `errors` untuk field ekspor yang diizinkan pada HTTP 422 JSON. Isi non-JSON, status lain, field lain, tipe/panjang tidak sesuai, dan JSON rusak memakai fallback. Tidak ada `message` backend mentah yang ditampilkan. Tidak ditambah kode error bisnis baru karena endpoint yang diperiksa belum memiliki kode tersebut.
- [x] T3: pesan ekspor membedakan validasi/akses, sesi, rate limit, kegagalan status, serta hasil POST yang tidak pasti. Tidak ada pengajuan ulang otomatis; polling berhenti pada penolakan.
- [x] T4: pesan notifikasi membedakan sesi, akses, objek hilang, rate limit, dan jaringan. Respons daftar salah bentuk ditangani tanpa menimpa daftar terakhir yang berhasil. Retry tetap melakukan pemuatan ulang.
- [x] T5: error tetap berada pada `role="alert"` yang sudah ada, tanpa toast duplikat atau perubahan tampilan. Tes backend menegaskan data notifikasi pengguna lain tidak terbaca/berubah. Pemeriksaan browser keyboard, breakpoint, dan halaman autentikasi tidak dilakukan menyeluruh.
- [x] T6: `npm run types:check`, tes parser Node, 28 tes backend/244 assertions, build produksi, dan `git diff --check` lulus. Browser lokal hanya memverifikasi halaman login terbuka dan submit kosong menampilkan ringkasan validasi; skenario ekspor/notifikasi belum diuji browser karena sesi pengguna terautentikasi tidak tersedia.

### Batas dan pekerjaan lanjutan

- Belum ada kode error bisnis publik yang stabil dari endpoint; detail bisnis baru dapat ditambahkan saat backend menetapkan kontrak aman dan kasus penolakannya.
- Parser JSON 422 aman dan dibatasi pada field antre ekspor. Status 403/429 memakai fallback lokal, bukan payload backend.
- Tes browser end-to-end untuk ekspor, notifikasi, retry, ukuran layar, keyboard, dan tema masih perlu dijalankan dengan akun uji.
- Detektor UI mengeluarkan dua peringatan `side-tab` pada [Reports/Index.vue](../../resources/js/pages/Reports/Index.vue), baris 475 dan 641, terkait garis aksen daftar laporan yang sudah ada sebelum perubahan. Tidak diubah karena di luar cakupan pesan error.

Perubahan mempertahankan aturan akses, status bisnis, dan jalur sukses yang ada. Tidak ada migrasi atau dependensi baru.
