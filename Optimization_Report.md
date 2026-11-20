# Optimization Report

## 1. Executive Summary

Rencana implementasi optimasi SIP TUNTAS untuk lima lingkup: OWASP Top 10, N+1, efisiensi query, tabel/database tidak terpakai, dan kode tidak digunakan. Ini pemeriksaan awal berbasis sumber untuk menyusun pekerjaan, bukan audit keamanan lengkap atau benchmark runtime.

Prioritas awal: baseline pengukuran dan matriks akses, menghilangkan query per baris pada ekspor/notifikasi, mengurangi pemuatan data dashboard, lalu cleanup berdasarkan bukti penggunaan. Tidak ada perubahan kode aplikasi, dependensi, atau database dalam tahap perencanaan ini.

Pemeriksaan awal menemukan pola query berulang. Pada implementasi lanjutan, dua celah A01 telah direproduksi dan diperbaiki lokal; status rinci ada di bawah. Belum ada tabel yang terbukti aman dihapus. Keberadaan nama tabel di migration awal bukan bukti tabel masih ada pada database aktif.

### Status terkini: Goal 1–5 selesai dalam cakupan repository

Pengguna memperjelas cakupan akhir: pemeriksaan cukup pada repository; implementasi deployment tidak termasuk goal. Berdasarkan batas tersebut, Goal 5 ditutup menggunakan bukti pemeriksaan lokal di bawah. Deployment/staging, HTTPS/proxy, browser pada lingkungan deployment, serta backup/restore operasional berada di luar acceptance goal ini dan tidak diklaim telah diuji. Penutupan ini bukan pernyataan kesiapan produksi.

Hasil akhir: PHPStan level 7 **0 diagnostic**; suite utama **181 tes, 1.785 assertion, 24 skipped**; PostgreSQL khusus pengujian **23 tes, 155 assertion**; pemeriksaan impor historis setelah perubahan terakhir **5 tes, 94 assertion**; Vue typecheck/build, Pint pada perubahan dan diff check lulus. Budget query ekspor/notifikasi tetap lulus. Catatan status lama pada bagian histori merekam kondisi saat itu dan tidak menggantikan penutupan ini.

Perbaikan lanjutan yang disetujui pengguna menuntaskan **93 → 0 diagnostic PHPStan level 7** tanpa baseline, ignore, atau penurunan level. Query dashboard dengan kolom alias kini memakai Query Builder `toBase()` agar hasil agregat menjadi row data, bukan model Finding dengan atribut semu. Lookup single-record organisasi dan impersonasi memakai `where(id)->first/firstOrFail`; transform payload laporan memakai model yang memang sedang diiterasi. Kontrak array/notifikasi/SLA/import diperjelas, grup dashboard diinisialisasi, persentase penyelesaian menangani penyebut nol dalam helper, dan setter SLA tanpa pemanggil/pembaca dihapus. Seeder memeriksa keberadaan ID parent secara eksplisit. Null coalesce dan kondisi redundant disederhanakan tanpa mengubah izin akses.

Verifikasi sesudah perbaikan: PHPStan seluruh scope konfigurasi exit 0; suite utama 181 tes, 1.785 assertion, 24 skipped, exit 0; PostgreSQL 23 tes, 155 assertion, exit 0 saat berjalan sendiri. Run paralel kedua suite sempat gagal pada jumlah file fake; ulang PostgreSQL terpisah lulus. Kedua suite memakai storage fake bersama sehingga jangan jalankan bersamaan pada workspace yang sama. Pint diterapkan pada file perubahan; diff diperiksa. CI existing `composer ci:check` meneruskan ke `composer test` yang sudah menjalankan PHPStan. Database dev tidak dimigrasikan. Staging/HTTPS/browser/backup-restore operasional belum diverifikasi dan dikeluarkan dari acceptance berdasarkan klarifikasi cakupan pengguna.

#### Histori verifikasi sebelum perbaikan PHPStan

Goal 5 disetujui pengguna 20 November 2026. Suite utama: 181 tes, 1.785 assertion, 24 skipped, exit 0. Vue typecheck dan build lulus. PHPStan seluruh repository: **93 diagnostic, exit 1**; gate ini belum selesai. Suite PostgreSQL dijalankan pada database khusus `sip_tuntas_test`, bukan database dev. Run pertama menemukan expectation exception lama pada test proteksi akar organisasi; diperbaiki menjadi ValidationException beserta pesan proteksi yang spesifik, tanpa mengubah perilaku aplikasi.

Benchmark ulang mempertahankan SELECT dashboard 32 dan laporan 26; pada 1.000 temuan p50 61,791 ms dan 2,464 ms. Run dilakukan bersamaan pemeriksaan lain sehingga latency tidak sebanding langsung dengan baseline proses tunggal Goal 3. Budget notifikasi returned/finding/management tetap 5/6/51, 5/5/50, 5/6/51; command SLA 15/16/61 dan ekspor 18/18/31 untuk 10/100/1.000. Kelompok benchmark: 15 tes, 205 assertion lulus. Tidak mengklaim staging/HTTPS/browser/backup-restore sudah diverifikasi. Goal 5 dan keseluruhan program belum selesai sampai gate tersebut ditangani.

Suite PostgreSQL setelah koreksi expectation: **23/23 tes, 155 assertion, exit 0**. Migration termasuk index Goal 3 berhasil diterapkan oleh suite pada database test. Database dev tidak dimigrasikan. `git diff --check` lulus.

### Histori penutupan Goal 4

Goal 4 disetujui pengguna pada 20 November 2026. Inventaris tabel memakai sumber migration dan metadata PostgreSQL lokal secara read-only. Tidak ada baris bisnis dibaca, migration dijalankan, tabel di-drop, atau data diubah. Semua tabel inti yang terdaftar migration ada di metadata DB saat ini; tabel modul yang tampak tak terpakai sudah tidak ada karena migration pensiunnya sudah berstatus `Ran`.

`employee_trainings` tidak ada di schema aktif setelah `2026_11_07_000001_remove_training_module`; tabel konten/persuratan `news_articles`, `documents`, `correspondence_items`, dan `correspondence_dispositions` tidak ada setelah `2026_11_06_000001_remove_publication_and_correspondence_modules`. Ini bukan kandidat drop baru. Tabel framework juga tetap dipakai: session/password reset di konfigurasi Laravel, cache lock untuk cache/scheduler, serta jobs/job_batches/failed_jobs pada konfigurasi queue dan halaman operasional. Tidak ditemukan tabel bisnis yang aman dihapus berdasarkan bukti sekarang.

Cleanup kode menghapus cabang UI diklat yang tak terjangkau dan fallback ekspor persuratan dari `resources/js/pages/Admin/Index.vue`. `AdministrationController::definition()` hanya menerima `organizations`, `employees`, `users`, dan `roles`; tes existing menegaskan `/administrasi/trainings` 404; migration menghapus tabel/permission tersebut. Label audit historis diklat tetap disimpan agar catatan lama tetap dapat dibaca. Scan referensi statis PHP tidak menemukan class tanpa referensi selain command console yang dipanggil lewat auto-discovery/signature. `PlaceholderPattern.vue` tidak punya pemakai statis, tetapi tetap ditahan karena tercantum di manifest checksum historis; tidak ada analyzer Vue file-unused terpasang. Tidak ada dependency yang dihapus.

- `npm run types:check`: lulus. `npm run build`: lulus, 3.597 modul; enam pemeriksaan warna yang menjadi bagian script build lulus. Laravel suite tidak dijalankan setelah cleanup Vue; backend tidak berubah pada Goal 4.
- Status migration lokal menunjukkan seluruh migration pensiun modul sudah `Ran`; index `finding_returns_latest_lookup` dari Goal 3 masih `Pending`. Tidak menerapkan migration di DB aktif.
- Batasan: inventaris schema hanya membuktikan keadaan metadata DB lokal saat ini. Pemakaian oleh konsumen eksternal, replikasi/warehouse, retention dan backup historis tidak dapat dipastikan dari source/schema; karena itu tidak ada penghapusan database.

Rollback Goal 4: pulihkan `resources/js/pages/Admin/Index.vue` dari diff Goal 4. Tidak ada perubahan schema/data untuk di-rollback.

**Checkpoint:** Goal 5 (regression menyeluruh, benchmark ulang, dan validasi staging) menunggu konfirmasi eksplisit. Goal 5 mencakup validasi migration PostgreSQL Goal 3 di lingkungan yang sesuai.

### Histori Goal 3 — optimasi dashboard berbasis profiling dan EXPLAIN

Pengguna menyetujui Goal 3 pada 20 November 2026. Perubahan dashboard/query/index lokal telah diterapkan dan dibandingkan dengan baseline fixture yang sama.

`DashboardController` kini mengambil hanya return terbaru per finding/destination memakai `MAX(id)` dan menggunakan `finding_returns_latest_lookup (finding_id, destination, id)`. Sebelum perubahan, EXPLAIN SQLite menunjukkan `SCAN finding_returns` pada subquery grup dan query SLA reminder. Sesudah migration, kedua plan memakai indeks (`COVERING INDEX` untuk lookup ID terbaru; indeks komposit untuk finding + destination). Dashboard juga memakai daftar finding/unit dari `itemRows` yang sudah dibaca, menghilangkan satu query SELECT dan materialisasi hasil finding terpisah. Temuan non-archived yang dipakai dashboard mempunyai rekomendasi aktif sesuai invariant migration `2026_11_02_000001_enforce_single_active_recommendation`.

