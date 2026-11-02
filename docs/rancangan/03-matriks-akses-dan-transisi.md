# SIP-TUNTAS: Matriks Akses dan Transisi Proses

> **Perubahan 2 November 2026:** Relasi berlaku adalah satu laporan banyak temuan dan setiap temuan tepat satu saran aktif. Lihat [flowchart v3](05-flowchart-temuan-apip.md) dan [catatan perubahan](08-single-recommendation.md). Bagian banyak saran per temuan di bawah merupakan rancangan lama.


> **Perubahan alur 1 November 2026:** Untuk peran Verifikator, persetujuan Admin, pengembalian, dan Pernyataan Tuntas, gunakan [flowchart v2](05-flowchart-temuan-apip.md) dan [rencana perubahan](06-rencana-perbaikan-alur-temuan.md). Bagian terkait dalam dokumen awal ini bersifat historis; kontrak baru dan hasil pemeriksaan tersedia pada [validasi implementasi](07-validasi-alur-temuan.md).

Versi 1.0 | 27 Oktober 2026 | Status: aturan K dan rancangan penegakan U.

Role penerima merupakan konfigurasi awal. Nama role tidak muncul sebagai kondisi pemberian izin dalam kode. Katalog permission di bawah adalah usulan kode stabil untuk implementasi; perubahan penerima dilakukan UI tanpa perubahan kode ketika tindakan bisnisnya tetap sama.

## 1. Rumus akses

Untuk tindakan bisnis, akses diberikan hanya jika semua syarat berikut benar:

1. Identitas/sesi valid dan akun aktif.
2. Tantangan TOTP serta aktivasi wajib untuk sesi tersebut sudah terpenuhi.
3. Penugasan cakupan tunggal masih berlaku dan role yang ditugaskan aktif.
4. Role mempunyai permission tindakan dan permission baca prasyarat yang relevan.
5. Objek berada dalam scope; seluruh objek turunan yang diproses memenuhi aturan kepemilikan.
6. Status, revisi, nominal, dan syarat proses memenuhi aturan tindakan.

Tindakan pengaturan global tetap memerlukan permission khusus. Scope global tanpa permission tidak memberi kemampuan. Hak mengelola role memungkinkan perubahan pemberian akses melalui konfigurasi; kewenangan ini diaudit sebagai perubahan kritis dan tidak disamakan dengan pemisahan tugas yang mustahil ditembus administrator.

Middleware menegakkan identitas/kebijakan sesi; policy menegakkan tindakan dan objek; query resolver membatasi data; service transaksi memeriksa ulang sebelum commit. Tombol tersembunyi tidak menjadi bukti otorisasi backend.

## 2. Katalog cakupan

| Scope                 | Nilai unit     | Resolver temuan                                           | Validasi assignment                                 |
| --------------------- | -------------- | --------------------------------------------------------- | --------------------------------------------------- |
| global                | Null           | Semua temuan, tetap tunduk permission                     | Scope global dipilih eksplisit                      |
| audited_eselon1       | ID Eselon I    | audited_unit = unit Eselon I atau anak Eselon II yang sah | Level Eselon I, unit aktif                          |
| audited_eselon2       | ID Eselon II   | audited_unit = unit Eselon II tersebut                    | Level Eselon II, hubungan induk valid               |
| handling_inspectorate | ID inspektorat | handling_unit = inspektorat tersebut                      | Level Eselon II, classification inspectorate, aktif |

Satu user hanya mempunyai satu assignment cakupan aktif. Pegawai yang bekerja di Inspektorat II tidak otomatis memperoleh scope Inspektorat II dari profilnya; assignment akses harus diberikan eksplisit. Nama role Inspektur II juga tidak otomatis menentukan scope.

### Contoh sumber daya

