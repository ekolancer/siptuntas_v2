# SIP-TUNTAS: Rencana Implementasi dan Kriteria Penerimaan

> **Perubahan 2 November 2026:** Relasi berlaku adalah satu laporan banyak temuan dan setiap temuan tepat satu saran aktif. Lihat [flowchart v3](05-flowchart-temuan-apip.md) dan [catatan perubahan](08-single-recommendation.md). Bagian banyak saran per temuan di bawah merupakan rancangan lama.


> **Perubahan alur 1 November 2026:** Untuk peran Verifikator, persetujuan Admin, pengembalian, dan Pernyataan Tuntas, gunakan [flowchart v2](05-flowchart-temuan-apip.md) dan [rencana perubahan](06-rencana-perbaikan-alur-temuan.md). Bagian terkait dalam dokumen awal ini bersifat historis; kontrak baru dan hasil pemeriksaan tersedia pada [validasi implementasi](07-validasi-alur-temuan.md).

Versi 1.0 | 27 Oktober 2026 | Status: rencana pekerjaan, belum dieksekusi.

Rencana ini mengubah kebutuhan FR/NFR pada dokumen 01 menjadi tahap kerja dan bukti penerimaan. Estimasi kalender belum dibuat karena kapasitas tim, lingkungan, dan volume data belum diketahui. Urutan berikut merupakan usulan teknis U, bukan jadwal rilis yang dijanjikan.

## 1. Prinsip pelaksanaan

Pembangunan dilakukan pada proyek baru. ZIP lama tetap menjadi referensi; tidak ada deployment atau mutasi produksi dalam penyusunan paket ini. Setiap tahap menghasilkan implementasi yang dapat diperiksa melalui alur pengguna dan bukti pengujian.

Aturan bisnis, akses, audit, dan integritas data dibangun sebelum polesan UI akhir. UI minimum tetap tersedia sepanjang tahap agar pemilik proses dapat menilai perilaku. Aksesibilitas dan keadaan kosong/loading/gagal tidak ditunda menjadi pekerjaan tambahan setelah fitur dianggap selesai.

Skenario uji diturunkan dari keputusan K dan invariant, bukan sekadar mencocokkan bentuk kode. Pemeriksaan SQL/concurrency memakai PostgreSQL target; SQLite tidak menjadi satu-satunya bukti untuk partial index, constraint, decimal, atau lock.

## 2. Tahap dan gerbang hasil