| `/dasbor?year=2026`, 1.000 temuan sintetis | Baseline | Sesudah | Perubahan |
|---|---:|---:|---:|
| SELECT/request | 33 | 32 | -1 |
| p50 lima sampel | 55,340 ms | 50,567 ms | -8,6% |
| p95 lima sampel | 55,746 ms | 50,975 ms | -8,6% |
| `/laporan?year=2026` SELECT, 1.000 temuan | 26 | 26 | tidak berubah |

Waktu merupakan hasil lokal SQLite/PHP yang sensitif variasi run; bukan klaim peningkatan produksi. Peak memory bervariasi dan tidak diklaim membaik. EXPLAIN berlaku pada SQLite fixture; rencana PostgreSQL produksi/staging belum diverifikasi. Tidak ditambah index spekulatif pada tabel lain.

- Verifikasi: `OptimizationBaselineTest` + `DashboardAnalyticsTest`: **7 test, 331 assertion, exit 0**; hasil agregat dashboard/report tetap sama. EXPLAIN setelah migration memakai indeks baru pada kedua query `finding_returns` yang diperiksa. Suite penuh: **181 test, 1.785 assertion, 24 skipped, exit 0**. Pint dan `git diff --check` lulus. PHPStan pada dashboard tidak bersih (36 temuan statis pada file itu, banyak terkait hasil select/query dinamis); tidak diklaim lulus.
- Rollback Goal 3: revert perubahan query `DashboardController` serta migration index baru sebagai satu perubahan; jalankan migration `down` sebelum menghapus migration pada lingkungan yang sudah menerapkannya. Tidak ada database aktif atau staging yang dimigrasikan.

Pengguna menyetujui **Lanjut ke Goal 2** melalui jawaban konfirmasi pada 20 November 2026. Izin tersebut mencakup ekspor dan notifikasi; bukan persetujuan Goal 3. Implementasi Goal 2 selesai lokal dan bukti akhir dicatat di sini. Lima-goal keseluruhan belum selesai.

Perubahan Goal 2 hanya pada `AccessService`, `BusinessNotificationService`, command `SipTuntasSlaNotifications`, test `NotificationOptimizationTest`, dan laporan ini. Pekerjaan Goal 1 yang telah staged dipertahankan; tidak melakukan commit, push, migration, penghapusan data, atau perubahan dashboard/index.

#### Hasil pengukuran SELECT

| Jalur / fixture | Sebelum, 10 / 100 / 1.000 | Sesudah, 10 / 100 / 1.000 |
|---|---|---|
| Notifikasi pengembalian PIC | 91 / 902 / 9.011 | 5 / 6 / 51 |
| Event temuan, actor dikecualikan | 82 / 892 / 9.001 | 5 / 5 / 50 |
| Notifikasi manajemen Eselon I | 111 / 1.102 / 11.011 | 5 / 6 / 51 |
| Command SLA, satu rekomendasi mencapai ambang | 101 / 912 / 9.021 | 15 / 16 / 61 |
| Ekspor finalized findings, regresi implementasi awal yang dipertahankan | 45 / 315 / 3.015 | 18 / 18 / 31 |

Angka adalah query SELECT, mengecualikan setup fixture dan write notifikasi yang diperlukan untuk setiap penerima. Untuk event temuan, populasi 10/100/1.000 mencakup actor; penerima aktual 9/99/999. Baseline notifikasi/SLA diukur ulang memakai salinan source Goal 1 dan test yang sama; seluruh budget gagal pada source lama lalu lulus pada implementasi baru. Baseline ekspor berasal dari run terdahulu; hasil sesudahnya diverifikasi kembali pada suite akhir Goal 2. Ini bukan benchmark latency produksi.

#### Cara perubahan menjaga akses

`AccessService::visibleFindingIdsForUsers` membaca assignment/role, unit aktif, permission dan finding beserta induk unit dalam empat SELECT per batch pengguna. Pembacaan finding memakai database saat batch diproses, bukan atribut model yang mungkin sudah stale. Setiap batch pemakai tetap maksimal 100 pengguna; input rekomendasi command juga berasal dari chunk maksimal 100. Hasil hanya array lokal yang dipakai pada batch tersebut, tanpa cache global/request/worker.

Validasi tipe scope diekstrak menjadi `validScope`, dipakai oleh assignment individual maupun batch. Aturan lama tetap: akun aktif, tepat satu assignment efektif pada role aktif, scope global tanpa unit, tipe/klasifikasi unit cocok, permission event dan findings.view, lalu scope finding. Assignment aktif dengan scope invalid tetap dihitung saat mendeteksi duplikasi; assignment pada role nonaktif atau valid_from masa depan diabaikan sebagaimana implementasi lama.

Semua tiga jalur BusinessNotificationService dan kelompok PIC pada command SLA menggunakan hasil batch. ID/event_key, isi pesan, pengecualian actor, penerima, dan insertOrIgnore tetap. `authorize` serta lock/read ulang untuk mutasi sensitif tidak memakai hasil batch dan tidak diubah menjadi cached authorization. Snapshot akses berlaku saat seleksi per batch; pengujian ini bukan bukti atomisitas terhadap pencabutan izin yang bersamaan di tengah satu batch.

#### Bug terkait yang turut diperbaiki

Cabang management overdue command gagal karena variabel `$notifications` tidak masuk closure use. Test baru mereproduksi Undefined variable, kemudian lulus setelah dependency tersebut diteruskan. Test memastikan manager Eselon I menerima event management, PIC/global tidak, notifikasi ambang tetap dikirim sesuai scope, dan pemanggilan ulang tetap terdeduplikasi. Perubahan memperbaiki jalur yang memang sudah dimaksudkan kode; tidak menambah kategori notifikasi baru.

#### Bukti verifikasi dan batasan

- Suite Unit/Feature pada source dan vendor workspace aktual: **181 test, 1.785 assertion, 24 skipped, exit 0**. Ekspor mempertahankan hasil decimal, formula escaping, checksum, snapshot finding, permission revoke/download dan cleanup failure dari Goal 1.
- PHPStan tiga file produksi Goal 2: exit 0. Pint empat file Goal 2: exit 0. `git diff --check`: exit 0. Tidak mengklaim PHPStan seluruh repository sudah bersih; error global dari tahap sebelumnya belum di-triage ulang.
- Query budget ketiga layanan notifikasi dan command SLA kini menjadi regression gate. Jumlah query bertambah per chunk, bukan per pengguna. Tidak menyebut total seluruh SQL konstan karena write per penerima tetap diperlukan.
- Matriks penerima memeriksa global, Eselon I/II dan handling inspectorate; scope/unit/role/akun tidak valid/nonaktif; permission hilang; revoked/future/duplicate assignment; actor; deduplikasi; perubahan scope/permission antar-operasi dengan AccessService yang sama. Test bulk multi-finding juga mencakup finding langsung pada Eselon I dan perubahan database ketika model lama masih berada di memori. Test command multi-finding memeriksa isi pesan dan URL tidak melintasi scope.
- Pengujian memakai SQLite memory, dummy data, tanpa jaringan, environment allowlist, write hanya pada disk scratch 512 MiB dan blok read .env/database/storage aktif. Memory guard PHP 512 MiB; tidak mengeklaim batas memori native macOS. Suite PostgreSQL/concurrency dan staging tetap gate lanjutan sebelum rilis.

Rollback Goal 2: kembalikan ketiga file produksi batch-access/notifikasi/command sebagai satu perubahan yang koheren; tidak perlu migration atau pemulihan data. Jangan mengembalikan perbaikan keamanan maupun dependency Goal 1. Volume scratch dilepas setelah seluruh proses selesai.

**Checkpoint:** Goal 3 (optimasi dashboard, query/index berdasarkan profiling dan EXPLAIN) menunggu persetujuan pengguna. Tidak memulai Goal 3 dari kelanjutan otomatis chat.

### Histori penutupan Goal 1

Baseline performa, pemeriksaan OWASP pada source lokal, perbaikan temuan yang direproduksi dan patch dependency telah selesai dikerjakan untuk Goal 1. Ini bukan deklarasi aplikasi siap rilis: pemeriksaan konfigurasi server dan PostgreSQL/staging tetap bagian gate lanjutan. Seluruh lima goal optimasi belum selesai.

