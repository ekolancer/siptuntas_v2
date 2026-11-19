# Optimization Report

## 1. Executive Summary

Rencana implementasi optimasi SIP TUNTAS untuk lima lingkup: OWASP Top 10, N+1, efisiensi query, tabel/database tidak terpakai, dan kode tidak digunakan. Ini pemeriksaan awal berbasis sumber untuk menyusun pekerjaan, bukan audit keamanan lengkap atau benchmark runtime.

Prioritas awal: baseline pengukuran dan matriks akses, menghilangkan query per baris pada ekspor/notifikasi, mengurangi pemuatan data dashboard, lalu cleanup berdasarkan bukti penggunaan. Tidak ada perubahan kode aplikasi, dependensi, atau database dalam tahap perencanaan ini.

Ditemukan pola query berulang yang nyata; belum ada kerentanan keamanan yang divalidasi atau tabel yang terbukti aman dihapus. Keberadaan nama tabel di migration awal bukan bukti tabel masih ada pada database aktif.

## 2. Audit Metadata

| Item | Value |
|---|---|
| Audit Date | 2026-11-19, Asia/Jakarta |
| Repository | siptuntas-app-ver2 |
| Branch | main |
| Commit | ea63d249a4f553c82bb74dfe9fa9d2d11102168b |
| Auditor | Codebase Architect & Optimization Auditor |
| Audit Mode | Read-only source inspection; hanya dokumen rencana ditambahkan |
| Status | Partial; rencana selesai, audit mendalam dan verifikasi runtime dijadwalkan |

Worktree bersih pada awal pemeriksaan. Tidak menjalankan aplikasi, test suite, migration, atau koneksi database.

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

