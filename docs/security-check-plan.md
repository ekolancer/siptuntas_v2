# Rencana pemeriksaan dan optimasi keamanan SIP-TUNTAS

| Metadata | Keterangan |
| --- | --- |
| Jenis | Rencana pemeriksaan minimum requirement dan roadmap optimasi keamanan |
| Status | Draft pelaksanaan; bukan hasil audit atau sertifikasi aman |
| Pemilik | [TBD: penanggung jawab aplikasi, reviewer keamanan, dan operator deployment] |
| Terakhir diperbarui | 4 Desember 2026 |
| Acuan | OWASP ASVS, target Level 2 disesuaikan risiko dan cakupan aplikasi |
| Terkait | [Portal dokumentasi](README.md), [matriks akses](rancangan/03-matriks-akses-dan-transisi.md), [deployment](../deploy/README.md), [Nginx](../deploy/nginx/README.md) |

## 1. Tujuan dan batas pekerjaan

Membuktikan kontrol minimum keamanan, mencatat celah dengan bukti, lalu memperbaiki risiko tertinggi melalui perubahan kecil dan tes regresi. Optimasi dalam dokumen ini berarti penguatan keamanan, pengurangan permukaan serangan, serta efisiensi kontrol operasional; bukan audit performa umum atau redesign UI.

Dokumen ini hanya rencana. Penyusunan dilakukan lewat pembacaan source dan konfigurasi, tanpa menjalankan aplikasi, tes, scanner, migrasi, atau permintaan ke deployment. Tidak ada kerentanan yang dikonfirmasi dan belum ada kontrol yang dinyatakan lulus. Versi standar serta pemetaan nomor requirement ASVS harus dikunci pada awal pelaksanaan, bukan diasumsikan dari daftar ringkas ini.

### Fakta awal dari repository

- [Manifest PHP](../composer.json) mendeklarasikan PHP `^8.3`, Laravel `^13.17`, dan Fortify. [Manifest frontend](../package.json) mendeklarasikan Vue 3 dan Inertia 3. Ini batas versi manifest, bukan bukti versi runtime server atau paket yang terpasang.
- [Route aplikasi](../routes/web.php) mencakup administrasi, impersonasi, laporan, temuan, bukti, impor historis, ekspor, serta log operasional. Otorisasi setiap resource tetap perlu ditelusuri sampai pemeriksaan server-side, bukan disimpulkan dari middleware `auth`.
- [FortifyServiceProvider](../app/Providers/FortifyServiceProvider.php) mendefinisikan pembatasan login dan challenge autentikasi. Efektivitasnya tetap perlu diuji, termasuk penyimpanan penghitung dan identitas IP di belakang proxy.
- [Template Nginx](../deploy/nginx/sip-tuntas.conf) sudah memuat HTTPS, header keamanan, pembatasan akses storage, dan larangan cache respons dinamis. Content Security Policy (CSP) masih mencakup pembatasan parsial; belum membatasi seluruh sumber script. Template bukan bukti konfigurasi aktif server.
- [Rotasi log scheduler](../deploy/logrotate/sip-tuntas-scheduler) menetapkan rotasi harian, 14 arsip, kompresi, dan mode `0660`. Belum membuktikan seluruh log aplikasi, worker, dan Nginx memiliki retensi serta izin yang benar.
- [Workflow CI](../.github/workflows/tests.yml) menjalankan pemeriksaan aplikasi dan integrasi PostgreSQL. Efektivitas tes keamanan serta kebutuhan gate dependency dan secret perlu dievaluasi, bukan dianggap tercakup karena CI tersedia.

## 2. Aturan pelaksanaan dan bukti