| Tahap                                | Pekerjaan                                                                                                                         | Hasil yang dapat diperiksa                                               | Gerbang sebelum lanjut                                                                      |
| ------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------- |
| P-0: penguncian rancangan            | Tinjau register K/U/T; inventaris modul lama; tetapkan T-01, T-06, T-10 awal                                                      | Spesifikasi, ERD, katalog permission dan sumber kebutuhan yang konsisten | Tidak ada kontradiksi bisnis material; usulan yang dipakai migration teridentifikasi        |
| P-1: fondasi aplikasi                | Laravel/Vue/Inertia/TypeScript; koneksi PostgreSQL; konfigurasi environment; CI; session/queue; request_id; kanal log tersanitasi | Aplikasi dasar lokal/staging, build dan pemeriksaan dasar berjalan       | Versi dependency dikunci; tidak ada secret dalam repo/log; jalur pemeriksaan terdokumentasi |
| P-2: organisasi, akun, akses         | Master organisasi; pegawai minimum; akun; role/permission; satu assignment aktif; login/TOTP; audit fondasi                       | Login dan pengelolaan akses end-to-end dengan data sintetis              | AC-01 sampai AC-07 dan AC-30/35 sampai AC-38 sesuai cakupan; T-06/T-10 selesai              |
| P-3: laporan dan acuan               | Tabel laporan, temuan, saran, versi acuan; identitas unik; inisialisasi BTL; koreksi/pengalihan                                   | Input satu laporan banyak temuan untuk semua sumber                      | AC-08 sampai AC-14; T-02/T-11 yang memengaruhi struktur selesai                             |
| P-4: bukti dan penilaian             | Upload privat, link, pengajuan per saran, review, finalisasi SS/BSS, invalidasi versi, nominal eksak                              | Siklus PIC sampai verifikator dengan riwayat                             | AC-15 sampai AC-23; T-03 selesai; pengujian stale request dan payload nominal lulus         |
| P-5: lifecycle laporan               | Eligibility, close/reopen, snapshot, koreksi setelah reopen, lock/version konsisten                                               | Laporan ditutup dan dibuka kembali dengan finding terdampak terpilih     | AC-24 sampai AC-29; uji race dan audit rollback lulus                                       |
| P-6: dashboard, ekspor, antarmuka    | Metrik bersama; filter scope; daftar/detail lintas inspektorat; ekspor job; desain responsif formal                               | Semua angka dan hasil ekspor dapat direkonsiliasi ke data terlihat       | AC-31 sampai AC-34; T-08/T-09 selesai untuk rilis                                           |
| P-7: modul pendukung dan operasional | Pegawai/diklat lengkap; berita/dokumen/persuratan hasil inventaris; settings SMTP/tema; audit UI; monitoring/retensi              | Modul pendukung terintegrasi dan halaman operasional                     | AC-39 sampai AC-45; T-04/T-05/T-12 sesuai fitur aktif selesai                               |
| P-8: kesiapan penggunaan             | UAT lintas sumber/role; input ulang master/data awal; backup/restore; uji beban; pemeriksaan aksesibilitas; runbook               | Bukti penerimaan, catatan batas, paket deployment yang dapat direview    | Semua AC wajib lulus; T-07 selesai; persetujuan rilis pada hasil konkret                    |

Audit tidak baru ditambahkan pada P-7. Fondasinya dimulai P-1/P-2 dan setiap tindakan baru diwajibkan menambahkan event serta pengujian sejak tahap pembangunannya. P-7 melengkapi pencarian/ekspor/retensi dan antarmuka operasional.

## 3. Urutan dependensi

```mermaid
flowchart TD
    P0["Rancangan dan versi dependency"] --> P1["Fondasi aplikasi dan observabilitas"]
    P1 --> P2["Organisasi, akun, akses, audit"]
    P2 --> P3["Laporan, temuan, acuan"]
    P3 --> P4["Bukti, review, finalisasi"]
    P4 --> P5["Close, reopen, concurrency"]
    P5 --> P6["Dashboard, ekspor, UI"]
    P2 --> P7["Modul pendukung dan operasional"]
    P6 --> P8["UAT dan kesiapan penggunaan"]
    P7 --> P8
```

P-7 dapat dikerjakan setelah fondasi akses stabil apabila tersedia kapasitas tim. Dokumen ini tidak menginstruksikan pembentukan agent atau tim paralel. Perubahan pada schema/settings/audit bersama tetap dikoordinasikan.

## 4. Kriteria penerimaan terukur

Semua data contoh adalah fixture sintetis. Hasil berikut adalah hasil yang diharapkan; kolom ini bukan laporan bahwa pengujian sudah dijalankan.

### Organisasi, akun, dan akses