| Kriteria Goal 1 | Bukti akhir | Hasil |
|---|---|---|
| Baseline yang dapat diulang | OptimizationBaselineTest: dashboard/daftar laporan 100 dan 1.000 temuan; lima sampel sesudah warm-up; hitungan query, p50/p95 dan peak; total uang diverifikasi. Notifikasi 10/100/1.000 penerima, ekspor 10/100/1.000 temuan | Selesai; angka adalah fixture lokal, bukan produksi |
| Sepuluh kategori OWASP ditelaah | Matriks Section 10 memetakan sumber, kontrol, reproduksi, hal yang tidak berlaku pada konfigurasi saat ini dan hal yang perlu bukti deployment | Selesai sebagai audit source; tidak mengeklaim semua konfigurasi produksi terverifikasi |
| SEC-001 / SEC-002 ditangani | Negative tests ekspor dan impor gagal sebelum fix, lulus sesudah; redaksi root/nested dan pengecekan izin saat download | Fixed locally |
| Audit perubahan kredensial sesuai FR-03 | SecurityController::update mencatat users.password_changed di transaksi yang sama; test normal/redaksi dan audit-failure rollback | Fixed locally; gap audit A09 (SEC-003), bukan klaim pencurian password |
| Patch dependency tervalidasi | Tujuh patch dipasang dahulu di salinan disposable lalu workspace lokal. 141 versi installed cocok dengan lock; Composer audit installed dan locked exit 0, advisories/abandoned kosong; OSV lock 452 pasangan tanpa hasil | Selesai pada feed/tanggal pemeriksaan; bukan jaminan zero-day |
| Integrasi lokal sesudah patch | Suite Unit/Feature pada source dan vendor workspace aktual: 174 test, 1.718 assertion, 24 skipped, exit 0 | Lulus untuk suite tersebut; skipped bukan test lulus |
| Static/style pada perubahan | PHPStan empat file produksi exit 0; Pint sembilan file exit 0; git diff --check exit 0; composer validate exit 0 | Lulus untuk scope perubahan |
| Dev server dan data | HEAD /login pada port 8000 sesudah integrasi HTTP 200; tidak menjalankan migration/seeder/key generation pada workspace atau database aktif | Pemeriksaan ketersediaan dasar lulus, bukan E2E |

Batasan yang tetap terbuka sebelum rilis: 95 error analisis statis repository yang ditemukan pada run awal (belum di-triage ulang), suite PostgreSQL/concurrency, browser/E2E, HTTPS/proxy/header/cookie Secure pada staging, PHP-FPM dan CLI global operator, alert/retensi/backup serta kebijakan malware. Tidak ada finding Critical/High aplikasi yang telah direproduksi lalu dibiarkan terbuka; hal yang bergantung deployment diberi status Needs validation, tanpa severity yang dibuat-buat. Perbaikan CI/validasi menyeluruh belum dinyatakan selesai dan harus diselesaikan sebelum Goal 5 ditutup.

Rollback source memakai diff terpisah per perubahan. Untuk dependency, kembalikan lockfile ke versi sebelumnya dan jalankan Composer install tanpa script/plugin; backup vendor sebelum patch tersedia sementara dalam image scratch sesi. Tidak ada schema atau data yang perlu di-rollback. Tidak ada commit/push/deployment remote yang dilakukan.

**Checkpoint pengguna:** minta konfirmasi sebelum Goal 2 (optimasi N+1 ekspor dan notifikasi). Pekerjaan berikutnya tidak boleh dimulai dari pesan kelanjutan otomatis saja. Catatan di bawah bersifat kronologis; status lama seperti vendor belum diperbarui dan Goal 1 masih berjalan tidak menggantikan hasil akhir ini.

### Aturan pengerjaan per goal, 20 November 2026

Sesuai arahan pengguna terbaru, lima tahap dikerjakan sebagai goal berurutan. Setelah satu goal selesai, sampaikan perubahan, hasil pemeriksaan, risiko/batasan dan status kriteria selesai; tunggu konfirmasi eksplisit pengguna sebelum memulai goal berikutnya. Kelanjutan otomatis chat bukan persetujuan melewati batas goal. Pemeriksaan dan perbaikan dalam goal yang sudah disetujui dapat dilanjutkan tanpa meminta izin ulang untuk setiap langkah rutin.

| Goal | Lingkup | Status / persetujuan |
|---|---|---|
| 1 | Baseline performa, audit OWASP Top 10:2025 dan perbaikan temuan tervalidasi | Selesai pada source/workspace lokal. Audit dan batasan dipetakan di penutupan Goal 1; bukan sertifikasi produksi. |
| 2 | Hilangkan N+1 pada ekspor dan notifikasi | Disetujui pengguna 20 November 2026 dan selesai lokal; hasil SELECT dan verifikasi ada di status terkini. |
| 3 | Optimasi dashboard, streaming, query/index berdasarkan profiling dan EXPLAIN | Selesai lokal 20 Nov 2026; uji fixture SQLite lulus. EXPLAIN PostgreSQL/staging masih terbuka sebagai validasi Goal 5. |
| 4 | Inventaris dan cleanup tabel/database serta kode tidak terpakai | Selesai lokal 20 Nov 2026; tidak ada tabel aktif yang terbukti aman dihapus. Cabang UI diklat unreachable dan fallback persuratan dihapus. |
| 5 | Regression repository dan benchmark ulang | Selesai dalam cakupan repository yang diklarifikasi pengguna; deployment tidak termasuk goal. |

Baseline tambahan notifikasi sebelum perubahan: 10/100/1.000 penerima menghasilkan 91/902/9.011 SELECT. `NotificationOptimizationTest` semula dibuat sebagai reproduksi query budget yang gagal. Untuk Goal 1, test kemudian dijadikan characterization baseline dan matriks penerima; pada histori Goal 1 budget optimasi belum diterapkan. Sesudah Goal 2 disetujui, budget diterapkan dan sudah lulus sebagaimana status terkini. Pada Goal 1 belum ada perubahan produksi pada AccessService, BusinessNotificationService, atau command SLA. Sesudah konfirmasi pengguna, ketiganya diubah bersama pada Goal 2. Test baseline ini belum menjadi gate lulus repository.

### Histori progres implementasi awal, 20 November 2026

Snapshot berikut dicatat sebelum Goal 2–4 selesai. Isinya dipertahankan sebagai histori pengukuran ekspor Goal 1, bukan status seluruh program saat ini.

| Requirement | Perubahan / bukti | Status |
|---|---|---|
| Q01, batch query ekspor | BuildReportExport::handle memakai chunk 250 dan batch finalization_items; regression test 10/100/1.000 temuan berfinalisasi | Confirmed lokal SQLite |
| Q04, stream output | CSV memakai php://temp lalu resource dikirim ke Storage; checksum dihitung dari stream; hasil CSV tidak lagi disalin ke string penuh | Confirmed melalui code inspection dan test checksum/size; benchmark peak memory khusus belum selesai |
| Integritas nilai / CSV | Test memeriksa 802.45 diakui dan 432.11 sisa dari baseline 1234.56, formula escaping, jumlah baris dan ID snapshot | Confirmed untuk fixture yang diuji |
| Permission dan scope antar-job | Revoke finalizations.view mengubah output menjadi Tidak ada izin; pindah scope menghilangkan temuan dari output berikutnya | Confirmed untuk skenario tersebut, bukan seluruh lifecycle akses |
| Kegagalan audit completion | Metadata di-rollback, status failed, file ekspor dibersihkan, stream ditutup di finally | Confirmed regression test |
| Suite Unit/Feature | 167 test, 1.575 assertion, 24 skipped, exit 0 | Partial; skipped dan suite Postgres belum tercakup |
| Analisis statis | PHPStan file BuildReportExport.php exit 0; analisis repository exit 1 dengan 95 error di luar file job yang diubah | Gate repository belum lulus; perlu triage tersendiri |
| Format | Pint pada job dan test terkait | Lihat hasil verifikasi terbaru saat perubahan berikutnya |

Baseline menggunakan job dari HEAD `da4711f` yang disalin ke scratch dan di-load sebelum PHPUnit, tanpa mengganti source aktif. Fixture finalisasi yang sama menghasilkan SELECT **45 / 315 / 3.015** sebelum perubahan dan **18 / 18 / 31** sesudah perubahan untuk 10 / 100 / 1.000 temuan. Regression test mendeteksi kegagalan baseline dan lulus pada implementasi baru. Hitungan mengecualikan setup fixture dan mencakup pembacaan job/audit saat handle; bukan klaim latency p95 produksi.

Pengujian berjalan dalam sandbox macOS, network denied, filesystem read-only kecuali scratch `storage/framework/testing/optimization`, environment allowlist, SQLite memory, memory PHP 512 MB, CPU 60 detik dan batas proses/file. Tidak mengakses database aktif. Perubahan pengguna yang terlihat staged pada awal pekerjaan tidak disentuh; HEAD berubah menjadi da4711f selama sesi dan tidak di-reset.

Sisa batasan ekspor: daftar `_finding_ids` tetap tumbuh sesuai jumlah temuan untuk revalidasi cakupan unduhan. Pemrosesan data dan payload CSV sudah per chunk/stream, tetapi total memori belum konstan. Pada run awal siklus pencabutan permission setelah CSV selesai dibuat belum diuji; negative test dan fix SEC-001 kemudian ditambahkan pada Goal 1 sebagaimana dicatat di bawah.

### Goal 1: hasil pemeriksaan lanjutan, 20 November 2026

**Status: masih berjalan.** Goal 2–5 belum mendapat persetujuan untuk dimulai. Tidak ada perubahan produksi pada notifikasi atau dashboard dalam sesi Goal 1 ini.