Belum ada finding keamanan terkonfirmasi. Daftar berikut adalah pekerjaan audit, bukan daftar kerentanan. Gunakan [OWASP Top 10:2025](https://top10.owasp.org/2025/0x00_2025-Introduction/) sebagai acuan.

| ID | Severity | Category | Finding | Evidence | Recommendation | Priority |
|---|---|---|---|---|---|---|
| S01 | Informational | A01 Broken Access Control | Perlu matriks akses endpoint dan scope | AccessService.php, routes/web.php, EvidenceController.php, DashboardRecapController.php | Uji permission, lintas unit, UUID/IDOR, download, ekspor, dan impersonasi; tentukan apakah rekap global memang boleh untuk seluruh akun terautentikasi | P1 |
| S02 | Informational | A02 Security Misconfiguration | Konfigurasi deployment belum diverifikasi | config/session.php, bootstrap/app.php | Periksa debug, cookie, TLS/proxy, CSRF, header, storage privat dan batas upload pada staging | P1 |
| S03 | Informational | A03 Software Supply Chain Failures | Status advisory belum diperiksa | composer.lock, package-lock.json, .github/workflows/tests.yml | Audit dependency terkunci, action, dan provenance; perbaiki berdasarkan advisory serta kompatibilitas | P1 |
| S04 | Informational | A04 Cryptographic Failures | Pengelolaan kunci dan data sensitif belum diaudit | FortifyServiceProvider.php, config/session.php | Periksa enkripsi TOTP, hashing, secret handling dan rotasi tanpa menampilkan nilainya | P1 |
| S05 | Informational | A05 Injection | Perlu penelusuran input ke SQL, HTML, spreadsheet, dan command | BuildReportExport.php:51, csvCell; EvidenceController.php | Uji binding query, dynamic identifier, XSS, CSV formula dan path traversal; binding sudah terlihat pada pencarian ekspor | P1 |
| S06 | Informational | A06 Insecure Design | Invariant bisnis perlu dijadikan regression gate | FindingWorkflow.php, tests/Postgres | Uji concurrency, versi, finalisasi, batas sumber daya, dan retensi | P1 |
| S07 | Informational | A07 Authentication Failures | Alur login, reset, TOTP/passkey, sesi dan impersonasi perlu diuji | tests/Feature/Auth, middleware keamanan | Uji throttling, invalidasi sesi, akun nonaktif dan recovery | P1 |
| S08 | Informational | A08 Software or Data Integrity Failures | Validasi upload/import dan integritas job perlu ditelusuri | EvidenceController.php:49-60, BuildReportExport.php | Verifikasi MIME/isi, checksum, replay dan parser limits. scan_status=validated terlihat diisi saat upload; jangan menganggap itu hasil antivirus | P1 |
| S09 | Informational | A09 Security Logging and Alerting Failures | Ada audit event; efektivitas alert belum diverifikasi | AppServiceProvider.php, RequestAudit.php, SanitizeLogs.php | Uji redaksi, request ID, kegagalan audit, akses log dan alert insiden | P2 |
| S10 | Informational | A10 Mishandling of Exceptional Conditions | Jalur kegagalan perlu fault testing | bootstrap/app.php, BuildReportExport.php catch/finally | Uji DB/storage gagal, timeout, retry, rollback dan berkas yatim | P1 |

Jika audit mengonfirmasi bypass akses, injeksi, atau kehilangan data berdampak kritis, naikkan menjadi P0 berdasarkan bukti. Tidak memberi label aman hanya karena seluruh kategori sudah terdaftar.

## 11. Testing & Quality Assurance

| ID | Area | Current State | Gap | Risk | Recommendation | Priority |
|---|---|---|---|---|---|---|
| T01 | Query growth | Tidak menemukan DB::listen, expectsDatabaseQueryCount, preventLazyLoading dalam app/tests pada pencarian awal | Belum ada bukti guard jumlah query | N+1 berulang | Tambahkan regression test bermakna pada implementasi Q01/Q02 | P1 |
| T02 | Engine database | phpunit.xml mendaftarkan Unit/Feature dan SQLite memory; tests/Postgres terpisah | Suite Postgres tidak masuk default suite tersebut | Perbedaan SQL, index dan locking terlewat | Jalankan suite Postgres secara eksplisit pada job CI dengan database disposable | P1 |

Acceptance: bandingkan 10/100/1.000 baris untuk read query ekspor serta 10/100/1.000 calon penerima untuk notifikasi. Pertumbuhan harus mengikuti chunk, bukan query akses per baris. Pisahkan read query dari write notifikasi dan setup fixture. Query budget absolut ditetapkan sesudah baseline, bukan angka tebakan.

Uji kesamaan penerima notifikasi, permission, scope, jumlah/urutan CSV yang disepakati, nilai decimal, formula escaping, status arsip, dan hasil dashboard. Semua suite yang disebut belum dijalankan pada tahap ini.

## 12. Dependency Audit

Manifest dan lockfile tersedia. Belum menjalankan audit advisory atau analisis unused package. Saat implementasi, jalankan composer audit dan npm audit pada lingkungan yang diizinkan, lalu verifikasi reachable usage setiap kandidat dependency. Dependency build, CSS, plugin, platform-specific optional package dan generated code tidak boleh dihapus hanya karena tidak ada import langsung. Jangan upgrade massal.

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

Pemeriksaan selektif terhadap sumber, manifest, routes, middleware, helper akses, ekspor, notifikasi, dashboard, migrations, konfigurasi dan CI. Belum seluruh codebase, dependensi transitif, seluruh test assertion, konfigurasi server atau semua cabang otorisasi ditelusuri. Tidak menjalankan target code atau mengakses database/produksi. Tidak membaca/menampilkan nilai secret. Tidak ada EXPLAIN, telemetry, ukuran tabel, benchmark, atau hasil advisory scan.

Belum membuktikan adanya tabel database tak terpakai atau dead production code. Engine database produksi, konsumen eksternal, periode retensi dan aturan akses rekap global perlu diverifikasi. Dokumen ini menyelesaikan permintaan rencana implementasi; bukan sertifikasi OWASP, temuan exploit tervalidasi, atau klaim peningkatan performa yang telah terjadi.