| ID    | Kebutuhan    | Kondisi dan tindakan                                                                                   | Hasil yang harus dibuktikan                                                                                                                     |
| ----- | ------------ | ------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| AC-01 | FR-01        | Buat Eselon I dan dua Eselon II, lalu coba parent yang membentuk loop                                  | Hubungan sah tersimpan; loop ditolak backend tanpa perubahan sebagian                                                                           |
| AC-02 | FR-01, FR-08 | Pilih handling unit yang bukan inspektorat Eselon II aktif atau pasangan unit diperiksa yang tidak sah | Submit ditolak; pilihan unit inspeksi tidak mengganti audited_unit                                                                              |
| AC-03 | FR-02        | Buat pegawai/diklat, lalu buat akun dari pegawai tersebut                                              | Profil dan autentikasi terpisah; relasi stabil; pengarsipan mengikuti kebijakan; aturan akun ganda mengikuti T-06                               |
| AC-04 | FR-03, FR-27 | Nonaktifkan akun yang sedang login, lalu panggil endpoint dan jalankan job yang dipicunya              | Request/job berikutnya ditolak atau dibatalkan sesuai kebijakan; perubahan dan penolakan diaudit                                                |
| AC-05 | FR-04        | Ganti nama Admin menjadi Verifikator tanpa mengubah grant; uji findings.finalize                       | Kemampuan tetap sama pada scope yang sah; tidak ada ketergantungan pada label/ID role                                                           |
| AC-06 | FR-04        | Alihkan permission finalize ke role lain; cabut grant dari role lama termasuk ketika ada cache/sesi    | Penerima baru dapat bertindak; penerima lama ditolak pada request/job berikutnya; perubahan bersamaan tidak menyelundupkan keputusan tanpa izin |
| AC-07 | FR-05        | Dua transaksi mencoba membuat assignment aktif kedua untuk satu user                                   | Constraint/transaksi memastikan hanya satu assignment aktif; assignment unit tidak valid ditolak                                                |

### Laporan dan acuan

| ID    | Kebutuhan    | Kondisi dan tindakan                                                                        | Hasil yang harus dibuktikan                                                                                                          |
| ----- | ------------ | ------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| AC-08 | FR-06        | Simpan sumber/tanggal/judul sama dengan variasi huruf dan spasi; ulangi pada sumber berbeda | Duplikasi pada sumber sama ditolak, termasuk race dua insert; sumber berbeda boleh; koreksi judul/tanggal mempertahankan ID internal |
| AC-09 | FR-07        | Pada APIP, BPK, dan BPKP masing-masing buat laporan dengan tiga finding                     | Semua sumber mempunyai relasi identik; finding 1 dapat final tanpa menunggu finding 2/3                                              |
| AC-10 | FR-08, FR-09 | Catat finding keuangan Rp100 juta dan finding nonkeuangan                                   | Keduanya BTL; financial initial_btl Rp100 juta, pengakuan awal 0; nonfinancial nominal null                                          |
| AC-11 | FR-10        | Alokasikan Rp60 juta dan Rp40 juta pada acuan Rp100 juta, lalu coba Rp60 juta + Rp50 juta   | Alokasi tepat dapat difinalisasi; ketidakcocokan terlihat dan finalisasi keuangan ditolak, tanpa menjumlah induk dan anak            |
| AC-12 | FR-10, FR-19 | Saran nonkeuangan direview dan difinalisasi SS tanpa nominal positif                        | Dapat selesai berdasarkan substansi; nominal tidak masuk rekap rupiah; payload nominal terlarang ditolak                             |
| AC-13 | FR-11        | Koreksi acuan/isi saran/unit pada finding A yang sudah final ketika report open             | Alasan dan versi lama tersimpan; review/final A tidak berlaku; finding B tetap; closed report menolak koreksi                        |
| AC-14 | FR-12        | Alihkan finding dari Inspektorat I ke II                                                    | Riwayat lengkap; pengguna scope I kehilangan akses dan scope II memperoleh akses sesuai permission; review/final tetap berlaku       |

### Bukti, review, dan finalisasi