Baseline `OptimizationBaselineTest` menguji 100 dan 1.000 temuan keuangan dengan nilai 1.234,56 per rekomendasi, satu laporan APIP tahun 2026, assignment global, request Inertia dan satu warm-up sebelum lima sampel per endpoint. Assertions memverifikasi jumlah temuan/rekomendasi serta total uang; setup fixture tidak ikut hitungan query. Data berikut berasal dari run gabungan test terkait, bukan produksi:

| Endpoint | Temuan | SELECT per request | p50 (ms) | p95 sampel (ms) | Peak PHP bytes maksimum |
|---|---:|---:|---:|---:|---:|
| /dasbor?year=2026 | 100 | 33 | 10,478 | 11,638 | 69.543.696 |
| /dasbor?year=2026 | 1.000 | 33 | 61,942 | 62,985 | 74.488.792 |
| /laporan?year=2026 | 100 | 26 | 1,950 | 2,081 | 69.109.496 |
| /laporan?year=2026 | 1.000 | 26 | 2,205 | 2,320 | 69.118.616 |

p95 memakai nearest-rank dari lima sampel sehingga sama dengan sampel maksimum dan belum layak menjadi SLA. Peak mencakup framework, fixture dan state proses PHPUnit, bukan memori eksklusif endpoint. Profiling query juga memberi overhead. Untuk perbandingan Goal 3 gunakan command, fixture, PHP/engine/hardware dan warm-up yang sama, jalankan beberapa proses terpisah, dan tambahkan fixture beragam unit/status.

Baseline notifikasi `NotificationOptimizationTest` menghasilkan **91 / 902 / 9.011 SELECT** pada 10 / 100 / 1.000 calon penerima dengan scope Eselon II. Matriks pembanding memverifikasi global, Eselon I/II, inspektorat, salah scope, assignment ganda, revoked/future, role/unit/akun nonaktif, permission hilang, pengecualian actor, deduplikasi dan perubahan scope antar-event. Fixture ini sekarang bersifat characterization/baseline, bukan klaim bahwa budget query Goal 2 sudah lulus. Assertion budget optimasi baru diterapkan saat Goal 2 disetujui.

Dua finding A01 diperbaiki dan diuji:
1. **SEC-001: unduhan CSV sesudah izin finalisasi dicabut.** Sebelum perbaikan, CSV yang dibuat ketika izin tersedia masih dapat diunduh dengan HTTP 200 setelah `finalizations.view` dicabut pada assignment yang sama. Job sekarang mencatat `_includes_finalizations`; download mengecek izin yang diperlukan, `findings.view`, serta scope snapshot. Untuk ekspor lama tanpa metadata, pemeriksaan konservatif membutuhkan izin finalisasi; pengguna yang tidak memiliki izin itu perlu membuat ekspor baru. Bukti: `app/Http/Controllers/ExportController.php:71`, `app/Jobs/BuildReportExport.php:114`, dua negative tests pada `tests/Feature/ExportOptimizationTest.php:85` dan `:102`. Keduanya gagal dengan 200 sebelum fix dan lulus sesudahnya. Nilai dan cakupan CSV tidak diubah oleh fix ini.
2. **SEC-002: detail impor historis melewati izin bukti dan nilai finalisasi.** `FindingController` sebelumnya mengirim `evidence_link` dan `followup_amount` dalam props impor serta atribut rekomendasi meskipun section reguler dibatasi permission. Matriks akses menyatakan `evidence.view` untuk bukti dan `finalizations.view` untuk hasil final; ReportController juga sudah membatasi ringkasan nilai historis dengan izin finalisasi. Detail impor kini meredaksi tautan/nilai sebelum menyusun semua salinan payload. Negative test semula menampilkan URL dummy kepada akun tanpa `evidence.view`, kemudian lulus setelah fix; assertion tambahan memeriksa pencabutan izin dan salinan nested. Bukti: `app/Http/Controllers/FindingController.php:77-104`, `tests/Feature/HistoricalFindingImportTest.php:117`.

Klasifikasi kedua finding: **Medium, P1, fixed locally**; dampaknya terbatas pada data dalam scope pengguna yang lolos izin field, bukan bukti akses lintas unit atau pengambilalihan akun. Tidak mengklaim perbaikan sudah ter-deploy.

Verifikasi terbaru: **173 test, 1.712 assertion, 24 skipped, exit 0** pada suite Unit/Feature; Pint pada tujuh file yang disentuh exit 0; PHPStan pada tiga file produksi yang diubah (`BuildReportExport`, `ExportController`, `FindingController`) exit 0; `git diff --check` exit 0. Test Postgres, browser, staging, audit advisory menyeluruh dan gate PHPStan seluruh repository belum selesai. Hasil 167 test di atas adalah histori run sebelumnya, bukan hasil terkini.

Pemeriksaan kredensial terbatas terhadap file tracked menemukan hanya `.env.example` sebagai kandidat path environment dan nol pola literal private key/AWS access key/GitHub token. Nilai secret tidak dicetak; ini tidak membuktikan tidak ada secret di Git history atau konfigurasi server.

Pembacaan advisory upstream menemukan dependency yang perlu ditindaklanjuti pada A03; lihat Section 12. Goal 1 belum boleh dinyatakan selesai hanya berdasarkan dua fix dan test yang hijau.

### Goal 1: audit dependency dan patch lockfile, 20 November 2026

**Status: masih berjalan, belum meminta persetujuan Goal 2.** Tujuh patch dependency sudah disiapkan di `composer.lock`; folder `vendor` dan dev server masih memakai versi lama. Ini belum verifikasi aplikasi dengan dependency baru.

Audit metadata memakai tiga feed publik, tanpa credential registry atau menjalankan installer:
- OSV `POST https://api.osv.dev/v1/querybatch`: 452 pasangan ecosystem/nama/versi unik dari lockfile, termasuk dependency dev, platform optional dan alias npm yang dinormalisasi ke nama aslinya; pagination ditangani.
- Packagist `GET https://packagist.org/api/security-advisories/`: 141 nama Composer, 139 record advisory diterima. Sebelum patch, pencocokan menghasilkan 12 record pada tujuh paket. Satu constraint prerelease Guzzle tidak ditangani matcher numerik sederhana; ditinjau terpisah karena versi terkunci 8.3.1 berada di luar semua rentang lama advisory tersebut. Jangan menganggap matcher ini pengganti Composer Semver.
- npm `POST https://registry.npmjs.org/-/npm/v1/security/advisories/bulk`: 288 nama npm publik beserta seluruh versi yang terkunci, respons `{}`. Feed OSV awal hanya menandai satu record Laravel; perbedaan feed menunjukkan mengapa satu feed saja tidak cukup.

Audit Packagist/npm awal: 2026-11-20 02:53:11 UTC. Hash SHA-256 `composer.lock` sebelum patch: `e08326a3f20f4956da2922423002bfc10c10bb641de79e8031928b591dd9daf5`. Hash sesudah patch: `a22f00f7f1e35b83d94a2cc01546abbfeb7c49ae7e9ea063169345b0f7bc8175`. `package-lock.json` tidak berubah, SHA-256 `33a6a122abae01ec27dda74bf829011d97ed4e91e22d9d9fc687b42c1d72966a`.

Resolusi menggunakan Composer dengan `--no-install --no-plugins --no-scripts --minimal-changes --with-all-dependencies`, HOME/cache terpisah dan constraint sementara hanya untuk tujuh paket yang perlu patch. Dry-run dan penerapan sama-sama menghasilkan **0 paket baru, 7 update, 0 penghapusan**. `composer.json` tetap, PHP 8.3 tetap, tidak ada migration.

Verifikasi metadata sesudah perubahan:
- `composer audit --locked --no-plugins --no-scripts --format=json`: exit 0, `advisories: []`, `abandoned: []`. Percobaan pertama sempat timeout (exit 100); pemeriksaan diulang setelah proses pertama terminal dan hasil kedua di atas yang digunakan.
- OSV ulang pada hash lock baru, 2026-11-20 03:01:17 UTC: 452 pasangan diperiksa, nol pasangan ditandai feed tersebut.
- Perbandingan JSON dengan HEAD memastikan persis tujuh versi/referensi paket yang berubah; tidak ada penambahan/penghapusan paket.
- `vendor/composer/installed.json` masih menunjukkan Laravel 13.39.0. Audit bersih terhadap lockfile **tidak berarti** vendor terpasang sudah aman.

Verifikasi lokal lanjutan: 13 test terkait, 232 assertion, exit 0 pada versi vendor lama, menggunakan profile yang memblokir network, home, `.env`, database aktif dan storage aktif. Disk scratch HFS+ berkapasitas 128 MiB dipakai untuk membatasi total output; probe sumber dapat dibaca, read/write di luar allowlist ditolak, binding network ditolak dan HOME mengarah scratch. CPU 60 detik, waktu dinding 60 detik, file 32 MiB dan proses 64 dibatasi; PHP `memory_limit=512M`. RLIMIT_DATA/AS/RSS macOS menolak batas memori OS; tidak mengklaim isolasi memori native penuh. Lingkungan lokal disposable dipilih sebagai asumsi kerja setelah isolasi filesystem/disk diperkuat; pengguna belum menjawab pertanyaan lingkungan. Keterbatasan memori native tetap dicatat, tanpa menganggap diam sebagai persetujuan. Docker client ada tetapi daemon lokal tidak aktif. Volume scratch dilepas setelah pemeriksaan agar tidak meninggalkan mount aktif.