| Objek                                | Sifat cakupan U                                                                                                                         |
| ------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------- |
| Finding/saran/pengajuan/review/final | Mengikuti resolver finding                                                                                                              |
| File bukti                           | Mengikuti finding melalui pengajuan; akses file langsung tanpa relasi sah ditolak                                                       |
| Laporan dibaca                       | Terlihat bila ada finding yang diizinkan; isi ditapis, termasuk relasi/angka dalam respons                                              |
| Laporan dibuat tanpa finding         | Alur transaksi membuat laporan dan finding bersama; penyimpanan draf terpisah memerlukan policy creator pada T-11                       |
| Metadata bersama laporan dikoreksi   | Perlu cakupan seluruh laporan; perubahan dapat memengaruhi identitas seluruh finding                                                    |
| Laporan ditutup/dibuka kembali       | Perlu scope mencakup seluruh finding, bukan hanya bagian yang terlihat                                                                  |
| Pegawai/diklat                       | Global atau unit kerja yang diperbolehkan resolver People; scope handling tidak otomatis membolehkan profil pegawai unit yang diperiksa |
| Berita/dokumen publik                | Publik hanya untuk data terbit yang memang diklasifikasikan publik; endpoint admin tetap berizin                                        |
| Persuratan                           | Mengikuti unit pemilik/penerima sesuai katalog subfitur T-12                                                                            |
| Audit                                | Policy audit tersendiri berdasarkan permission dan konteks objek/unit tersimpan; tidak diwariskan otomatis dari findings.view           |
| Log operasional/settings             | Permission teknis tersendiri, global untuk pengelola yang diberi izin                                                                   |

Untuk modul di luar temuan, mapping scope detail ditetapkan pada T-10/T-12. Default deny berlaku pada pasangan scope/resource yang belum mempunyai resolver, sehingga tipe scope baru tidak diam-diam membuka seluruh modul.

## 3. Pemetaan awal role

| Role awal                  | Paket permission bisnis awal                             | Penugasan cakupan awal U                                                                                   | Batas                                                                                       |
| -------------------------- | -------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| Sysadmin                   | Akun, akses, policy keamanan, konfigurasi dan monitoring | Global untuk administrasi teknis                                                                           | Tidak otomatis mempunyai finalisasi, close, reopen, atau akses audit bisnis                 |
| Admin                      | Input/koreksi laporan-temuan-saran dan finalisasi        | Global atau cakupan yang diberikan saat penugasan                                                          | Tidak otomatis mendapat close/reopen                                                        |
| PIC                        | Baca data terkait, kirim/revisi bukti                    | Unit diperiksa Eselon II                                                                                   | Tidak otomatis review/final                                                                 |
| Auditor                    | Baca bukti dan submit review                             | Scope yang ditetapkan organisasi, misalnya unit diperiksa Eselon I atau inspektorat; T-10 mengunci default | Tidak otomatis input temuan/final                                                           |
| Sekretariat                | Baca pemantauan dan close laporan                        | Global atau scope yang mencakup seluruh laporan                                                            | Close tetap menunggu seluruh final SS                                                       |
| IRTAMA                     | Baca pemantauan dan reopen laporan                       | Global                                                                                                     | Hak baca global sendiri tidak mencakup semua aksi                                           |
| Inspektur                  | Pemantauan temuan                                        | Handling inspectorate sesuai assignment                                                                    | Inspektur I/II/III boleh berupa label role berbeda atau satu role dengan assignment berbeda |
| Unit Kerja/Pimpinan Auditi | Pemantauan sesuai mandat                                 | Audited eselon1/eselon2                                                                                    | Detail label dan paket awal T-10                                                            |

Pemetaan ini tidak memaksa semua role ada pada hari pertama. Role organisasi lain dapat dibuat UI dengan permission yang sudah disediakan modul. Penambahan tindakan/modul baru tetap membutuhkan pengembangan katalog dan backend-nya.

## 4. Matriks permission tindakan

`V` = permission baca prasyarat. Seluruh izin berlaku hanya di scope yang sesuai.

