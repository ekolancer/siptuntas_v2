# SIP-TUNTAS: Spesifikasi Kebutuhan

> **Perubahan 2 November 2026:** Relasi berlaku adalah satu laporan banyak temuan dan setiap temuan tepat satu saran aktif. Lihat [flowchart v3](05-flowchart-temuan-apip.md) dan [catatan perubahan](08-single-recommendation.md). Bagian banyak saran per temuan di bawah merupakan rancangan lama.


> **Perubahan alur 1 November 2026:** Untuk peran Verifikator, persetujuan Admin, pengembalian, dan Pernyataan Tuntas, gunakan [flowchart v2](05-flowchart-temuan-apip.md) dan [rencana perubahan](06-rencana-perbaikan-alur-temuan.md). Bagian terkait dalam dokumen awal ini bersifat historis; kontrak baru dan hasil pemeriksaan tersedia pada [validasi implementasi](07-validasi-alur-temuan.md).

Versi 1.0 | 27 Oktober 2026 | Zona waktu pengguna: Asia/Jakarta

Status: baseline keputusan bisnis untuk perancangan. Detail teknis berlabel U merupakan usulan, bukan keputusan tambahan pengguna. Dokumen ini tidak menyatakan aplikasi baru sudah dibangun atau diuji.

## 1. Sumber dan urutan acuan