Dev server yang ditunjuk pengguna: HEAD `http://127.0.0.1:8000/login` memberi HTTP 200. Session cookie menunjukkan HttpOnly/SameSite=lax; probe HTTP lokal tidak membuktikan konfigurasi HTTPS/Secure produksi. Nilai cookie tidak disertakan dalam laporan. Tidak mengirim mutasi bisnis atau menjalankan migration pada server tersebut.

Berikutnya dalam Goal 1: verifikasi runtime ketujuh patch pada lingkungan disposable sebelum mengganti vendor dev server, selesaikan penelusuran advisory yang belum terbukti reachable, lalu lengkapi acceptance audit OWASP. Belum melakukan optimasi produksi notifikasi/dashboard dan belum menghapus tabel/kode.

## 2. Audit Metadata

| Item | Value |
|---|---|
| Audit Date | 2026-11-19, Asia/Jakarta |
| Repository | siptuntas-app-ver2 |
| Branch | main |
| Commit | ea63d249a4f553c82bb74dfe9fa9d2d11102168b |
| Auditor | Codebase Architect & Optimization Auditor |
| Audit Mode | Implementation lokal terbatas Goal 1; progres awal ekspor dicatat terpisah |
| Status | Goal 1–5 selesai dalam cakupan repository; deployment di luar cakupan |

Worktree bersih pada awal pemeriksaan. Pada tahap perencanaan awal tidak menjalankan aplikasi/test/database. Implementasi lanjutan memakai test SQLite memory; tidak mengakses database aktif.

## 3. Technology Stack

| Category | Technology | Version | Evidence | Confidence |
|---|---|---|---|---|
| Backend | PHP, Laravel, Fortify | constraint PHP ^8.3, Laravel ^13.17, Fortify ^1.37.2 | composer.json | Confirmed untuk deklarasi |
| Frontend | Vue, Inertia, TypeScript, Tailwind | constraint Vue ^3.5.13, Inertia ^3.0.0, TS ^5.2.2, Tailwind ^4.1.1 | package.json | Confirmed untuk deklarasi |
| Database | SQLite default; PostgreSQL didukung dan memiliki test khusus | engine aktif belum diperiksa | config/database.php:20, tests/Postgres | Confirmed untuk konfigurasi |
| Cache / Queue | driver database sebagai default | mengikuti framework | config/cache.php:18, config/queue.php:16 | Confirmed untuk konfigurasi |
| Testing | PHPUnit, Larastan, vue-tsc | constraint PHPUnit ^12.5.23, Larastan ^3.9 | composer.json, package.json, phpunit.xml | Confirmed |
| CI/CD | GitHub Actions | PHP 8.3, Node 22 | .github/workflows/tests.yml | Confirmed |

Angka di atas adalah constraint manifest, bukan klaim versi terpasang atau engine produksi.

## 4. Architecture Overview

Monolit Laravel dengan halaman Vue melalui Inertia. Route memanggil controller; AccessService membatasi permission dan scope; FindingWorkflow mengelola transaksi bisnis; ekspor berjalan melalui BuildReportExport. Audit, notifikasi, penyimpanan berkas privat, dan administrasi mendukung workflow laporan, temuan, bukti, review, dan finalisasi. Referensi: routes/web.php, app/Services/AccessService.php, app/Services/FindingWorkflow.php, app/Jobs/BuildReportExport.php.

## 5. Feature Inventory

| ID | Feature | Location | Status | Test Coverage | Risk |
|---|---|---|---|---|---|
| F01 | Autentikasi dan impersonasi | routes/web.php, app/Providers/FortifyServiceProvider.php | Ada; kelengkapan belum dinilai | tests/Feature/Auth, ImpersonationTest.php tersedia, belum dijalankan | Tinggi |
| F02 | Laporan, temuan, bukti, finalisasi | routes/web.php, FindingWorkflow.php | Ada; kelengkapan belum dinilai | WorkflowSmokeTest.php, VerificationApprovalTest.php tersedia | Tinggi |
| F03 | Dashboard dan rekap | DashboardController.php, DashboardRecapController.php | Ada | DashboardAnalyticsTest.php, DashboardRecapTest.php tersedia | Sedang |
| F04 | Ekspor dan administrasi | BuildReportExport.php, AdministrationController.php | Ada | ReportWorkspaceTest.php, AdministrationTest.php tersedia; cakupan detail belum dinilai | Tinggi |

## 6. Feature Gap Analysis

Tidak menyimpulkan gap fitur bisnis. Kebutuhan retensi histori, rekap global, dan penghapusan data lama memerlukan konfirmasi pemilik data. Confidence: Requires Business Confirmation. Fokus rencana adalah menjaga perilaku yang sudah ada.

## 7. Architecture Findings

| ID | Finding | Evidence | Impact | Recommendation | Priority |
|---|---|---|---|---|---|
| A01 | Perhitungan assignment dan permission dilakukan berulang melalui helper akses | AccessService.php:27-94, HandleInertiaRequests.php bagian auth | Tambahan query di jalur request dan batch | Evaluasi reuse hasil dalam satu operasi; hindari cache global; pertahankan pengecekan otorisasi fresh dalam transaksi | P1 |

Perubahan akses tidak boleh menyimpan hasil lintas pengguna, impersonasi, request, atau job worker. Pada mutasi sensitif, lock dan pembacaan ulang otorisasi di AccessService::authorize harus tetap efektif.

## 8. Code Quality Findings

| ID | Finding | Location | Evidence | Impact | Recommendation | Priority |
|---|---|---|---|---|---|---|
| C01 | Test contoh tidak menguji perilaku produk | tests/Unit/ExampleTest.php:12 | Hanya assertTrue(true), memakai RefreshDatabase | Biaya dan noise test tanpa proteksi bermakna | Kandidat hapus test unit setelah cek dependensi tooling; test Feature/ExampleTest menguji redirect dan tetap berguna | P3 |

Belum ada kode produksi yang dinyatakan dead. Buat inventaris class, method, Vue component, composable, route, command, job, listener, dan dependency beserta pemanggilnya. Periksa dynamic import, resolusi Inertia, service container, scheduler, autoload, serta kode generated Wayfinder sebelum menyatakan tidak dipakai.

## 9. Performance Findings

| ID | Area | Finding | Evidence | Impact | Recommendation | Priority |
|---|---|---|---|---|---|---|
| Q01 | Ekspor | Query finalization_items di dalam foreach dan permission dicek tiap baris | app/Jobs/BuildReportExport.php:61-74 | Read query bertambah mengikuti baris ekspor | Ambil permission pada batas operasi yang aman; batch finalisasi per chunk, pertahankan kalkulasi decimal | P1 |
| Q02 | Notifikasi | Per-user permission/assignment/scope query di loop pengguna aktif | BusinessNotificationService.php:16-18, 37-42, 86-88; AccessService.php:27-94 | Read query bertambah mengikuti pengguna, selain write notifikasi yang memang diperlukan | Filter kandidat penerima dan preload data akses per batch; pertahankan cakupan dan deduplikasi | P1 |
| Q03 | Dashboard | Beberapa get/pluck dan pemrosesan seluruh data scope | DashboardController.php:53-77, 110, 202, 288-290 | Volume dan memori bertambah dengan data scope; latency belum diukur | Ukur dahulu, pindah agregasi yang ekuivalen ke SQL dan batasi data antara | P2 |
| Q04 | Ekspor | Seluruh baris dimuat dengan get dan hasil CSV dibaca sebagai satu string | BuildReportExport.php:54, 82-83 | Pemakaian memori tumbuh mengikuti dataset/output | Iterasi per chunk dan stream ke storage; evaluasi metadata _finding_ids yang tetap tumbuh | P1 |

Istilah N+1 di sini mencakup query eksplisit dalam loop, bukan hanya lazy loading Eloquent. preventLazyLoading tidak akan mendeteksi seluruh Q01/Q02.

## 10. Security Findings