| Kode                                                                | Tindakan                                  | Penerima awal                                        | Syarat tambahan                                                                                             |
| ------------------------------------------------------------------- | ----------------------------------------- | ---------------------------------------------------- | ----------------------------------------------------------------------------------------------------------- |
| employees.view                                                      | Daftar/detail pegawai                     | Ditentukan T-10                                      | Resolver People                                                                                             |
| employees.create / employees.update / employees.archive             | Kelola profil                             | Pengelola pegawai, T-10                              | Unit valid; perubahan berizin/audit                                                                         |
| trainings.view / trainings.manage                                   | Baca/kelola diklat                        | Pengelola pegawai, T-10                              | Employee berada dalam scope                                                                                 |
| users.view / users.manage                                           | Baca/kelola akun                          | Sysadmin                                             | Akun ditautkan pegawai; perubahan kritis audit                                                              |
| users.reset_password                                                | Jalankan prosedur reset                   | Sysadmin berizin                                     | T-06, bukan melihat password                                                                                |
| users.reset_totp                                                    | Reset faktor setelah verifikasi identitas | Petugas berizin, T-06                                | Alasan wajib, audit, invalidasi sesi terkait                                                                |
| roles.view / roles.manage                                           | Lihat/kelola role dan permission          | Sysadmin                                             | Tidak menciptakan kemampuan backend hanya dengan kode permission baru                                       |
| access_assignments.manage                                           | Beri/ganti/cabut assignment               | Sysadmin                                             | Tepat satu assignment terbuka; unit/scope valid                                                             |
| organizational_units.view / organizational_units.manage             | Baca/kelola organisasi                    | Sysadmin/pengelola master                            | Pencegahan siklus dan penghapusan unit terpakai                                                             |
| reports.view                                                        | Daftar/detail laporan terfilter           | Admin, PIC, Auditor, pemantau                        | Bagian di luar scope tidak diserialisasi                                                                    |
| reports.create                                                      | Buat laporan                              | Admin                                                | Identitas unik; setidaknya satu finding saat commit U                                                       |
| reports.update                                                      | Ubah metadata bersama                     | Admin                                                | reports.view; open; scope seluruh laporan; token versi                                                      |
| reports.correct                                                     | Koreksi substantif laporan                | Admin                                                | Alasan, open, scope seluruh laporan; invalidasi finding terdampak                                           |
| reports.archive                                                     | Arsip laporan                             | Belum dipetakan, T-11                                | Aturan riwayat ditetapkan sebelum diaktifkan                                                                |
| findings.view                                                       | Baca finding/saran                        | Admin, PIC, Auditor, pemantau                        | Finding dalam scope                                                                                         |
| findings.create                                                     | Tambah finding dan saran                  | Admin                                                | reports.view, open; unit/handling valid; kebijakan penambahan T-11                                          |
| findings.update                                                     | Ubah metadata non-substantif              | Admin                                                | findings.view; open; klasifikasi field terkontrol                                                           |
| findings.correct                                                    | Koreksi substansi/acuan                   | Admin                                                | findings.view; open; alasan; versi baru; invalidasi terbatas finding                                        |
| findings.reassign                                                   | Alihkan inspektorat                       | Admin/pengelola penugasan                            | findings.view; open; target inspectorate sah; alasan/riwayat                                                |
| findings.archive                                                    | Arsip finding                             | Belum dipetakan, T-11                                | Tidak menghilangkan jejak untuk membuat laporan lolos close                                                 |
| evidence.view                                                       | Baca pengajuan/bukti                      | Admin, PIC, Auditor, pemantau yang diberi izin       | findings.view; download file menggunakan bukti.view yang sama atau permission terpisah sesuai katalog final |
| evidence.submit                                                     | Submit/revisi pengajuan                   | PIC                                                  | evidence.view; open; deskripsi dan rincian lengkap; token content/submission                                |
| evidence.download                                                   | Unduh lampiran privat                     | Perlu diberi eksplisit pada pembaca yang membutuhkan | evidence.view; scope diperiksa ulang, audit                                                                 |
| reviews.view                                                        | Baca hasil review                         | Pihak proses/pemantau berizin                        | findings.view; scope                                                                                        |
| evidence.review                                                     | Submit review/revisi review               | Auditor                                              | evidence.view, reviews.view; pengajuan terkini, semua saran lengkap                                         |
| finalizations.view                                                  | Baca hasil final                          | Pihak proses/pemantau berizin                        | findings.view; scope                                                                                        |
| findings.finalize                                                   | Finalisasi SS/BSS                         | Admin                                                | evidence.view, reviews.view, finalizations.view; review/content/submission terkini; nominal valid           |
| reports.close                                                       | Tutup laporan                             | Sekretariat                                          | reports.view; scope seluruh laporan; semua finding final SS; alasan                                         |
| reports.reopen                                                      | Buka kembali                              | IRTAMA                                               | reports.view; closed; scope seluruh laporan; alasan dan finding terdampak                                   |
| dashboards.view                                                     | Baca dashboard                            | Pihak proses/pemantau berizin                        | findings.view untuk data temuan; metrik hanya dari scope                                                    |
| reports.export                                                      | Ekspor data laporan/temuan                | Diberi sesuai mandat, T-10                           | reports.view, findings.view; audit dan revalidasi scope                                                     |
| news.view / news.manage / news.publish                              | Kelola konten berita                      | Pengelola konten, T-10                               | Publikasi terpisah bila dibutuhkan                                                                          |
| documents.view / documents.manage / documents.publish               | Kelola dokumen                            | Pengelola dokumen, T-10                              | Klasifikasi publik/privat eksplisit                                                                         |
| correspondence.view / correspondence.manage / correspondence.export | Persuratan                                | Pengelola surat, T-12                                | Resolver unit dan fitur yang benar-benar dibangun                                                           |
| settings.site.manage / settings.theme.manage / settings.smtp.manage | Konfigurasi situs/tema/SMTP               | Sysadmin                                             | Secret disamarkan; audit tidak merekam nilainya                                                             |
| settings.smtp.test                                                  | Uji SMTP                                  | Sysadmin berizin                                     | Penerima/saluran disetujui sebelum mengirim pesan nyata                                                     |
| security_policy.manage                                              | Ubah kewajiban TOTP                       | Sysadmin                                             | Policy berversi, perubahan diaudit                                                                          |
| audit_logs.view / audit_logs.export                                 | Baca/ekspor audit                         | Auditor log berizin, T-10                            | Policy audit tersendiri, pembacaan log diaudit                                                              |
| system_logs.view / system_logs.export / monitoring.view             | Operasional                               | Sysadmin                                             | Data teknis tersanitasi                                                                                     |
| log_retention.manage                                                | Atur retensi/arsip                        | Sysadmin berizin                                     | Batas kebijakan; tidak mengedit isi peristiwa                                                               |