| ID    | Kebutuhan | Kondisi dan tindakan                                                                                    | Hasil yang harus dibuktikan                                                                                                                         |
| ----- | --------- | ------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| AC-15 | FR-13     | Kirim nominal, deskripsi, dua file dan satu link; satu file mendukung dua saran                         | Relasi bukti jelas; nilai tidak terhitung dua kali; file privat/format terlarang/oversize ditangani sesuai T-03                                     |
| AC-16 | FR-14     | Revisi nominal/deskripsi/lampiran finding A setelah final                                               | Nomor revisi naik; review/final A dibatalkan; riwayat lama tetap; finding B tidak berubah                                                           |
| AC-17 | FR-15     | Submit review dengan satu saran belum direview, atau memakai submission/content lama                    | Ditolak; review lengkap atas versi terbaru menyimpan nominal/deskripsi terpisah dari klaim                                                          |
| AC-18 | FR-16     | Ubah nilai/hasil review setelah final berlaku                                                           | Final yang merujuk review lama kehilangan keberlakuan; tidak mengubah nilai klaim; finalisasi ulang diperlukan                                      |
| AC-19 | FR-17     | Pilih SS pada acuan Rp100 juta; review Rp80 juta, lalu review Rp100 juta; manipulasi request nominal SS | Rp80 juta tidak memenuhi SS financial; Rp100 juta dapat dipakai jika substansi lengkap; server mengambil review berlaku, bukan nominal buatan klien |
| AC-20 | FR-18     | Pilih BSS tanpa nilai, dengan nilai 0, Rp75 juta, negatif, serta lebih dari acuan Rp100 juta            | Kosong/negatif/melebihi acuan ditolak; 0 dan Rp75 juta dapat dipakai jika alasan dan syarat lain lengkap; perbedaan dari review tercatat            |
| AC-21 | FR-19     | Sisa keuangan nol tetapi substansi belum sesuai, dan satu saran nonfinancial belum SS                   | Tidak otomatis SS; finding/laporan belum memenuhi syarat selesai/close                                                                              |
| AC-22 | FR-20     | Acuan Rp100 juta; final pertama Rp75 juta, berikutnya Rp90 juta; lalu revisi membatalkan final          | Pengakuan aktif Rp90 juta dan sisa Rp10 juta, bukan Rp165 juta; setelah invalidasi ditandai belum final dan riwayat tetap tersedia                  |
| AC-23 | FR-21     | Finding berisi financial dan nonfinancial; salah satu final BSS atau stale                              | Finding belum SS; baru selesai jika semua item SS berlaku; tahap proses terpisah dari status bisnis                                                 |

### Lifecycle laporan

| ID    | Kebutuhan    | Kondisi dan tindakan                                                                                 | Hasil yang harus dibuktikan                                                                                              |
| ----- | ------------ | ---------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| AC-24 | FR-22        | Laporan tanpa finding, laporan sebagian SS, dan laporan semua SS                                     | Dua kondisi pertama tidak eligible; kondisi terakhir eligible namun tetap open sampai close dieksekusi                   |
| AC-25 | FR-23        | Close dengan permission kurang, scope parsial, alasan kosong, atau versi laporan lama                | Ditolak tanpa event sukses; close sah mencatat actor/alasan/snapshot semua finding dalam transaksi                       |
| AC-26 | FR-23/NFR-02 | Dua koneksi DB berlomba close melawan revisi bukti, review, koreksi, atau penambahan finding         | Tidak pernah tercipta closed report dengan final tidak berlaku; salah satu menunggu/konflik/ditolak sesuai urutan commit |
| AC-27 | FR-24        | Pada report closed, coba semua endpoint mutasi turunannya, direct URL, job, dan import yang tersedia | Semuanya menolak perubahan bisnis; baca/ekspor berizin tetap tersedia                                                    |
| AC-28 | FR-25, FR-26 | Reopen dengan alasan dan hanya finding B terdampak pada laporan A/B/C                                | Report open; B kehilangan penilaian aktif, A/C tetap; snapshot sebelum perubahan dan audit tersimpan                     |
| AC-29 | FR-26        | Coba close ulang sebelum B kembali SS, lalu setelah B final SS terkini                               | Percobaan pertama ditolak; kedua membuat event close baru; riwayat penutupan sebelumnya tidak ditimpa                    |

### Scope dan distribusi