1. Mulai dengan inventaris read-only. Catat commit, perubahan lokal, route, role/permission aktual, data sensitif, integrasi, queue, scheduler, serta batas kepercayaan antara browser, aplikasi, DB, dan layanan luar.
2. Jangan menjalankan kode target pada workstation atau layanan bersama. Pengujian dinamis hanya boleh dilakukan pada sandbox OS dengan jaringan luar diblokir, environment allowlist tanpa credential nyata, source/toolchain read-only, direktori scratch khusus, dan batas CPU, memori, proses, ukuran file, disk, serta waktu. Bila kontrol tidak tersedia, tandai pengujian terblokir.
3. Gunakan akun dan data sintetis: tamu, pengguna aktif/nonaktif, admin, minimal dua pengguna dengan scope berbeda, dan dua tim verifikator. Nama role final mengikuti source dan pemilik bisnis.
4. Jangan mengakses production, SMTP nyata, penyimpanan nyata, atau data pengguna. Pemeriksaan deployment dilakukan operator berwenang dengan bukti non-rahasia; staging aktif memerlukan scope dan izin tersendiri. Uji beban hanya pada lingkungan terisolasi dengan batas rendah.
5. Jangan memasang dependency atau membiarkan build mengambil dependency saat audit. Gunakan tool yang tersedia; ketiadaan tool menjadi blocker. Scanner yang mengirim metadata dependency keluar memerlukan persetujuan atau basis advisory lokal yang disetujui. Jangan unggah source atau secret.
6. Pisahkan status kontrol dan temuan. Kontrol memakai `belum diperiksa`, `lulus`, `gagal`, `perlu verifikasi deployment`, atau `tidak berlaku` dengan alasan. Kandidat temuan memakai `confirmed`, `needs_validation`, atau `rejected`. Kekurangan best practice bukan otomatis kerentanan.
7. Setiap bukti mencatat requirement, commit, path/baris, skenario sintetis, hasil harapan/aktual, lingkungan, tanggal, perintah bila dijalankan, reviewer, dan batas kesimpulan. Nilai secret, token, isi dokumen, serta data pribadi tidak masuk bukti.

## 3. Matriks pemeriksaan minimum

Semua baris berstatus awal **belum diperiksa**. Pemilik yang tercantum adalah peran usulan; nama penanggung jawab harus ditetapkan sebelum eksekusi.

| ID | Area dan minimum requirement | Rencana pemeriksaan | Kriteria lulus | Pemilik usulan |
| --- | --- | --- | --- | --- |
| SEC-01 | Transport dan batas publik: HTTPS, TLS didukung, root web hanya direktori publik, konfigurasi/log/DB tidak terekspos | Review template Nginx dan trusted proxy/host; operator periksa konfigurasi efektif, sertifikat, redirect, port, serta respons normal/error | HTTPS valid; resource privat tidak dapat diakses publik; alamat proxy tidak bisa dipalsukan untuk melewati kontrol | Operasional + backend |
| SEC-02 | Autentikasi: hash password tepat, akun nonaktif ditolak, MFA admin, recovery aman, pembatasan percobaan | Telusuri Fortify dan pengaturan akun; uji login username/email, OTP, reset password, recovery, registrasi, passkey bila aktif | Login/recovery tidak membypass kontrol; token reset kedaluwarsa dan sekali pakai; akun nonaktif ditolak; admin wajib autentikasi multifaktor sesuai kebijakan yang disetujui | Backend + reviewer |
| SEC-03 | Otorisasi: role, scope organisasi/tim, ownership dan aksi sensitif diperiksa di server | Susun matriks role × operasi × resource; uji ID milik pengguna/tim lain pada baca, ubah, hapus, dashboard, notifikasi, impor, status ekspor dan unduh | Tidak ada baca/tulis lintas scope tanpa izin; request yang ditolak tidak mengubah data atau membuat job; akses admin/log tidak bergantung pada tampilan UI | Backend + pemilik bisnis |
| SEC-04 | Session: cookie aman, rotasi, invalidasi, timeout dan perubahan status akun | Review session config; uji login/logout, reset password, akun dinonaktifkan, privilege dicabut, remember-me, dan session lama | Cookie `Secure`, `HttpOnly`, `SameSite` sesuai alur; session ID berubah setelah login; logout membatalkan session terkait; pencabutan akses berlaku sesuai kebijakan tertulis | Backend |
| SEC-05 | Input dan output: validasi server, query berparameter, allowlist field, encoding, sanitasi HTML bila diperlukan | Telusuri Form Request/controller/query, raw SQL, mass assignment, Vue `v-html`, error dan data Inertia; uji input batas dan field tambahan | Input salah ditolak; field sensitif tidak dapat ditimpa; konten pengguna tidak menjadi script; error dan props tidak membawa secret | Backend + frontend |
| SEC-06 | CSRF dan CORS: perubahan state tidak memakai GET, autentikasi cookie terlindungi | Periksa pengecualian middleware, route termasuk impersonasi; uji request tanpa token serta origin tidak sah pada operasi mutasi | Request perubahan tanpa proteksi yang sah ditolak; origin hanya yang diperlukan; CORS bukan pengganti autentikasi | Backend |
| SEC-07 | File, impor dan ekspor: batas ukuran/jumlah/isi, nama server, storage privat, otorisasi unduh | Review bukti, surat pernyataan, XLSX impor dan ekspor; uji file sintetis salah format, scope asing, batas kecil dan formula spreadsheet | File tidak bisa dieksekusi/diakses langsung tanpa izin; tipe/ukuran/jumlah divalidasi; impor/ekspor tidak membocorkan data atau menjalankan formula berbahaya ketika dibuka | Backend |
| SEC-08 | Secret dan deployment: credential di luar source/frontend, debug mati, least privilege | Review pola konfigurasi dan artefak publik; lakukan scan secret lokal termasuk riwayat secara terkontrol tanpa menampilkan nilainya; operator verifikasi izin source/storage, akun DB, worker dan backup | Tidak ada secret aktif terekspos; debug mati; proses hanya dapat menulis lokasi yang diperlukan; credential bocor dirotasi, bukan sekadar dihapus | Operasional + backend |
| SEC-09 | Header dan cache: CSP, pembatasan framing, MIME, referrer dan cache data privat | Bandingkan template dengan respons efektif HTML/Inertia, error, redirect, file privat dan aset publik; rencanakan CSP report-only tanpa mengirim isi sensitif | Header efektif sesuai konteks; halaman/file privat tidak masuk shared cache; script policy diuji sebelum enforcement; fitur sah tetap bekerja | Operasional + frontend |
| SEC-10 | Resource dan integrasi: batas request/body/waktu/concurrency serta tujuan jaringan | Review rate limiter, pagination, impor, ekspor, unduh, retry queue dan pengaturan SMTP; uji dummy tanpa koneksi luar | Batas konsisten di aplikasi/proxy; job dan retry terbatas; tujuan integrasi dan TLS divalidasi; akses konfigurasi integrasi memerlukan izin serta konfirmasi sensitif | Backend + operasional |
| SEC-11 | Supply chain dan CI: runtime didukung, lockfile, advisory dan secret gate | Inventaris versi lockfile/runtime; scan advisory dengan metode disetujui; review workflow, permission, action pinning dan hasil tes relevan | Temuan ditriase berdasar reachability; kerentanan terkonfirmasi yang melanggar gate tidak dirilis; pengecualian punya alasan, pemilik dan kedaluwarsa | Maintainer CI |
| SEC-12 | Audit, retensi dan pemulihan: log aman, alert, backup dan restore | Review sanitasi audit, cakupan tindakan sensitif, izin/rotasi semua log, backup dan runbook insiden; operator lakukan restore terisolasi dengan data sintetis | Aksi sensitif dapat ditelusuri tanpa password/token; kegagalan penting memicu alert; retensi disepakati; restore DB dan file privat terbukti memenuhi target pemulihan | Operasional + pemilik data |