Kode gabungan pada baris seperti `employees.create / employees.update` adalah beberapa permission terpisah. Mapping detail izin modul pendukung masih U sampai T-10/T-12 selesai. Tidak semua permission otomatis diberikan ke penerima contoh; seed awal harus dievaluasi dari matriks final.

Prasyarat baca didaftarkan dalam definisi permission modul. UI konfigurasi memperlihatkan dependency dan menolak kombinasi yang tidak dapat menjalankan fitur; tidak memberikan hak baca tambahan secara tersembunyi. Saat permission finalisasi dialihkan ke role baru, grant prasyarat dan scope harus sama-sama valid.

## 5. Definisi status

| Objek             | Status yang digunakan                                                                               | Sumber kebenaran                                |
| ----------------- | --------------------------------------------------------------------------------------------------- | ----------------------------------------------- |
| Saran bisnis      | BTL awal; BSS atau SS dari final berlaku                                                            | Versi pengajuan/review/final dan acuan          |
| Temuan bisnis     | BTL awal/penilaian perlu diulang; BSS bila final belum seluruh SS; SS bila seluruh saran SS berlaku | Agregasi saran dalam finalization batch berlaku |
| Tahap pekerjaan   | awaiting_evidence, awaiting_review, awaiting_finalization, assessed                                 | Ketersediaan pengajuan/review/final aktif       |
| Laporan lifecycle | open, closed                                                                                        | Status tersimpan dan event lifecycle            |
| Kelayakan close   | eligible / not_eligible                                                                             | Dihitung, bukan perintah close otomatis         |

U-WF-02: final lama yang kehilangan keberlakuan tidak ditampilkan sebagai final aktif. UI boleh menampilkan hasil sebelumnya sebagai riwayat berlabel sudah tidak berlaku. Nilai belum final tidak ditampilkan sebagai sisa final nol.