| ID    | Kebutuhan    | Kondisi dan tindakan                                                                                              | Hasil yang harus dibuktikan                                                                                                         |
| ----- | ------------ | ----------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| AC-30 | FR-27, FR-29 | Empat akun scope global, audited Eselon I, audited Eselon II, handling inspectorate mengakses ID dalam/luar scope | Daftar dan aksi langsung konsisten; semua izin tetap mensyaratkan permission; global read tidak menjadi finalize/close              |
| AC-31 | FR-28, FR-29 | Bandingkan daftar, pencarian, autocomplete, grafik, nominal, dan file pada scope sama                             | Himpunan data serta agregat sesuai resolver yang sama; eager relation/cache tidak membocorkan data unit lain                        |
| AC-32 | FR-28, FR-30 | Laporan mempunyai finding lintas inspektorat; akun hanya melihat sebagian                                         | Respons tidak memuat rincian, nominal, atau total tersembunyi; metrik parsial berlabel cakupan; close tidak memakai subtotal        |
| AC-33 | FR-30        | Sysadmin atau IRTAMA diberi read global tanpa permission tindakan tertentu                                        | Backend menolak tindakan yang tidak diberikan; tidak ada bypass nama role                                                           |
| AC-34 | FR-31        | Ekspor diajukan, lalu assignment/permission dicabut sebelum job jalan atau file diunduh                           | Job/download memeriksa ulang dan menolak cakupan lama; hasil ekspor privat, berizin, kedaluwarsa sesuai konfigurasi; audit tercatat |

### TOTP dan konfigurasi

| ID    | Kebutuhan | Kondisi dan tindakan                                                                              | Hasil yang harus dibuktikan                                                                                                                  |
| ----- | --------- | ------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| AC-35 | FR-32     | Instalasi baru dan akun baru                                                                      | totp_required false; akun belum terkonfirmasi TOTP; login password sesuai akses; aktivasi mandiri mengikuti mode opsional                    |
| AC-36 | FR-33     | Sysadmin mengubah policy wajib; akun belum aktif melakukan login berikutnya                       | Hanya alur enroll/confirm/recovery setup/logout yang tersedia; direct API/dashboard ditolak sampai kode valid                                |
| AC-37 | FR-34     | Akun TOTP aktif login, mencoba disable saat wajib, lalu policy kembali opsional                   | Challenge berjalan; disable saat wajib ditolak; perubahan policy tidak menghapus faktor aktif                                                |
| AC-38 | FR-35     | Gunakan recovery code dua kali dan jalankan reset faktor melalui petugas berizin                  | Code sekali pakai; reset mengikuti verifikasi/alasan/audit; sesi lama ditangani; tidak ada secret/OTP/code di log                            |
| AC-39 | FR-36     | Ubah SMTP/tema/identitas/policy retensi dengan akun berizin dan tanpa izin                        | Hak terpisah ditegakkan; secret disamarkan; audit mencatat aksi tanpa secret; uji SMTP nyata hanya pada penerima disetujui                   |
| AC-40 | FR-37     | Jalankan inventaris dan skenario tiap modul pegawai/diklat/berita/dokumen/persuratan yang dipilih | CRUD/baca/publikasi/arsip/ekspor yang masuk scope mempunyai akses/audit; halaman statis lama tidak dilaporkan sebagai fitur workflow selesai |

### Audit dan operasional

| ID    | Kebutuhan | Kondisi dan tindakan                                                                                    | Hasil yang harus dibuktikan                                                                                                                        |
| ----- | --------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| AC-41 | FR-38     | Jalankan seluruh katalog aksi termasuk baca, cari, export, login gagal dan akses ditolak                | Setiap aksi mempunyai event utama dengan actor/result/request_id yang benar; identitas login yang diketik tidak dianggap actor terautentikasi      |
| AC-42 | FR-38     | Paksa penyimpanan audit sukses gagal saat finalisasi/nominal/permission/close                           | Perubahan kritis rollback; tidak ada audit sukses palsu; kegagalan punya jalur log independen                                                      |
| AC-43 | FR-39     | Masukkan payload password/token/OTP/SMTP, arsipkan user/finding, baca/ekspor audit dengan scope berbeda | Rahasia tidak muncul di audit/log/ekspor; riwayat tidak cascade; pembaca tanpa izin ditolak; pembacaan log sendiri diaudit                         |
| AC-44 | FR-40     | Hentikan koneksi DB, worker, atau scheduler secara terkontrol pada staging                              | Gangguan dapat ditemukan lewat kanal/heartbeat yang tidak bergantung penuh pada komponen gagal; checked_at dan stale terlihat                      |
| AC-45 | FR-40     | Jalankan job lintas user, retry, pembersihan/arsip, serta pengujian SMTP pada lingkungan uji            | Context actor tidak bocor antarjob; request_id dapat ditelusuri; hasil retensi tercatat; status queued/SMTP accepted dibedakan dari inbox delivery |