### Fokus tambahan khusus SIP-TUNTAS

- **Impersonasi:** hanya aktor berizin; identitas aktor asli tetap tercatat; mode read-only benar-benar menolak perubahan, termasuk ekspor/impor/job bila kebijakan melarangnya; keluar dari impersonasi memulihkan konteks yang benar.
- **Tim verifikator:** anggota tim lain tidak memperoleh data melalui daftar, detail, pencarian, agregasi dashboard, notifikasi, unduh atau ekspor. Perubahan penugasan tidak menyisakan akses lama.
- **Workflow:** review, finalize, close, reopen dan koreksi memerlukan role serta state yang tepat. Request paralel tidak menggandakan persetujuan atau melewati state transition.
- **Operasi berisiko:** penghapusan permanen, ubah izin, reset password/TOTP, pengaturan aplikasi dan SMTP memerlukan pemeriksaan ulang otorisasi, konfirmasi yang sesuai serta audit tanpa credential.
- **Integrasi SMTP:** nilai konfigurasi tidak membocorkan credential ke UI/log; uji koneksi tidak menjadi sarana akses jaringan internal yang tidak diizinkan. Batas tujuan harus disepakati sesuai kebutuhan operator.

## 4. Urutan kerja dan hasil tiap tahap

| Tahap | Prasyarat | Pekerjaan | Hasil dan gerbang selesai |
| --- | --- | --- | --- |
| A. Menetapkan cakupan | Persetujuan pemilik | Kunci standar, commit, role, klasifikasi data, endpoint dan lingkungan; tetapkan owner serta kebutuhan sandbox | Inventaris dan matriks akses disetujui; batas uji serta blocker tercatat |
| B. Memeriksa source | A | Telusuri SEC-01 sampai SEC-12; cocokkan tes yang sudah ada; catat kandidat dan fakta deployment yang belum diketahui | Setiap requirement punya lokasi pemeriksaan, status awal dan rencana bukti; tidak mengklaim aman dari konfigurasi saja |
| C. Memverifikasi perilaku | B dan sandbox tersedia | Jalankan tes terarah yang sudah ada, tambah kasus untuk celah nyata bila masuk tahap perbaikan; lakukan verifikasi independen atas kandidat temuan | Temuan terkonfirmasi punya boundary, dampak, reproduksi sintetis dan bukti; sisanya tetap `needs_validation`/`rejected` |
| D. Memperbaiki dan mengoptimasi | Temuan tervalidasi dari C; dapat berjalan per batch tanpa menunggu semua area selesai | Terapkan perubahan sempit menurut prioritas; reviewer berbeda memeriksa perubahan sensitif | Perbaikan disertai tes regresi yang gagal sebelum perubahan dan lulus sesudahnya; alur bisnis sah tetap bekerja |
| E. Memverifikasi deployment dan pemulihan | D serta izin operator | Validasi konfigurasi efektif, cookie/header, permission, log, backup, restore dan rollback di lingkungan berizin | Checklist operasional dengan bukti tersanitasi; blocker deployment tidak diubah menjadi lulus |
| F. Menutup dan menjaga baseline | C sampai E selesai sesuai cakupan | Jalankan suite terkait, dokumentasikan risiko tersisa, aktifkan gate dan pemilik tindak lanjut | Keputusan rilis tercatat; cakupan parsial dinyatakan; pemantauan dan pemeriksaan ulang terjadwal |