## 6. Matriks transisi bisnis

| ID    | Aksi                     | Prasyarat                                                                             | Hasil aktif                                                           | Riwayat / dampak                                              |
| ----- | ------------------------ | ------------------------------------------------------------------------------------- | --------------------------------------------------------------------- | ------------------------------------------------------------- |
| TR-01 | Buat laporan dan temuan  | reports.create, findings.create; scope; unit dan identitas valid                      | Report open; finding BTL; pengakuan awal 0                            | Audit create; snapshot acuan awal                             |
| TR-02 | Submit pengajuan pertama | evidence.submit; report open; saran dan bukti valid                                   | current_submission baru; tahap awaiting_review                        | Nilai klaim dan deskripsi tersimpan per saran                 |
| TR-03 | Revisi pengajuan         | Sama, token versi cocok                                                               | Pengajuan baru; current_review/current_final kosong                   | Invalidasi pada finding itu saja; histori versi lama tetap    |
| TR-04 | Submit review            | evidence.review; current_submission dan content cocok; semua saran direview           | current_review baru; awaiting_finalization                            | Nominal review terpisah dari klaim; audit                     |
| TR-05 | Revisi review            | Sama; report open                                                                     | Review baru; current_final kosong                                     | Final yang merujuk review lama dibatalkan; finding lain tetap |
| TR-06 | Finalisasi SS keuangan   | findings.finalize; rantai revisi berlaku; review nominal memenuhi acuan dan substansi | Nilai diakui dari review, amount_source review                        | Konfirmasi pengguna; nominal dihitung backend                 |
| TR-07 | Finalisasi BSS keuangan  | findings.finalize; rantai berlaku; nominal manual terisi dan 0..acuan; alasan         | Nilai diakui manual, sisa dihitung                                    | Nilai klaim/review tidak ditimpa                              |
| TR-08 | Finalisasi nonkeuangan   | findings.finalize; substansi dan bukti direview                                       | SS/BSS dengan nominal null                                            | Tetap dihitung dalam syarat seluruh saran SS                  |
| TR-09 | Koreksi substansi/acuan  | findings.correct atau reports.correct; open; alasan; scope                            | Versi substansi/acuan baru; penilaian finding terdampak perlu diulang | Nilai asli dan final lama dipertahankan                       |
| TR-10 | Pengalihan inspektorat   | findings.reassign; open; target valid; alasan                                         | Handling unit baru; scope mengikuti assignment baru                   | Review/final tetap berlaku; catatan unit lama/baru            |
| TR-11 | Hitung eligible          | Report open dan memiliki finding                                                      | Eligible hanya jika semua finding SS berlaku                          | Perhitungan tidak menulis close otomatis                      |
| TR-12 | Close laporan            | reports.close; seluruh scope; eligible setelah lock; alasan                           | Report closed, semua perubahan bisnis terkunci                        | Snapshot seluruh finding dan final; audit satu transaksi      |
| TR-13 | Reopen laporan           | reports.reopen; seluruh scope; closed; alasan; daftar terdampak                       | Report open; penilaian aktif finding terdampak dibatalkan             | Hasil finding tidak terdampak tetap; snapshot dan audit       |
| TR-14 | Close ulang              | Semua prasyarat TR-12 kembali terpenuhi                                               | Closed                                                                | Event penutupan baru; event lama dipertahankan                |

Finalisasi pada U-WF-01 disubmit sebagai satu batch lengkap seluruh saran temuan. TR-06/07/08 menjelaskan aturan tiap item di batch, bukan tiga endpoint yang boleh menyimpan keputusan sebagian tanpa aturan.

```mermaid
stateDiagram-v2
    [*] --> BTL
    BTL --> MenungguReview: Pengajuan disubmit
    MenungguReview --> MenungguFinal: Review lengkap
    MenungguFinal --> BSS: Final belum seluruh SS
    MenungguFinal --> SS: Seluruh saran final SS
    BSS --> MenungguReview: Revisi pengajuan
    SS --> MenungguReview: Revisi pengajuan saat laporan terbuka
    SS --> MenungguFinal: Revisi review
    BSS --> MenungguFinal: Revisi review
```