1. Keputusan eksplisit pengguna pada sesi penyusunan ini, termasuk persetujuan atas RBAC modular dan cakupan data.
2. `discussion_build.md`, versi 7, 27 Oktober 2026.
3. [Percakapan Re-Create SIP-TUNTAS](https://chatgpt.com/share/6ae0896d-17c8-83ec-bd08-8276cc129892), untuk konteks arah pembangunan.
4. `SIP-TUNTAS-app.zip`, sebagai bukti kondisi aplikasi lama dan bahan pemetaan kesenjangan.

Ketika kode lama berbeda dengan kebutuhan yang disepakati, kebutuhan baru menjadi acuan. Dokumen lama dalam ZIP tidak menjadi otoritas aturan baru. Nama SIP-TUNTAS dipakai sebagai nama kerja paket ini; identitas merek final termasuk parameter terbuka T-09.

Label yang digunakan:

| Label | Arti                                                                             |
| ----- | -------------------------------------------------------------------------------- |
| K     | Keputusan yang sudah disepakati pengguna atau dinyatakan dalam ringkasan versi 7 |
| U     | Usulan teknis penyusun untuk mewujudkan K; dapat disesuaikan saat implementasi   |
| T     | Rincian yang masih perlu ditetapkan sebelum tahap terkait dinyatakan selesai     |

## 2. Tujuan dan batas pekerjaan

Membangun ulang aplikasi sebagai Laravel 13 dengan Vue Starter Kit resmi, TypeScript, Inertia, PostgreSQL, dan arsitektur modular monolith. Tabel baru menggunakan nama tanpa prefix. Versi runtime, paket, dan PostgreSQL dipilih serta dikunci setelah pemeriksaan kompatibilitas; penggunaan versi prerelease tidak diasumsikan.

Data riil akan diinput ulang. Migrasi transaksi lama bukan prasyarat. Arsip sistem lama dipertahankan sebagai referensi terpisah tanpa mengonversi status atau nominal yang ambigu secara otomatis.

Modul dalam cakupan: organisasi, pegawai, diklat, akun dan keamanan, pengelolaan akses, laporan dan temuan APIP/BPK/BPKP, bukti, review, finalisasi, dashboard dan ekspor, berita, dokumen, persuratan, pengaturan, audit, serta monitoring.

Paket ini berisi spesifikasi dan rancangan. Pembangunan aplikasi, deployment, pengiriman email/notifikasi, dan perubahan data produksi belum dilakukan.

## 3. Register keputusan

| ID   | Keputusan K                                                                                                                                   |
| ---- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| K-01 | Laravel 13, Vue Starter Kit resmi, TypeScript, Inertia, PostgreSQL, modular monolith, nama tabel tanpa prefix.                                |
| K-02 | Satu laporan mempunyai satu atau beberapa temuan; satu temuan mempunyai satu atau beberapa saran untuk dapat diselesaikan.                    |
| K-03 | Bukti, review, dan finalisasi setiap temuan independen. Perubahan satu temuan tidak membatalkan penilaian temuan lain.                        |
| K-04 | Temuan baru berstatus bisnis BTL. Nilai BTL awal temuan keuangan sama dengan nilai awal yang dicatat.                                         |
| K-05 | Nilai dan penilaian dirinci per saran. Saran keuangan dan nonkeuangan dibedakan; nonkeuangan tanpa kewajiban nominal.                         |
| K-06 | Nilai awal, pengajuan, review, dan final disimpan terpisah dengan deskripsi dan hubungan revisi.                                              |
| K-07 | SS keuangan memakai nilai review berlaku secara otomatis setelah validasi dan konfirmasi. BSS keuangan memerlukan input nilai diakui.         |
| K-08 | Sisa = nilai acuan awal saran dikurangi nilai diakui final yang masih berlaku. Revisi menggantikan nilai aktif, bukan menambahkannya.         |
| K-09 | Bukti mendukung beberapa unggahan dan tautan, deskripsi, revisi, serta hubungan ke saran yang didukung.                                       |
| K-10 | Temuan selesai hanya jika semua saran mempunyai final SS yang berlaku atas bukti dan review terkini.                                          |
| K-11 | Penutupan berada pada laporan, merupakan aksi tersendiri, dan membutuhkan semua temuan final SS. Laporan tanpa temuan tidak dapat ditutup.    |
| K-12 | Laporan tertutup mengunci perubahan bisnis turunannya. Pembukaan kembali berizin, beralasan, dan membatalkan penilaian temuan terdampak saja. |
| K-13 | Setiap temuan mempunyai satu inspektorat penanggung jawab aktif dari master organisasi Eselon II berklasifikasi inspektorat.                  |
| K-14 | Unit yang diperiksa berbeda dengan inspektorat penanggung jawab. Pengalihan inspektorat dicatat dan sendiri tidak membatalkan review.         |
| K-15 | Otorisasi memakai permission, satu penugasan cakupan aktif per pengguna, dan syarat proses. Nama role tidak menentukan akses.                 |
| K-16 | Scope membedakan global, unit yang diperiksa Eselon I, unit yang diperiksa Eselon II, dan inspektorat penanggung jawab.                       |
| K-17 | Seluruh kewenangan, termasuk finalisasi, penutupan, dan pembukaan kembali, dapat dialihkan antarrole melalui UI.                              |
| K-18 | Penerima awal: PIC mengirim bukti; Auditor mereview; Admin memfinalisasi; Sekretariat menutup; IRTAMA membuka kembali.                        |
| K-19 | Sysadmin dan Admin merupakan dua role awal berbeda. Sysadmin mengelola teknis dan akses, tanpa bypass atau hak keputusan bisnis otomatis.     |
| K-20 | Akun dibuat dari pegawai. Profil pegawai, autentikasi, serta kewenangan mempunyai tanggung jawab terpisah.                                    |
| K-21 | Akun baru belum aktif TOTP; kebijakan awal tidak mewajibkan TOTP. Sysadmin dapat mengubah kebijakan menjadi wajib.                            |
| K-22 | Pada login setelah kebijakan wajib berlaku, pengguna yang belum aktif TOTP harus menyelesaikan aktivasi sebelum memakai aplikasi.             |
| K-23 | Koreksi data acuan memerlukan izin, alasan, dan riwayat; koreksi substantif membatalkan penilaian temuan terdampak.                           |
| K-24 | Pemeriksaan identitas laporan menggunakan sumber + tanggal laporan + judul laporan; ID internal tetap permanen.                               |
| K-25 | Semua aktivitas aplikasi dalam katalog aksi diaudit, termasuk baca, pencarian, ekspor, gagal, dan ditolak.                                    |
| K-26 | Log operasional dan monitoring terpisah dari audit bisnis, dihubungkan dengan request_id dan mempunyai permission tersendiri.                 |
| K-27 | SMTP, tema, identitas situs, retensi, dan parameter monitoring dapat dikelola melalui UI sesuai izin.                                         |
| K-28 | Data riil diinput ulang; master organisasi, pegawai, akun, dan nominal diverifikasi sebelum produksi.                                         |

K-15 membatasi jumlah penugasan cakupan aktif. Jumlah role dalam satu cakupan belum diputuskan secara eksplisit; U-RBAC-01 di dokumen 02 memakai satu role per penugasan sebagai rancangan awal dan menandai kardinalitas role untuk penetapan T-10. Pembatasan satu scope tidak boleh diam-diam diartikan sebagai dukungan banyak unit.

## 4. Istilah domain

| Istilah    | Definisi operasional                                                                                                     |
| ---------- | ------------------------------------------------------------------------------------------------------------------------ |
| Laporan    | Identitas hasil pemeriksaan APIP/BPK/BPKP yang menaungi sejumlah temuan.                                                 |
| Temuan     | Masalah audit dengan unit diperiksa, inspektorat penanggung jawab, saran, dan proses penyelesaian sendiri.               |
| Saran      | Butir kewajiban tindak lanjut. Nilai keuangan dialokasikan di tingkat ini.                                               |
| BTL        | Status awal belum ditindaklanjuti pada rancangan baru. Nilai BTL awal adalah acuan historis, terpisah dari sisa terkini. |
| BSS        | Hasil final belum sesuai. Nilai diakui keuangan diinput pada verifikasi.                                                 |
| SS         | Hasil final sesuai secara substansi; untuk keuangan, nominal juga harus memenuhi acuan.                                  |
| Pengajuan  | Satu revisi kiriman bukti pada satu temuan, dengan rincian per saran.                                                    |
| Review     | Pemeriksaan Auditor yang merujuk revisi pengajuan dan versi substansi temuan tertentu.                                   |
| Finalisasi | Keputusan verifikator yang merujuk review berlaku per saran.                                                             |
| Scope      | Cakupan sumber daya yang diperbolehkan untuk suatu permission.                                                           |

Label BTL lama tidak digunakan untuk menyimpulkan status final rancangan baru. Rancangan baru menetapkan BTL sebagai status awal, dengan finalisasi SS/BSS. Kebutuhan final BTL sebagai keputusan terminal tersendiri tidak dinyatakan dan tidak ditambahkan dari perilaku lama.

## 5. Kebutuhan fungsional

### 5.1 Organisasi, pegawai, dan akun

| ID    | Kebutuhan                                                                                                                                             | Bukti penerimaan |
| ----- | ----------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------- |
| FR-01 | Master organisasi menyimpan identitas, induk, tingkat, klasifikasi, serta status aktif; hubungan Eselon I/II divalidasi backend.                      | AC-01, AC-02     |
| FR-02 | Pegawai mempunyai profil dan riwayat diklat; akun ditautkan ke pegawai. Detail field lama yang dipertahankan dipetakan sebelum implementasi.          | AC-03            |
| FR-03 | Aktivasi/nonaktivasi akun, pergantian akses, dan pengelolaan kredensial diaudit. Akun nonaktif ditolak meskipun memiliki sesi lama.                   | AC-04            |
| FR-04 | Role dan permission dikelola UI. Permission tindakan merupakan katalog kode stabil milik modul; role dapat dibuat, diganti nama, dan dipetakan ulang. | AC-05, AC-06     |
| FR-05 | Satu pengguna mempunyai paling banyak satu penugasan cakupan aktif; pengguna tanpa penugasan valid tidak dapat mengakses area bisnis.                 | AC-07            |

### 5.2 Laporan, temuan, dan saran

| ID    | Kebutuhan                                                                                                                                               | Bukti penerimaan |
| ----- | ------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------- |
| FR-06 | Laporan menyimpan sumber, tanggal, judul, nomor jika tersedia, metadata, serta identitas internal tetap. Kombinasi identitas bisnis mencegah duplikasi. | AC-08            |
| FR-07 | APIP, BPK, dan BPKP mendukung banyak temuan dalam satu laporan. Perbedaan tampilan tidak menghasilkan aturan penyelesaian berbeda.                      | AC-09            |
| FR-08 | Setiap temuan menyimpan unit diperiksa, satu inspektorat penanggung jawab, judul, jenis/nilai awal jika keuangan, dan saran.                            | AC-02, AC-10     |
| FR-09 | Temuan baru otomatis BTL. Nilai awal dan BTL awal keuangan tidak ditimpa oleh pengajuan atau sisa terkini.                                              | AC-10            |
| FR-10 | Saran keuangan mempunyai alokasi nilai acuan; saran nonkeuangan memakai nominal null. Alokasi tidak boleh tumpang tindih atau dihitung ganda.           | AC-11, AC-12     |
| FR-11 | Koreksi nilai awal, saran, dan unit diperiksa harus berizin dan beralasan. Penilaian terkait kehilangan keberlakuan tanpa menghapus riwayat.            | AC-13            |
| FR-12 | Pengalihan inspektorat menyimpan unit lama/baru, pelaksana, waktu, dan alasan. Pengalihan sendiri mempertahankan hasil review.                          | AC-14            |

### 5.3 Bukti, review, dan finalisasi

| ID    | Kebutuhan                                                                                                                                                             | Bukti penerimaan |
| ----- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------- |
| FR-13 | PIC mengirim pengajuan bernominal bila keuangan, deskripsi tindak lanjut, serta beberapa berkas/tautan dan hubungan dukungan ke saran.                                | AC-15            |
| FR-14 | Perubahan nominal, deskripsi substantif, atau lampiran menghasilkan revisi baru pengajuan. Penilaian aktif temuan tersebut dibatalkan.                                | AC-16            |
| FR-15 | Auditor mereview semua saran pada temuan atas pengajuan terbaru, mencatat hasil, nominal keuangan, dan deskripsi.                                                     | AC-17            |
| FR-16 | Revisi review membatalkan hasil final yang merujuk review lama; finalisasi harus diulang.                                                                             | AC-18            |
| FR-17 | Finalisasi SS keuangan mengambil nominal dari review berlaku di backend. UI menampilkan nominal untuk konfirmasi. Backend mengabaikan upaya mengirim nominal SS lain. | AC-19            |
| FR-18 | Finalisasi BSS keuangan mewajibkan input manual nilai diakui pada rentang nol sampai nilai acuan serta alasan keputusan/perbedaan.                                    | AC-20            |
| FR-19 | Finalisasi nonkeuangan menilai substansi SS/BSS tanpa nominal; sisa nol keuangan sendiri tidak membuktikan SS.                                                        | AC-12, AC-21     |
| FR-20 | Rekap nominal memakai keputusan final aktif, terikat revisi, dan tidak menjumlah ulang nilai lintas versi atau nilai induk-anak.                                      | AC-22            |
| FR-21 | Temuan selesai hanya ketika seluruh sarannya mempunyai final SS berlaku. Tahap pengerjaan ditampilkan terpisah dari status bisnis.                                    | AC-23            |

Kebutuhan pengajuan dan review lengkap per saran berasal dari versi 7. Untuk rancangan awal U-WF-01, penyimpanan draf diperbolehkan, tetapi submit review dan finalisasi dilakukan sebagai satu kumpulan lengkap seluruh saran dalam temuan. Detail draf serta UI ditetapkan saat T-11. Final BSS keuangan bernilai nol dibolehkan oleh rentang K-08; pembatasan kode lama yang mensyaratkan nilai positif tidak diwariskan.

### 5.4 Penutupan dan pembukaan kembali

| ID    | Kebutuhan                                                                                                                                               | Bukti penerimaan |
| ----- | ------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------- |
| FR-22 | Kelayakan penutupan dihitung: laporan memiliki temuan, dan semuanya final SS yang berlaku. Kelayakan tidak menutup laporan otomatis.                    | AC-24            |
| FR-23 | Penutupan memerlukan permission, cakupan seluruh laporan, alasan, dan pemeriksaan ulang atomik saat penyimpanan.                                        | AC-25, AC-26     |
| FR-24 | Laporan tertutup menolak perubahan bisnis laporan, temuan, saran, penugasan penanggung jawab, pengajuan, review, dan finalisasi.                        | AC-27            |
| FR-25 | Pembukaan kembali memerlukan permission, cakupan seluruh laporan, alasan, dan daftar temuan terdampak. Hasil temuan lain tetap berlaku.                 | AC-28            |
| FR-26 | Riwayat penutupan/pembukaan kembali menyimpan keadaan sebelum aksi, pelaksana, alasan, dan versi; penutupan ulang wajib memenuhi pemeriksaan yang sama. | AC-28, AC-29     |

### 5.5 Akses, dashboard, dan ekspor

| ID    | Kebutuhan                                                                                                                                                               | Bukti penerimaan |
| ----- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------- |
| FR-27 | Semua operasi memeriksa akun/sesi, kewajiban TOTP, permission, scope objek, dan syarat proses yang relevan.                                                             | AC-04, AC-30     |
| FR-28 | Daftar, detail, pencarian, grafik, jumlah, nominal, ekspor, berkas, dan job menggunakan pembatasan backend yang konsisten.                                              | AC-31, AC-32     |
| FR-29 | Scope Eselon I mencakup unit tersebut beserta Eselon II di bawahnya. Scope Eselon II mencakup unit itu saja. Scope inspektorat mengikuti penanggung jawab temuan.       | AC-30, AC-31     |
| FR-30 | Pengguna bercakupan parsial pada laporan lintas inspektorat hanya menerima rincian dan agregat yang diizinkan. Hak baca global tidak memberi hak menutup atau mengubah. | AC-32, AC-33     |
| FR-31 | Ekspor merupakan permission tersendiri, mempunyai audit, memakai definisi metrik yang sama, dan memeriksa ulang akses saat job dijalankan dan hasil diunduh.            | AC-34            |

### 5.6 TOTP, pengaturan, konten, audit, dan monitoring

| ID    | Kebutuhan                                                                                                                                                                                                                | Bukti penerimaan |
| ----- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------- |
| FR-32 | Default kewajiban TOTP nonaktif; akun baru belum mempunyai TOTP terkonfirmasi. Mode opsional memungkinkan aktivasi mandiri sebagaimana dibahas.                                                                          | AC-35            |
| FR-33 | Sysadmin berpermission dapat mewajibkan TOTP. Setelah login berikutnya, akun belum aktif masuk halaman aktivasi dengan akses terbatas sampai kode terkonfirmasi.                                                         | AC-36            |
| FR-34 | Akun dengan TOTP aktif melewati tantangan TOTP saat login. Mode wajib menolak penonaktifan mandiri; perubahan kebijakan tidak menghapus TOTP yang sudah aktif.                                                           | AC-37            |
| FR-35 | Recovery codes dan reset faktor yang terverifikasi mempunyai jalur audit tanpa merekam rahasia. Prosedur pemulihan rinci ditetapkan T-06.                                                                                | AC-38            |
| FR-36 | UI mengelola SMTP, pengujian email, tema, identitas situs, retensi, dan parameter monitoring dengan permission terpisah serta audit.                                                                                     | AC-39            |
| FR-37 | Berita, dokumen, pegawai/diklat, dan persuratan dipertahankan sebagai modul. Detail subfitur persuratan yang sebelumnya berupa halaman statis diinventarisasi, bukan dianggap otomatis sudah mempunyai workflow lengkap. | AC-40            |
| FR-38 | Katalog audit meliputi seluruh aksi tersedia termasuk baca/ekspor/ditolak/gagal. Perubahan kritis dan audit sukses tersimpan dalam satu transaksi.                                                                       | AC-41, AC-42     |
| FR-39 | Audit menyimpan konteks tersanitasi dan tidak hilang melalui cascade akun/objek. Akses serta ekspor audit memakai permission tersendiri.                                                                                 | AC-43            |
| FR-40 | Monitoring mencakup error, worker, scheduler, dependensi, penyimpanan, dan integrasi dengan waktu pemeriksaan terakhir. Log operasional tetap memiliki kanal saat DB gagal.                                              | AC-44, AC-45     |

## 6. Aturan nilai dan keberlakuan

Untuk setiap saran keuangan, acuan awal = alokasi awal yang telah direkonsiliasi. Nilai diakui aktif berada pada rentang 0 sampai acuan. Sisa hanya dinyatakan final bila keputusan final masih berlaku.

| Keadaan                      | Nilai diakui aktif                             | Penampilan sisa                                          |
| ---------------------------- | ---------------------------------------------- | -------------------------------------------------------- |
| Baru dicatat                 | 0                                              | Acuan awal, belum ada keputusan                          |
| Pengajuan/review tanpa final | Belum tersedia                                 | Belum final; pengajuan/review bukan pengurang otomatis   |
| Final BSS berlaku            | Input verifikator                              | Acuan dikurangi nilai diakui                             |
| Final SS berlaku             | Nilai review yang memenuhi acuan dan substansi | Nol untuk keuangan yang telah teralokasi penuh           |
| Final dibatalkan oleh revisi | Tidak mempunyai final aktif                    | Belum final; keputusan dan sisa sebelumnya hanya riwayat |
| Nonkeuangan                  | Null                                           | Tidak berlaku                                            |

Contoh acuan Rp100 juta, pengajuan Rp90 juta, review Rp80 juta, final BSS Rp75 juta: sisa final Rp25 juta. Jika final berikutnya Rp90 juta, pengakuan aktif Rp90 juta dan sisa Rp10 juta. Rp75 juta tidak ditambahkan lagi.

Nilai awal asli tetap disimpan. Koreksi acuan menyimpan versi koreksi beralasan; perhitungan berikutnya memakai acuan yang berlaku dan mempertahankan nilai asli sebagai riwayat. Mekanisme versi merupakan U-DATA-01 di dokumen 02.

## 7. Kebutuhan nonfungsional

| ID     | Kebutuhan                                                                                                                                                                 |
| ------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| NFR-01 | Pemeriksaan akses di server berlaku pada semua jalur data; akses ditolak secara default.                                                                                  |
| NFR-02 | Perubahan bisnis kritis atomik; konflik versi atau proses bersamaan tidak boleh menghasilkan final/penutupan yang tidak sah.                                              |
| NFR-03 | Nominal menggunakan representasi desimal eksak, tanpa float pada backend maupun transport yang kehilangan presisi.                                                        |
| NFR-04 | Riwayat pengajuan, penilaian, koreksi, dan penutupan dapat ditelusuri; audit memakai daftar field yang boleh direkam.                                                     |
| NFR-05 | UI responsif, mendukung keyboard dan fokus yang jelas, serta mempunyai keadaan loading, kosong, gagal, dan konflik versi. Target pengujian aksesibilitas ditetapkan T-09. |
| NFR-06 | Daftar dan log memakai pagination server; target volume dan latensi ditetapkan T-08 berdasarkan beban penggunaan nyata.                                                   |
| NFR-07 | Backup dan restore DB, berkas, serta kunci enkripsi diuji. RPO/RTO ditetapkan T-07.                                                                                       |
| NFR-08 | Konfigurasi produksi tidak mengekspos rahasia; akses log tidak membocorkan password, token, secret TOTP, recovery codes, sesi, atau password SMTP.                        |

## 8. Batas modul dan arsitektur U

| Modul                    | Tanggung jawab utama                          | Batas                                           |
| ------------------------ | --------------------------------------------- | ----------------------------------------------- |
| Organization & People    | Organisasi, pegawai, diklat                   | Tidak memutuskan hak akses dari jabatan pegawai |
| Identity & Access        | Akun, role, permission, assignment, TOTP      | Tidak memberi bypass berdasarkan label role     |
| Audit Management         | Laporan, temuan, saran, acuan                 | Memiliki aturan penutupan laporan               |
| Follow-up                | Revisi pengajuan, lampiran, rincian per saran | Setiap pengajuan terikat satu temuan            |
| Assessment               | Review dan finalisasi                         | Menyimpan versi keputusan serta keberlakuan     |
| Reporting                | Dashboard dan ekspor                          | Memakai query scope dan definisi metrik bersama |
| Content & Correspondence | Berita, dokumen, persuratan                   | Detail workflow tambahan dicatat sebagai T-12   |
| Platform Operations      | Settings, audit, monitoring, queue            | Audit bisnis terpisah dari log operasional      |

Struktur folder mengikuti konvensi Laravel, dengan service/action untuk aturan bisnis dan policy/query scope untuk akses. Tidak perlu memecah aplikasi menjadi microservices atau membangun framework internal baru.

## 9. Register rincian terbuka

| ID   | Rincian                            | Penetapan yang diperlukan                                                                                      | Batas waktu tahap             |
| ---- | ---------------------------------- | -------------------------------------------------------------------------------------------------------------- | ----------------------------- |
| T-01 | Runtime dan dependency             | Versi PHP/Node/PostgreSQL, library RBAC, penyimpanan sesi/queue, kompatibilitas paket                          | Sebelum tahap P-1             |
| T-02 | Nominal                            | Precision/scale, format input, pembulatan jika pecahan diizinkan, batas nilai                                  | Sebelum P-3                   |
| T-03 | Lampiran                           | Ukuran/jumlah/format, penyimpanan privat, pemindaian, retensi revisi                                           | Sebelum P-4                   |
| T-04 | Retensi dan monitoring             | Durasi, jadwal arsip, batas kebijakan, ambang, lokasi arsip                                                    | Sebelum P-7                   |
| T-05 | Notifikasi                         | Aksi pemicu, penerima, saluran, template, retry; belum ada otorisasi pengiriman nyata                          | Sebelum notifikasi diaktifkan |
| T-06 | Siklus akun                        | Satu akun aktif per pegawai (usulan), username/email, aktivasi awal, reset password/TOTP, pemulihan sysadmin   | Sebelum P-2 selesai           |
| T-07 | Deployment                         | Lingkungan, TLS, proxy, backup, RPO/RTO, secret management, monitoring luar aplikasi                           | Sebelum P-8                   |
| T-08 | Beban dan metrik                   | Jumlah pengguna/data, SLA, definisi jumlah record versus jumlah temuan/saran dari laporan                      | Sebelum P-6                   |
| T-09 | Identitas dan tampilan             | Nama final, logo, warna, referensi visual, target aksesibilitas, timezone tampilan                             | Sebelum UI final P-6          |
| T-10 | Kardinalitas role dan katalog awal | Satu atau beberapa role pada satu scope; mapping modul pendukung; kendali akses audit                          | Sebelum P-2 selesai           |
| T-11 | Pengisian draf                     | Partial submit, penambahan temuan/saran setelah proses, aturan metadata versus substansi dan penghapusan/arsip | Sebelum P-3/P-4               |
| T-12 | Modul pendukung                    | Rincian pegawai/diklat, jenis dokumen, surat masuk/penomoran/disposisi/arsip yang benar-benar diperlukan       | Sebelum P-7                   |

Semua T memiliki pemilik penetapan: tim teknis mengusulkan nilai, pemilik produk menetapkan dampak bisnis, administrator infrastruktur menetapkan batas lingkungan. Tidak ada angka ukuran, retensi, SLA, atau pilihan library yang dianggap telah disetujui hanya karena dicantumkan sebagai usulan.

## 10. Perbedaan dengan sistem lama

| Kondisi lama teramati                                 | Rancangan baru                                                        |
| ----------------------------------------------------- | --------------------------------------------------------------------- |
| CodeIgniter 3.1.13 dan konfigurasi MySQL/mysqli       | Laravel 13 dan PostgreSQL baru                                        |
| Metadata laporan berulang di temuan                   | Entitas laporan mandiri dan relasi eksplisit                          |
| Penutupan pada temuan melalui FindingLifecycle        | Penutupan pada laporan dengan pemeriksaan seluruh temuan              |
| Satu link evidence pada temuan                        | Pengajuan berversi, banyak berkas/tautan, rincian per saran           |
| Nominal final lama dan syarat nominal positif         | Nilai pengajuan/review/final terpisah dan nonkeuangan didukung        |
| PIC inspektorat berupa teks                           | FK master inspektorat penanggung jawab                                |
| Scope utama all/eselon1/eselon2                       | Scope unit diperiksa terpisah dari scope inspektorat penanggung jawab |
| Dokumen/graph lama belum mencakup semua perubahan ZIP | Rancangan memakai keputusan sesi dan ringkasan terbaru                |

Kondisi di atas berasal dari pembacaan source, bukan hasil menjalankan aplikasi lama. Runtime PHP tidak tersedia pada pemeriksaan awal. Peta Graphify dalam ZIP adalah snapshot lama; koneksi layanan Graphify belum menyediakan workspace sehingga catatan baru belum tersimpan di layanan tersebut.

## 11. Rujukan teknis

- [Laravel 13 Starter Kits](https://laravel.com/docs/13.x/starter-kits): fondasi frontend dan autentikasi resmi.
- [Laravel 13 Fortify](https://laravel.com/docs/13.x/fortify): aktivasi/konfirmasi TOTP dan recovery codes. Kewajiban TOTP proyek tetap memerlukan policy aplikasi.
- [PostgreSQL Constraints](https://www.postgresql.org/docs/current/ddl-constraints.html): acuan constraint relasional.
- [PostgreSQL Explicit Locking](https://www.postgresql.org/docs/current/explicit-locking.html): acuan pengendalian perubahan bersamaan.

Rujukan diperiksa 27 Oktober 2026. Rincian desain pada paket ini merupakan usulan proyek, bukan fitur yang diasumsikan sudah tersedia otomatis dari framework.