Waktu dan jumlah batch ditentukan setelah tahap A/B, berdasarkan ukuran cakupan, kandidat temuan, kapasitas reviewer dan ketersediaan lingkungan. Jangan memberi janji durasi sebelum inventaris selesai.

## 5. Memanfaatkan pengujian yang tersedia

File berikut **sudah ada**, tetapi keberadaannya bukan bukti cakupan atau kelulusan. Baca skenario serta assertion dahulu; gunakan runner yang sudah tersedia, tanpa framework baru.

| Kelompok | Titik awal pengujian |
| --- | --- |
| Login, reset dan MFA | [AuthenticationTest](../tests/Feature/Auth/AuthenticationTest.php), [PasswordResetTest](../tests/Feature/Auth/PasswordResetTest.php), [TwoFactorChallengeTest](../tests/Feature/Auth/TwoFactorChallengeTest.php), [SecurityTest](../tests/Feature/Settings/SecurityTest.php) |
| Otorisasi dan impersonasi | [AdministrationTest](../tests/Feature/AdministrationTest.php), [ImpersonationTest](../tests/Feature/ImpersonationTest.php), [VerifierTeamIsolationTest](../tests/Feature/VerifierTeamIsolationTest.php) |
| File, workflow dan penghapusan | [CompletionStatementTest](../tests/Feature/CompletionStatementTest.php), [HistoricalFindingImportTest](../tests/Feature/HistoricalFindingImportTest.php), [VerificationApprovalTest](../tests/Feature/VerificationApprovalTest.php), [PermanentDeletionTest](../tests/Feature/PermanentDeletionTest.php) |
| Ekspor, log dan error | [ExportOptimizationTest](../tests/Feature/ExportOptimizationTest.php), [AuditSanitizationTest](../tests/Unit/AuditSanitizationTest.php), [OperationsHealthTest](../tests/Feature/OperationsHealthTest.php), [HttpErrorResponseTest](../tests/Feature/HttpErrorResponseTest.php) |
| Konsistensi PostgreSQL | [WorkflowConcurrencyTest](../tests/Postgres/WorkflowConcurrencyTest.php), [WorkflowPostgresTest](../tests/Postgres/WorkflowPostgresTest.php) |

Urutan validasi: kasus relevan yang sudah ada, kasus regresi yang benar-benar diperlukan, lalu suite terkait. Jalankan suite lebih luas bila perubahan menyentuh middleware/auth bersama atau hasil terarah menunjukkan regresi. Kasus yang dilewati pada jalur keamanan kritis harus dijelaskan; tes yang tidak berjalan bukan bukti lulus.

## 6. Roadmap optimasi keamanan

Prioritas di bawah adalah **urutan pekerjaan usulan**, bukan severity temuan saat ini. Severity baru diberikan setelah dampak dan prasyarat terbukti. SLA penanganan harus disetujui pemilik sebelum pelaksanaan.