## 5. Pengujian lintas kebutuhan nonfungsional

| Area           | Pengujian                                                                                                             | Bukti yang disimpan                                                       |
| -------------- | --------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------- |
| Nominal eksak  | Angka besar mendekati batas, nol, pecahan sesuai T-02, string locale ambigu, operasi backend dan serialisasi frontend | Expected value hasil perhitungan desimal independen; nilai DB dan respons |
| Integritas     | Constraint, FK, assignment race, identitas laporan race, versi lintas finding                                         | Hasil PostgreSQL nyata dengan transaksi terpisah                          |
| Otorisasi      | Kombinasi permission/role/scope, direct endpoint, bulk action, file, search, queue, cache                             | Tabel input dan hasil; daftar endpoint yang sudah diperiksa               |
| Aksesibilitas  | Keyboard, label, fokus setelah error/modal, kontras, pembesaran, mobile, tabel besar                                  | Temuan yang dapat direproduksi dan bukti perbaikan sesuai target T-09     |
| Performa       | Volume T-08, daftar/log pagination, agregat scope, ekspor, kontensi satu laporan                                      | Latensi dan throughput dengan environment/fixture tercatat                |
| Pemulihan      | Backup DB + file + kunci, restore ke lingkungan bersih, validasi referensi dan audit                                  | Waktu restore, data uji yang cocok, hasil terhadap RPO/RTO T-07           |
| Observabilitas | Correlation request/job/error, secret redaction, DB outage, worker heartbeat, stale monitoring                        | Cuplikan tersanitasi dan hasil pemeriksaan independen                     |

Jumlah test atau persentase coverage sendiri tidak menjadi bukti bahwa seluruh kebutuhan terpenuhi. Status penerimaan memakai pass, partial, fail, atau inconclusive dengan lingkungan dan hasil aktual.

## 6. Data uji acuan

Fixture minimum memuat dua unit Eselon I, masing-masing dua Eselon II; Inspektorat I/II/III; pegawai dan akun role awal; laporan dari setiap sumber; laporan lintas inspektorat; saran financial dan nonfinancial; revisi bukti/review; final aktif dan stale; serta report closed/reopened.

Gunakan identitas sintetis dan berkas uji tanpa informasi personal nyata. Rahasia tes tidak disertakan dalam snapshot atau deliverable. Fixture sengaja memuat nilai/nama serupa untuk memeriksa salah gabung data dan cache lintas scope.

## 7. Inventaris kode lama sebelum implementasi