Pemeriksaan OWASP terarah berbasis sumber dan fixture lokal. Acuan: [OWASP Top 10:2025](https://top10.owasp.org/2025/0x00_2025-Introduction/). Temuan terkonfirmasi dibedakan dari pekerjaan verifikasi dan konfigurasi deployment yang belum diamati.

| ID | Severity | Category | Finding | Evidence | Recommendation | Priority |
|---|---|---|---|---|---|---|
| SEC-001 | Medium | A01 Broken Access Control | CSV masih dapat diunduh setelah izin finalisasi dicabut | ExportController::download; negative tests ExportOptimizationTest | Fixed locally: metadata field sensitif dan otorisasi ulang download; fail closed untuk legacy tanpa metadata | P1 |
| SEC-002 | Medium | A01 Broken Access Control | Payload impor historis menampilkan tautan/nilai tanpa izin field | FindingController::show; HistoricalFindingImportTest::test_historical_details_apply_evidence_and_finalization_permissions | Fixed locally: redaksi sebelum payload root/nested/rekomendasi dibentuk | P1 |
| SEC-003 | Low | A09 Security Logging and Alerting Failures | Perubahan password mandiri tidak menghasilkan audit event, bertentangan dengan FR-03 | SecurityController::update; docs/rancangan/01-spesifikasi-kebutuhan.md:99; SecurityTest::test_password_can_be_updated dan test_password_change_is_rolled_back_when_its_audit_cannot_be_written | Fixed locally: event users.password_changed, boolean credentials_changed tanpa password, satu transaksi dengan update | P2 |

### Cakupan OWASP dan pekerjaan yang belum selesai

| Kategori | Bukti diperiksa | Status / batasan |
|---|---|---|
| A01 Broken Access Control | AccessService, routes/web, middleware impersonasi, export, detail impor, evidence download, report/administration; scope/impersonation/negative tests | Dua finding diperbaiki lokal; belum seluruh cabang endpoint diperiksa. Rekap global merupakan perilaku eksplisit pada DashboardRecapTest, jangan dinyatakan bypass hanya karena tidak memakai scope live |
| A02 Security Misconfiguration | bootstrap/app.php, config/session.php, config/filesystems.php, docs/deployment-dev.md | Source memakai storage privat dan cookie HttpOnly/SameSite; debug, Secure cookie, TLS/proxy, document root dan header server perlu bukti staging. Unit tests tidak membuktikan CSRF aktif di deployment |
| A03 Software Supply Chain Failures | composer/package lock, manifest, workflow SHA-pinned/read permissions, advisory upstream | Audit feed terhadap lockfile selesai dan tujuh patch ditulis; audit lock baru bersih pada feed saat diperiksa. Vendor terpasang dan pengujian runtime patch masih terbuka, lihat Section 12 |
| A04 Cryptographic Failures | SettingsService Crypt, User hidden fields, Fortify/reset, AuditSanitizationTest dan AdministrationTest | Enkripsi secret setting dan redaksi diuji; tidak memeriksa nilai APP_KEY/backup/kebijakan rotasi server |
| A05 Injection | Semua kemunculan raw SQL pada app/routes/config, allowlist tabel AdministrationController, Vue v-html/href, csvCell dan validator URL impor/bukti | Raw SQL terinspeksi memakai binding/konstanta, QR SVG berasal dari jalur TOTP internal; bukan bukti bebas injection seluruh parser. Redaksi/CSV test lulus; browser regression masih terbuka |
| A06 Insecure Design | FindingWorkflow mutate/lock/version, CompletionStatementService, PermanentDeletionService, matriks akses | Alur/stale version/partial scope diuji pada SQLite; concurrency PostgreSQL dan seluruh invariant import belum diverifikasi |
| A07 Authentication Failures | FortifyServiceProvider, AccountSecurity, ConfirmSensitiveAction, auth/settings/impersonation tests | Login throttling, forced enrollment dan konfirmasi password punya test; 24 test feature-disabled di-skip dan bukan coverage passkey/email verification yang aktif |
| A08 Software or Data Integrity Failures | Import XLSX archive byte/row limits, digest revalidation, upload validation, checksum ekspor | Checksum/rollback dan import diperiksa; scan_status=validated bukan bukti antivirus; pemindaian malware dan kebijakan isi berkas perlu keputusan sistem |
| A09 Security Logging and Alerting Failures | AuditService, SanitizeLogs, RequestAudit, config/logging.php, operasi audit | Redaksi nested dan request correlation diuji; gap audit password mandiri SEC-003 diperbaiki dengan rollback test. Tidak semua pilihan kanal log memakai tap sanitasi; kanal aktif/alert/retensi perlu pemeriksaan operasional, tanpa menganggap konfigurasi alternatif pasti digunakan |
| A10 Mishandling of Exceptional Conditions | bootstrap exception responder, job catch/finally, import reader finally, file cleanup | Test error HTML/Inertia/JSON, audit failure rollback dan berkas ekspor orphan lulus; storage full/timeout/DB outage deployment belum diuji |

Tidak ada severity untuk hal yang masih memerlukan validasi. Tidak menyimpulkan semua kategori aman dari daftar pemeriksaan di atas.

## 11. Testing & Quality Assurance

| ID | Area | Current State | Gap | Risk | Recommendation | Priority |
|---|---|---|---|---|---|---|
| T01 | Query growth | Tidak menemukan DB::listen, expectsDatabaseQueryCount, preventLazyLoading dalam app/tests pada pencarian awal | Belum ada bukti guard jumlah query | N+1 berulang | Tambahkan regression test bermakna pada implementasi Q01/Q02 | P1 |
| T02 | Engine database | phpunit.xml mendaftarkan Unit/Feature dan SQLite memory; tests/Postgres terpisah | Suite Postgres tidak masuk default suite tersebut | Perbedaan SQL, index dan locking terlewat | Jalankan suite Postgres secara eksplisit pada job CI dengan database disposable | P1 |

Acceptance: bandingkan 10/100/1.000 baris untuk read query ekspor serta 10/100/1.000 calon penerima untuk notifikasi. Pertumbuhan harus mengikuti chunk, bukan query akses per baris. Pisahkan read query dari write notifikasi dan setup fixture. Query budget absolut ditetapkan sesudah baseline, bukan angka tebakan.

Uji kesamaan penerima notifikasi, permission, scope, jumlah/urutan CSV yang disepakati, nilai decimal, formula escaping, status arsip, dan hasil dashboard. Rencana awal belum menjalankan suite; hasil eksekusi Goal 1 sekarang dicatat pada penutupan di Section 1. Budget notifikasi kini lulus pada Goal 2; lihat hasil akhir di Section 1.

## 12. Dependency Audit

### Patch yang sudah ditulis ke lockfile

| Paket | Vendor / lock sebelum | Lock sesudah | Status runtime |
|---|---|---|---|
| laravel/framework | 13.39.0 | 13.43.0 | Terpasang dan diverifikasi lokal |
| symfony/http-foundation | 7.4.21 | 7.4.23 | Terpasang dan diverifikasi lokal |
| symfony/http-kernel | 7.4.21 | 7.4.23 | Terpasang dan diverifikasi lokal |
| symfony/mime | 7.4.19 | 7.4.22 | Terpasang dan diverifikasi lokal |
| symfony/routing | 7.4.21 | 7.4.23 | Terpasang dan diverifikasi lokal |
| symfony/serializer | 7.4.21 | 7.4.23 | Terpasang dan diverifikasi lokal |
| symfony/yaml | 7.4.21 | 7.4.23 | Terpasang dan diverifikasi lokal |

Audit lock baru melalui Composer dan OSV lulus pada feed/tanggal yang dicatat di Section 1. Tahap penutupan kemudian memasang versi baru di salinan disposable dan workspace lokal; 174 test / 1.718 assertion / 24 skipped lulus pada dependency baru. Composer audit terhadap installed packages juga exit 0 dengan advisories/abandoned kosong. Seluruh versi installed dibandingkan dengan lockfile tanpa mismatch.

### Record advisory yang cocok pada lock sebelum patch

| Paket | ID Packagist | Advisory upstream |
|---|---|---|
| laravel/framework | PKSA-yxbx-3c9s-cjt9 | [Laravel: Task Output Injection - Concurrency Process](https://github.com/advisories/GHSA-63hm-g96r-2m2q) |
| symfony/http-foundation | PKSA-nxjs-s6hn-vb6m | [The "private_ranges" Trusted Proxies Shortcut Trusts Clients Presenting an IPv4-Mapped, 6to4, Teredo or NAT64 Address as Reverse Proxies](https://github.com/symfony/symfony/security/advisories/GHSA-xg2q-4rrq-657q) |
| symfony/http-foundation | PKSA-24ph-xkrh-y79j | [CVE-2026-118514: HEAD Requests Bypass the methods Option of security.access_control Rules and Firewalls: Incomplete Fix for CVE-2026-45075](https://symfony.com/cve-2026-118514) |
| symfony/http-foundation | PKSA-pr6q-2w5s-kzzf | [Path Rules Enforced in Front of PHP Can Be Bypassed by Appending the Path to the Script Name](https://github.com/symfony/symfony/security/advisories/GHSA-3h27-hjv7-fqjx) |
| symfony/http-foundation | PKSA-b2gg-vk1g-6d5q | [Generated URLs Can Point to a Host Chosen by the Client](https://github.com/symfony/symfony/security/advisories/GHSA-5mx8-mwrp-5693) |
| symfony/http-kernel | PKSA-3gxv-7xhq-mgmz | [Inline Fragments Let Untrusted Forwarded Headers Set the Host, Scheme and Port of the URLs Generated for the Main Request](https://github.com/symfony/symfony/security/advisories/GHSA-wg5q-m2ww-f3c9) |
| symfony/mime | PKSA-wtxr-p26d-nn42 | [CVE-2026-45070: Email Header Injection via Non-Token Characters in Mime Parameter Names](https://symfony.com/cve-2026-45070) |
| symfony/routing | PKSA-y8c5-1b7f-r1gj | [CVE-2026-118516: Host Placeholders Can Match the Start of the Path in Compiled URL Matchers, Bypassing Path-Based Access Control](https://symfony.com/cve-2026-118516) |
| symfony/serializer | PKSA-nyd8-k74r-fsf2 | [DataUriNormalizer Opens Data URIs With a Non-Lowercase Scheme as Local Files, Letting a Client Read Any Server File](https://github.com/symfony/symfony/security/advisories/GHSA-pxj9-jh84-vhm5) |
| symfony/serializer | PKSA-y18k-qjc6-knrv | [ObjectNormalizer Dotted-Key Property-Path Traversal Bypasses #[Ignore] on Nested Objects](https://github.com/symfony/symfony/security/advisories/GHSA-hqp2-7rr8-hf26) |
| symfony/serializer | PKSA-grh8-hvfp-h9pf | [CVE-2026-118515: The Serializer Builds UploadedFile Objects From Request Data, Letting a Client Point an Upload at Any Server File](https://symfony.com/cve-2026-118515) |
| symfony/yaml | PKSA-nktx-f1n1-b4yd | [Exponential and Quadratic Parse Times in the YAML Parser Let a Single Document Hold a Process](https://github.com/symfony/symfony/security/advisories/GHSA-hwfg-qwvh-2wfx) |

Kecocokan versi adalah bukti dependency masuk rentang affected, bukan bukti exploit aplikasi. Penelusuran awal:
- Laravel concurrency: tidak menemukan pemanggilan `Concurrency::run` pada app/routes/config/tests. Registrasi provider di bootstrap cache bukan eksekusi fitur.
- HTTP Foundation: trusted proxy `private_ranges`, front controller subdirectory, dan perlindungan path pada proxy bergantung konfigurasi deployment. Source tidak menetapkan kondisi tersebut. Jangan mengasumsikan server memenuhi kondisi exploit.
- HEAD/access_control, fragment Symfony, serializer normalizer dan YAML: tidak menemukan penggunaan API tersebut pada app/routes/config. Laravel route auth tetap berada pada lapisan aplikasi; keberadaan dependency tidak membuktikan firewall Symfony aktif.
- MIME: syarat advisory adalah nama parameter header yang dikendalikan pengguna, bukan sekadar nilai nama berkas/email. Tidak menemukan app membuat nama parameter header dari input pengguna.
- Routing host placeholders: tidak menemukan route domain dinamis pada app/routes/config; konfigurasi package/deployment perlu diperiksa jika fitur tersebut diaktifkan.

Advisory tambahan dari halaman upstream dapat mendahului feed: [Laravel signed URL expiry](https://github.com/laravel/framework/security/advisories/GHSA-v5ch-g375-82r6), patch 13.41.0, juga tercakup oleh lock Laravel 13.43.0. Tidak menemukan penggunaan signed URL pada kode aplikasi yang ditelusuri; email verification Fortify disabled pada konfigurasi saat ini.

### Toolchain dan runtime di luar hasil lock audit

`vite-plus` serta alias `vite` tetap 1.4.0. Dua advisory upstream [download manager](https://github.com/voidzero-dev/vite-plus/security/advisories/GHSA-5qr3-w62x-jmwx) dan [env use](https://github.com/voidzero-dev/vite-plus/security/advisories/GHSA-p79r-mf8q-r78h) menyebut jalur CLI global/setup; CLI npm lokal memasuki `node_modules/vite-plus/dist/bin.js`. Belum ada bukti registry berbahaya atau jalur global terdampak dijalankan repository ini. Respons audit npm kosong tidak boleh dipakai untuk mengabaikan advisory CLI global; verifikasi versi/jalur CLI global operator secara terpisah sebelum memutuskan upgrade toolchain. Tidak mengganti toolchain frontend hanya karena nama paket sama.

PHP CLI lokal 8.3.30; versi PHP-FPM server belum diamati. Bandingkan [PHP changelog resmi](https://www.php.net/ChangeLog-8.php) dengan runtime dan ekstensi aktual. Tidak mengubah runtime host. Tidak ada claim dependency bebas kerentanan yang belum dipublikasikan atau belum masuk feed.

## 13. Database Audit

| ID | Area | Finding | Evidence | Impact | Recommendation | Priority |
|---|---|---|---|---|---|---|
| D01 | Legacy table | Sudah ada migration penghapusan modul publikasi/korespondensi dan pelatihan | database/migrations/2026_11_06_000001_remove_publication_and_correspondence_modules.php; 2026_11_07_000001_remove_training_module.php | Mencegah rekomendasi drop ulang berdasarkan schema awal | Bandingkan migration history dengan katalog database aktual | P2 |
| D02 | Framework table | Cache dan queue default memakai database | config/cache.php:18, config/queue.php:16 | Tabel tanpa model masih dapat dipakai framework | Lindungi cache, locks, jobs, failed_jobs, sessions, migrations sesuai driver aktual | P2 |
| D03 | Query plan/index | Ada index unit dan source/report_date; kebutuhan tambahan belum diukur | schema awal:117,137-138; query Q01-Q03 | Index tambahan belum dapat dibenarkan | EXPLAIN pada engine yang benar, cek index existing, cardinality dan biaya write | P2 |

Prosedur inventaris: daftar seluruh connection/database, tabel, kolom, view, trigger, function, FK, index, row count, ukuran dan migration status. Hubungkan dengan pemakaian dari aplikasi, raw SQL, seed, scheduler, worker, reporting dan konsumen eksternal. Beri status Used / Candidate unused / Historical-retained / Framework-managed / Unknown. Tabel kosong bukan bukti tidak digunakan.

Contoh yang tidak boleh salah ditandai unused: monitoring_checks dipakai SipTuntasHealth dan OperationsController; security_policy_versions memiliki referensi seeder, sehingga kebutuhan retensi dan pemakai runtime harus ditelusuri lagi.

Penghapusan baru layak setelah tidak ada pemakai yang teridentifikasi, observasi mencakup seluruh siklus job/laporan terkait, dan pemilik data menyetujui retensi. Backup + restore diuji sebelum drop. Gunakan migration baru; jangan menghapus migration historis sebagai cleanup. down() yang menciptakan tabel kosong tidak memulihkan data.

## 14. API & Integration Audit

Prioritaskan endpoint HTTP internal, unduhan privat, import historis dan ekspor. EvidenceController melakukan otorisasi finding sebelum unduh dan membatasi skema link ke HTTP/HTTPS. Redirect eksternal bukan bukti SSRF server-side; telusuri apakah ada proses lain yang mengambil URL. Integrasi eksternal dan konsumen database di luar repository belum diverifikasi.

## 15. Observability Audit

| Area | Current State | Gap | Risk | Recommendation |
|---|---|---|---|---|
| Audit dan error | RequestAudit, SanitizeLogs, request ID pada bootstrap/app.php | Belum menguji redaksi/alert | Deteksi atau konteks insiden tidak cukup | Uji event, failure path, dan redaksi |
| Performance | Tidak menemukan query budget pada pencarian awal | Tidak ada baseline runtime yang dikumpulkan | Optimasi tanpa bukti dampak | Catat query count/time, latency p50/p95, peak memory dan durasi job memakai fixture sintetis; jangan log binding sensitif |

## 16. Technical Debt

| ID | Technical Debt | Evidence | Impact | Effort | Priority |
|---|---|---|---|---|---|
| Q01/Q02 | Read query per baris/pengguna | Section 9 | High pada skala besar; besarnya belum diukur | 2-4 hari | P1 |
| Q04 | Memori ekspor mengikuti seluruh hasil | Section 9 | Medium | 1-2 hari | P1 |
| Q03/D03 | Agregasi dan index perlu profiling | Sections 9,13 | Medium | 2-3 hari | P2 |
| C01 | Test placeholder | Section 8 | Low | <0,5 hari | P3 |

Estimasi indikatif untuk satu engineer; bukan hasil benchmark atau komitmen waktu.

## 17. Quick Wins

### QW-001: Hilangkan permission lookup per baris ekspor
**Impact:** High untuk jumlah query ekspor besar.
**Effort:** Low.
**Risk:** Low setelah batas konsistensi akses ditetapkan.

**Finding:** BuildReportExport.php:65 mengecek permission di foreach.
**Recommendation:** Reuse keputusan dalam satu operasi atau chunk yang disepakati. Tetap revalidasi akses pada lifecycle job dan download; jangan membuat cache global akses.

### QW-002: Hilangkan test placeholder
**Impact:** Low.
**Effort:** Low.
**Risk:** Low.

**Finding:** tests/Unit/ExampleTest.php hanya assertTrue(true).
**Recommendation:** Hapus setelah memastikan tidak ada konfigurasi yang bergantung pada nama file. Jangan menyamakan dengan Feature/ExampleTest yang memeriksa redirect.

## 18. Strategic Improvements

Mulai dengan query budget dan matriks permission yang dapat dijalankan di CI. Optimalkan jalur nyata tanpa membuat repository layer baru atau cache lintas request secara otomatis. Untuk dashboard, mulai dari agregasi SQL yang menjaga decimal dan scope; materialized summary/cache baru dievaluasi jika hasil profiling masih belum memenuhi target. Cleanup dilakukan sesudah inventaris penggunaan dan kebutuhan retensi jelas.

## 19. Prioritized Roadmap

### P0: Critical

Belum ada finding P0 terkonfirmasi. Jika validasi keamanan atau integritas menemukan risiko kritis, dahulukan perbaikannya dan regression test sebelum optimasi lain.

### P1: High

| ID | Pekerjaan dan outcome | Impact | Effort | Dependency | Regression risk |
|---|---|---|---|---|---|
| B01 | Baseline endpoint dashboard/list/detail/export/notifikasi; simpan query count/time, p95, memori, durasi dan hasil bisnis | Pengukuran dapat dibandingkan | 1 hari | Dataset sintetis, engine staging yang sesuai | Low |
| S01-S10 | Audit seluruh kategori OWASP, catat source-to-sink dan negative tests; perbaiki hanya temuan tervalidasi | Menutup risiko akses/integritas | Audit awal 2-3 hari; fix mengikuti temuan | Matriks role/scope dan fixture | High bila mengubah akses |
| Q01/Q04 | Batch finalisasi dan streaming ekspor; hasil CSV dan metadata akses tetap benar | Kurangi query dan memory growth | 1-2 hari | B01, regression test eksport | Medium |
| Q02/A01 | Batch penerima notifikasi serta reuse data akses pada batas aman | Kurangi read query per pengguna | 2-3 hari | B01, matriks akses, uji impersonasi dan revocation | High |
| T01/T02 | Query-growth regression dan suite Postgres eksplisit | Cegah regresi query/locking | 1 hari | Fixture dan database disposable | Low |

### P2: Medium

| ID | Pekerjaan dan outcome | Impact | Effort | Dependency | Regression risk |
|---|---|---|---|---|---|
| Q03/D03 | EXPLAIN, agregasi dashboard, index terukur; persamaan hasil per scope/arsip/decimal | Latency/memori lebih rendah sesuai baseline | 2-3 hari | B01, engine target | Medium |
| D01/D02 | Inventaris database dan tabel; daftar kandidat disertai pemakai/retensi/observasi | Cleanup dapat diputuskan berdasarkan bukti | 1-2 hari + observasi | Akses metadata read-only dan pemilik data | Low untuk inventaris, High untuk drop |
| C02 | Inventaris unused code/dependency dan penghapusan kecil per modul | Kurangi biaya pemeliharaan | 1-2 hari | Dependency graph dan build/test | Medium |

### P3: Low

C01: hapus test placeholder, effort <0,5 hari, tanpa dependency khusus, risiko rendah. Outcome: suite lebih bermakna. Kandidat cleanup yang bukti pemakaiannya belum cukup tetap ditunda, bukan dipaksa dihapus.

## 20. Recommended Next Actions

1. PR baseline dan guard: dataset sintetis bertingkat, matriks role/scope, query profiler untuk test/staging dan negative security cases. Tetapkan target p95/memori setelah baseline; usulan awal perbaikan p95 minimal 20% pada bottleneck terukur, tanpa regresi hasil bisnis.
2. PR keamanan per akar masalah yang tervalidasi. Checklist OWASP menghasilkan status Verified / Finding / Needs validation / Not applicable beserta bukti, bukan sekadar centang.
3. PR ekspor: batch finalisasi, bounded processing dan streaming. Pertahankan decimal, formula escaping, hak akses dan metadata yang dibutuhkan unduhan.
4. PR notifikasi/akses: preload kandidat dan data akses; bandingkan daftar penerima sebelum/sesudah, termasuk akun nonaktif, assignment ganda/tidak valid, revoked, scope lintas unit, dan impersonasi. Revalidasi mutasi sensitif tetap fresh.
5. PR dashboard/query/index: pilih query paling mahal berdasarkan profiling, EXPLAIN sebelum/sesudah; hindari index spekulatif dan pertahankan agregasi historis serta SLA.
6. PR cleanup kode: hapus hanya kandidat dengan bukti tidak ada pemanggil statis/dinamis. Jalankan lint, PHPStan, Vue typecheck, build, serta tests terkait. Jangan menghapus generated code secara manual tanpa memperbaiki sumber generator.
7. PR cleanup database terpisah: setujui daftar tabel serta kebijakan retensi, ekspor backup, uji restore, hentikan pemakai lama, observasi, baru migration penghapusan. Tidak melakukan drop pada tahap audit.
8. Gate rilis: composer ci:check, build frontend, suite Postgres eksplisit, test permission/download/impersonasi, kesamaan hasil keuangan, query growth, dan benchmark ulang dengan fixture/hardware sama. Deploy staging lalu pantau produksi sesuai proses rilis.

Estimasi keseluruhan sekitar 10-17 hari kerja satu engineer dengan beberapa aktivitas verifikasi saling tumpang tindih; waktu observasi tabel mengikuti siklus operasional dan berada di luar estimasi. Temuan keamanan besar dapat mengubah estimasi.

Rollback: setiap PR dapat direvert terpisah; index melalui migration koreksi; perubahan query dikembalikan ke implementasi sebelumnya bila hasil berubah. Untuk tabel/data yang dihapus, rollback menggunakan backup yang restore-nya sudah diuji, bukan sekadar schema down(). Hindari migration rollback massal.

Definition of done:
- Sepuluh kategori OWASP memiliki bukti pemeriksaan dan semua temuan kritis/tinggi terselesaikan atau keputusan risiko eksplisit.
- Read query ekspor/notifikasi tidak bertambah per entitas karena lookup akses/finalisasi; pertumbuhan per chunk terdokumentasi dan diuji.
- Query terpilih memiliki baseline, plan sebelum/sesudah dan perbaikan terukur; hasil scope dan nilai uang identik.
- Setiap tabel/kode yang dihapus memiliki bukti penggunaan, dependensi, dampak, dan rollback; tidak ada penghapusan karena dugaan saja.
- Required checks lulus pada commit implementasi akhir; jangan menggunakan hasil audit statis ini sebagai pengganti test runtime.

## 21. Overall Score

| Dimension | Score |
|---|---|
| Architecture | Insufficient Evidence |
| Code Quality | Insufficient Evidence |
| Security | Insufficient Evidence |
| Performance | Insufficient Evidence |
| Testing | Insufficient Evidence |
| Maintainability | Insufficient Evidence |
| Scalability | Insufficient Evidence |
| Observability | Insufficient Evidence |
| Documentation | Insufficient Evidence |
| Developer Experience | Insufficient Evidence |

## 22. Audit Limitations

Pemeriksaan selektif terhadap sumber, manifest, routes, middleware, helper akses, ekspor, notifikasi, dashboard, migrations, konfigurasi dan CI. Belum seluruh codebase, seluruh test assertion, konfigurasi server atau semua cabang otorisasi ditelusuri. Tahap lanjutan menjalankan test sintetis SQLite memory, baseline lokal dan audit advisory lockfile sebagaimana dicatat di Section 1/12; belum menguji runtime versi patch. Tidak mengakses database produksi atau menjalankan migration pada dev server pengguna. Belum ada EXPLAIN pada engine produksi, telemetry produksi atau ukuran tabel aktif.

Belum membuktikan adanya tabel database tak terpakai atau dead production code. Engine database produksi, konsumen eksternal, periode retensi dan aturan akses rekap global perlu diverifikasi. Dokumen ini menyelesaikan permintaan rencana implementasi; bukan sertifikasi OWASP, temuan exploit tervalidasi, atau klaim peningkatan performa yang telah terjadi.

### Tambahan batasan verifikasi Goal 1

Suite test lokal terbaru tidak mengakses staging/produksi dan tidak membuktikan konfigurasi server, runtime terpasang, antivirus, alert, atau advisory graph bersih. Angka baseline dan dua reproduksi lokal memiliki lingkup fixture yang disebutkan. Sandbox yang digunakan menolak jaringan dan write di luar scratch serta menggunakan environment allowlist dan batas resource PHP/shell; belum ada bukti quota disk agregat dan isolasi read credential yang lengkap sebagaimana workflow audit keamanan penuh. Jangan menyatakan ini sebagai full audit keamanan dengan seluruh kontrol sandbox tervalidasi. Pemeriksaan berikut yang memerlukan eksekusi target harus terlebih dahulu memperkuat isolasi tersebut atau mencatat kebutuhan validasinya; source inspection tetap dapat dilanjutkan.

### Penutupan verifikasi runtime dependency Goal 1

Pembaruan dependency adalah tahap remediasi code-work yang diotorisasi oleh goal, sesudah audit metadata. Composer install pertama dijalankan hanya pada salinan source/vendor disposable dengan no-plugins/no-scripts. Sesudah suite dan pemeriksaan scope lulus, tujuh patch yang sama diterapkan dari cache ke vendor workspace dengan COMPOSER_DISABLE_NETWORK=1, no-plugins/no-scripts. Installer tidak mengeksekusi migration/seeder/command aplikasi. Kode test kemudian dieksekusi terpisah di sandbox network-denied, SQLite memory, environment allowlist, write hanya disk scratch 512 MiB, source credential/database/storage aktif ditolak. PHP memory_limit 512 MiB digunakan; tidak mengklaim batas native OS macOS yang sebelumnya ditolak. Volume scratch dilepas sesudah semua proses terminal.

Hasil akhir workspace pada penutupan Goal 1: 174 test, 1.718 assertion, 24 skipped; PHPStan empat file yang berubah tanpa error; Pint sembilan file lulus; Composer installed audit tanpa advisory/abandoned; installed-vs-lock tanpa mismatch; login HEAD HTTP 200. Ini menggantikan status vendor lama pada histori pemeriksaan sebelumnya. Goal 1–4 selesai lokal; keseluruhan lima goal belum selesai.