| Prioritas | Kapan digunakan | Optimasi setelah bukti tersedia | Bukti penutupan |
| --- | --- | --- | --- |
| P0: penahanan segera | Ada kebocoran secret aktif, akses tanpa izin berdampak besar, atau insiden terkonfirmasi | Batasi jalur terdampak, cabut credential/session terkait, rotasi secret, lindungi bukti dan koordinasikan respons insiden | Akses tidak sah tertutup; credential lama tidak berlaku; cakupan dampak ditangani; pemulihan tervalidasi |
| P1: penghambat rilis | Kontrol minimum gagal pada auth, scope data, file privat, operasi admin atau deployment | Perbaiki invariant pada titik keputusan server terakhir; pertahankan pemeriksaan ownership/role; benahi session, validasi dan konfigurasi yang terbukti salah | Reproduksi lama ditolak; tes negatif dan alur sah lulus; reviewer menyetujui |
| P2: penguatan terukur | Risiko utama terkendali, tetapi ketahanan atau deteksi belum cukup | Perluas CSP bertahap lewat report-only dan nonce bila perlu; sesuaikan rate limit menurut peran/biaya; kurangi izin proses; lengkapi sanitasi, retensi, alert dan restore drill | Tidak mematahkan frontend/SSO/alur sah; batas dan alert teruji; restore memenuhi target yang disetujui |
| P3: pencegahan berulang | Baseline operasional sudah terbukti | Jadikan tes auth/scope bagian gate CI, triase advisory rutin, pemeriksaan akses berkala, review perubahan sensitif dan latihan insiden | Gate mendeteksi regresi; pengecualian tidak permanen; owner dan jadwal review aktif |

### Batas optimasi

- Gunakan fitur Laravel, Fortify, Nginx serta dependency yang sudah tersedia sebelum menambah paket atau layanan.
- Jangan refactor global, memasang WAF, mengganti sistem login, atau menambah scanner SaaS hanya untuk memenuhi checklist. WAF bukan pengganti perbaikan otorisasi.
- Jangan mempercepat respons dengan shared cache pada data privat, menonaktifkan audit, mengurangi hashing tanpa evaluasi, atau memperlonggar batas file secara global.
- Perubahan session dapat mengeluarkan pengguna; enforcement MFA dapat mengunci admin; CSP dapat memblokir script. Siapkan pemulihan akun, rollout dan rollback sebelum aktivasi.
- Setiap batch berisi perubahan source/config minimum, tes regresi terarah, catatan deployment dan cara rollback. Jangan otomatis membatalkan rotasi credential yang bocor ketika rollback aplikasi.

## 7. Kriteria rilis dan penerimaan risiko

Rilis dapat direkomendasikan hanya jika:

- Semua SEC-01 sampai SEC-12 mempunyai status, bukti, reviewer dan cakupan yang jelas. `Tidak berlaku` memerlukan alasan, bukan jalan pintas.
- Tidak ada kerentanan terkonfirmasi Critical/High yang belum diperbaiki; kondisi insiden P0 tertangani. Temuan lain punya keputusan tertulis sesuai risiko.
- Tidak ada kontrol wajib terkait auth, isolasi data, akses file, secret atau pemulihan yang masih gagal atau terblokir tanpa keputusan risiko eksplisit dari pihak berwenang. Pengecualian tidak mengubah hasil tes menjadi lulus.
- Tes negatif mencakup guest, pengguna nonaktif, role tanpa izin, objek asing, tim berbeda, session lama dan state workflow tidak sah.
- Konfigurasi efektif deployment, bukan hanya template, terverifikasi. Backup, restore, alert serta rollback mempunyai bukti yang masih relevan.
- Perbaikan tidak merusak alur bisnis sah; cakupan yang belum diuji tetap disebutkan. Tidak ada klaim bahwa satu audit mencakup seluruh risiko.

Penerimaan risiko mencatat alasan, dampak, kontrol kompensasi, pemilik, tanggal berakhir dan jadwal pemeriksaan ulang. Risiko baru atau perubahan auth/permission/upload/deployment membuka pemeriksaan ulang area terkait.

## 8. Hasil pelaksanaan yang diharapkan

Artefak berikut dibuat pada **tahap pelaksanaan audit**, bukan diklaim sudah tersedia dari dokumen ini:

1. Matriks minimum requirement dengan hasil dan bukti non-rahasia.
2. Daftar temuan terverifikasi: principal, input, boundary yang dilanggar, resource terdampak, kondisi, dampak, lokasi source dan perbaikan minimum.
3. Daftar `needs_validation` dengan fakta yang belum tersedia, blocker dan penanggung jawab validasi.
4. Backlog P0 sampai P3 dengan owner, dependensi, acceptance criteria dan rollback.
5. Hasil pengujian ulang serta keputusan rilis/risiko tersisa.

Hasil audit sensitif disimpan di lokasi terbatas di luar repository secara default; jangan memasukkan credential, payload berisi data nyata atau log mentah ke version control. Rencana ini aman dibagikan ke tim karena hanya berisi cakupan, tautan source dan prosedur.