| Area                      | Referensi ZIP                                    | Perlakuan                                                                |
| ------------------------- | ------------------------------------------------ | ------------------------------------------------------------------------ |
| Routing dan modul         | application/config/routes.php, controllers       | Daftar endpoint dan halaman sebagai checklist inventaris                 |
| Akses                     | AccessController.php, AccessPolicy.php           | Pelajari perilaku/risiko; bangun policy baru sesuai scope baru           |
| Temuan dan penilaian      | AdminTemuanController.php, SimpatiController.php | Peta gap; query controller lama tidak dipindahkan mentah                 |
| Lifecycle                 | FindingLifecycle.php, migration close/reopen     | Aturan versi/lock menjadi referensi; lifecycle baru berada di report     |
| Data                      | siptuntas-dev.sql, migrations, database/*.sql    | Pahami field/master; bukan baseline migration PostgreSQL baru            |
| Konten/pegawai/persuratan | controllers/views/model terkait                  | Tetapkan subfitur aktif bersama pemilik proses pada T-12                 |
| Tests                     | tests/*smoke.php                                 | Sumber skenario historis; bukan bukti aplikasi Laravel sudah benar       |
| Graphify                  | graphify-out                                     | Snapshot lama; jangan memakai graph lama sebagai bukti perubahan terbaru |

Tidak ada keharusan membangun ulang semua bentuk tabel/halaman lama. Kebutuhan aktif ditetapkan dari K dan inventaris T-12, lalu dipetakan ke model baru.

## 8. Pengisian ulang data dan penerimaan pengguna

1. Verifikasi master organisasi termasuk klasifikasi inspektorat dan hubungan induk.
2. Verifikasi pegawai serta akun awal, termasuk jalur pemulihan pengelola akses.
3. Konfigurasikan role, grant, dan satu assignment scope per akun; uji akses memakai akun representatif.
4. Input ulang laporan/temuan/saran dan rekonsiliasi nilai acuan, tanpa mengambil status ambigu dari arsip lama.
5. Lakukan UAT APIP/BPK/BPKP, nonkeuangan, laporan lintas inspektorat, revisi, koreksi, close/reopen, dan TOTP wajib.
6. Tinjau hasil audit/monitoring, panduan pengguna, backup/restore, dan batas tersisa sebelum penggunaan nyata.

Daftar masalah UAT membedakan pelanggaran kebutuhan, usulan perubahan kebutuhan, dan hambatan environment. Perubahan kebutuhan setelah baseline memperoleh ID keputusan baru dan memutakhirkan ERD/matriks/test terkait.

## 9. Definisi selesai per tahap dan rilis

Tahap selesai ketika fitur yang dijanjikan tahap itu dapat dijalankan, AC terkait mempunyai bukti baru, source/config/schema konsisten, log tidak mengandung secret, serta dokumentasi sesuai perilaku. Kegagalan yang berasal dari environment tetap dilaporkan sebagai gap, bukan dianggap lulus.

Sebelum rilis harus tersedia:

- Matriks FR/NFR ke AC dan hasil eksekusi nyata.
- Versi dependency/environment serta migration dan rollback/restore yang direview.
- Bukti akses lintas scope, nominal, concurrency, dan recovery.
- Daftar parameter konfigurasi produksi yang telah ditetapkan.
- Runbook deployment, backup, pemulihan akun, gangguan DB/queue, retensi, dan pengarsipan.
- Catatan risiko tersisa dengan pemilik penyelesaian dan keputusan penerimaan yang eksplisit.

Persetujuan rilis diberikan terhadap implementasi dan bukti yang sudah dapat direview. Penyusunan paket ini tidak menjalankan deployment atau mengirim notifikasi.

## 10. Status awal paket

| Pekerjaan                                      | Status saat dokumen dibuat                        |
| ---------------------------------------------- | ------------------------------------------------- |
| Pembacaan ZIP dan ringkasan versi 7            | Selesai sebagai analisis source/dokumen           |
| Penggabungan keputusan sesi ini                | Selesai dalam baseline dokumen 01                 |
| ERD, kamus, matriks akses/transisi, rencana AC | Disusun sebagai rancangan v1                      |
| Parameter T dan penguncian schema implementasi | Belum selesai                                     |
| Aplikasi Laravel/PostgreSQL baru               | Belum dibangun                                    |
| Pengujian runtime AC-01 sampai AC-45           | Belum dijalankan                                  |
| Penyimpanan catatan baru pada Graphify         | Belum tersedia: koneksi tidak mempunyai workspace |

Pemeriksaan struktur dokumen, tautan internal, ID kebutuhan, referensi AC, dan kelengkapan paket dilakukan saat penyiapan berkas. Pemeriksaan tersebut terpisah dari pengujian runtime aplikasi.