Diagram memperlihatkan tahap pekerjaan dan hasil secara ringkas; kolom bisnis dan tahap pekerjaan tetap terpisah. Koreksi/pembukaan kembali menambahkan transisi invalidasi yang dirinci TR-09/TR-13, bukan menghapus histori.

## 7. Aturan penutupan dan cakupan parsial

Laporan lintas inspektorat dapat dibaca sebagian. Pengguna Inspektorat I yang hanya melihat 2 dari 3 finding tidak boleh menyimpulkan laporan eligible berdasarkan dua finding itu. Backend memeriksa ketiganya untuk validasi internal, tanpa mengirim rincian finding di luar scope.

Close/reopen membutuhkan scope yang mencakup seluruh laporan. Untuk scope handling_inspectorate, laporan yang semua finding-nya ditangani inspektorat sama bisa memenuhi syarat cakupan. Jika ada satu finding inspektorat lain, tindakan ditolak. Scope audited_eselon1 mengikuti aturan subtree yang sama. Kebijakan ini tidak memaksa semua penutupan global, tetapi menolak penutupan berdasarkan bagian data saja.

Laporan tertutup menolak create/update/correct/archive/reassign finding, pengajuan, review, dan finalisasi melalui semua endpoint, job, import, serta perintah administratif yang menyentuh bisnis. Reading/ekspor berizin tetap dapat dilakukan. Maintenance teknis tidak dipakai untuk melewati lifecycle bisnis.

## 8. TOTP dan sesi

| Keadaan                                           | Perilaku                                                                                    |
| ------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| Policy awal opsional, TOTP akun belum aktif       | Login password dapat mengakses aplikasi sesuai permission/scope                             |
| Policy opsional, akun memilih aktivasi            | Scan QR, konfirmasi kode, simpan recovery codes; status aktif setelah konfirmasi            |
| Akun sudah aktif TOTP                             | Login meminta faktor kedua atau recovery code yang sah                                      |
| Policy menjadi wajib, login baru belum aktif TOTP | Setelah password benar, sesi terbatas ke aktivasi, konfirmasi, recovery setup, dan logout   |
| Policy wajib, akun sudah aktif TOTP               | Tantangan TOTP normal; tidak diminta memasang ulang                                         |
| Pengguna mencoba nonaktifkan TOTP saat wajib      | Ditolak backend dan diaudit                                                                 |
| Policy kembali opsional                           | Faktor yang sudah aktif tetap aktif; pengguna boleh menonaktifkan lewat prosedur verifikasi |
| Faktor direset secara berwenang                   | Audit/alasan, sesi terkait dicabut; policy wajib tetap memerlukan pendaftaran ulang         |

U-AUTH-01: policy baru berlaku paling lambat saat login berikutnya sesuai keputusan pengguna. Perlakuan terhadap sesi yang sudah aktif, masa sesi, dan kebutuhan pemaksaan segera ditetapkan T-06; tidak diasumsikan langsung memutus semua sesi. Untuk sesi login baru yang wajib enroll, setiap endpoint aplikasi diblok server sampai konfirmasi selesai.

TOTP activation status dan policy required adalah dua data terpisah. Sysadmin dapat mengubah kewajiban, tetapi pengguna tetap harus membuktikan kepemilikan authenticator melalui kode valid. Secret, OTP, dan recovery codes tidak dicatat dalam audit atau log error.

## 9. Koreksi dan invalidasi

| Perubahan                                     | Alasan wajib     | Invalidasi                    | Cakupan                                    |
| --------------------------------------------- | ---------------- | ----------------------------- | ------------------------------------------ |
| Nilai awal/acuan atau jenis saran             | Ya               | Review/final aktif            | Finding terkait                            |
| Isi substantif, tambah/hapus saran            | Ya               | Review/final aktif            | Finding terkait                            |
| Unit yang diperiksa                           | Ya               | Review/final aktif            | Finding terkait; akses dihitung ulang      |
| Nilai/deskripsi substantif/lampiran pengajuan | Deskripsi revisi | Review/final aktif            | Finding terkait                            |
| Nilai/deskripsi/hasil review                  | Deskripsi revisi | Final aktif                   | Finding terkait                            |
| Inspektorat penanggung jawab                  | Ya               | Tidak otomatis                | Akses finding berubah, hasil dipertahankan |
| Metadata murni kosmetik                       | Audit perubahan  | Tidak otomatis                | Daftar field whitelist T-11                |
| Reopen laporan                                | Ya               | Penilaian temuan yang dipilih | Report open, finding lain tetap            |

Perubahan judul/tanggal laporan yang mengubah substansi referensi diproses sebagai koreksi. Perbaikan salah ketik yang benar-benar non-substantif memakai whitelist T-11. Petugas tidak boleh bebas menandai perubahan nominal sebagai kosmetik.

## 10. Penegakan pada query dan proses latar belakang

- Query scope diterapkan sebelum agregasi dan serialisasi. Eager-loaded relasi, pencarian global, autocomplete, dan metadata berkas juga disaring.
- Filter frontend hanya mempersempit scope server. Parameter unit_id bebas tidak boleh menggantikan assignment.
- Cache mencakup identitas scope/filter; perubahan assignment/grant menginvalidasi hasil terkait.
- Job menyimpan identitas pemicu dan konteks, lalu memeriksa kewenangan terkini. Job tidak melanjutkan hak yang sudah dicabut.
- Unduhan hasil ekspor memeriksa akses terkini dan masa berlaku. URL publik permanen untuk bukti privat tidak digunakan.
- Rekap parsial diberi label sesuai scope. Total seluruh laporan tidak disertakan dalam payload jika tidak diizinkan.
- Respons penolakan tidak membocorkan apakah ID di luar scope benar-benar ada. Kebijakan status 403/404 dibuat konsisten.

## 11. Audit keputusan dan perubahan akses

Setiap keputusan menyimpan actor, assignment ID, permission yang dipakai, scope saat aksi, versi objek, waktu, alasan, dan request_id dalam bentuk tersanitasi. Perubahan penerima permission tidak menulis ulang konteks keputusan lama.

Pencabutan grant harus berlaku pada request berikutnya dan job berikutnya. Perubahan akses bersamaan dengan finalisasi membutuhkan pemeriksaan ulang di transaksi; strategi lock/versi akses ditetapkan P-2 dan diuji AC-06. Perlindungan akun pengelola akses terakhir dinilai dari kapabilitas efektif, bukan nama role Sysadmin. Aturan pemulihan terakhir ini termasuk T-06/T-10.

Untuk operasi kritis, audit sukses dan perubahan bisnis berada pada transaksi sama. Percobaan gagal/ditolak dicatat setelah rollback atau melalui kanal independen. Pembacaan audit sendiri menghasilkan event tanpa menyalin seluruh hasil log yang dibaca.

## 12. Skenario akses minimum

| Skenario                                                       | Hasil yang diharapkan                                                                          |
| -------------------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| Admin diganti nama menjadi Verifikator, permission tetap       | Finalisasi tetap bisa dilakukan pada scope yang sah                                            |
| Sysadmin tanpa findings.finalize                               | Finalisasi ditolak                                                                             |
| PIC punya permission submit, ID finding unit lain              | Ditolak melalui URL/form maupun job                                                            |
| Inspektur II membaca finding unit A ditangani Inspektorat II   | Diizinkan bila findings.view tersedia                                                          |
| Inspektur II membaca finding unit A ditangani Inspektorat I    | Ditolak                                                                                        |
| Auditor punya review tetapi pengajuan stale                    | Ditolak meskipun permission benar                                                              |
| Sekretariat hanya mencakup sebagian laporan                    | Close ditolak walaupun bagian terlihat semuanya SS                                             |
| Permission finalisasi dialihkan dari Admin ke role baru        | Role baru dapat bertindak dengan scope/prasyarat; Admin kehilangan hak pada request berikutnya |
| User diberi assignment kedua sebelum assignment lama dicabut   | Transaksi ditolak constraint                                                                   |
| Akun wajib TOTP melewati halaman aktivasi dengan URL dashboard | Endpoint ditolak/diarahkan sampai aktivasi terkonfirmasi                                       |
