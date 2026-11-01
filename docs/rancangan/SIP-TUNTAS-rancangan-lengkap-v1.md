# Rancangan Lengkap SIP-TUNTAS

> **Perubahan alur 1 November 2026:** Untuk peran Verifikator, persetujuan Admin, pengembalian, dan Pernyataan Tuntas, gunakan [flowchart v2](05-flowchart-temuan-apip.md) dan [rencana perubahan](06-rencana-perbaikan-alur-temuan.md). Bagian terkait dalam dokumen awal ini bersifat historis; kontrak baru dan hasil pemeriksaan tersedia pada [validasi implementasi](07-validasi-alur-temuan.md).

Versi 1.0 | 27 Oktober 2026

Gabungan spesifikasi kebutuhan, ERD/kamus data, matriks akses/transisi, dan rencana penerimaan. Keputusan bisnis K dibedakan dari usulan U dan rincian terbuka T.

---

# Paket Rancangan Pengembangan SIP-TUNTAS

Versi 1.0 | 27 Oktober 2026 | Nama kerja: SIP-TUNTAS, referensi aplikasi lama: SIP-TUNTAS.

Paket ini menggabungkan ringkasan versi 7 dan keputusan tambahan dalam sesi penyusunan. Isinya siap digunakan untuk meninjau kebutuhan serta memulai penguncian rancangan teknis. Aplikasi baru belum dibangun dan kriteria runtime belum diuji.

## Isi dan urutan baca

| Berkas                                                                                 | Isi                                                                                                                                      |
| -------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| [01-spesifikasi-kebutuhan.md](01-spesifikasi-kebutuhan.md)                             | 28 keputusan K, 40 kebutuhan fungsional FR, 8 kebutuhan nonfungsional NFR, register T, dan pemetaan kondisi lama.                        |
| [02-erd-dan-kamus-data.md](02-erd-dan-kamus-data.md)                                   | ERD Mermaid per kelompok, kamus tabel/kolom, hubungan revisi dan nominal, constraint, indeks, serta strategi transaksi.                  |
| [03-matriks-akses-dan-transisi.md](03-matriks-akses-dan-transisi.md)                   | Katalog permission modular, empat scope, mapping role awal, transisi TR-01 sampai TR-14, TOTP, invalidasi, dan akses lintas inspektorat. |
| [04-rencana-implementasi-dan-penerimaan.md](04-rencana-implementasi-dan-penerimaan.md) | Tahap P-0 sampai P-8, kriteria AC-01 sampai AC-45, strategi pengujian, inventaris lama, UAT, dan gerbang kesiapan penggunaan.            |

Versi gabungan `SIP-TUNTAS-rancangan-lengkap-v1.md` memuat isi kelima berkas secara berurutan. Arsip ZIP memuat versi terpisah, versi gabungan, dan salinan ringkasan sumber sebagai referensi. ZIP tidak menyertakan kode, database, kredensial, atau unggahan produksi dari proyek lama.

## Keputusan tambahan yang sudah dimasukkan

- Finalisasi, close, dan reopen merupakan permission mandiri yang dapat dialihkan antarrole melalui UI.
- Mapping awal: Admin finalisasi, Sekretariat close, IRTAMA reopen; Sysadmin teknis berbeda dari Admin bisnis.
- Satu pengguna hanya mempunyai satu assignment cakupan aktif; scope unit diperiksa dan scope inspektorat penanggung jawab berbeda.
- Identitas bisnis laporan memakai sumber, tanggal, dan judul yang dinormalisasi; ID internal tetap.
- TOTP akun baru nonaktif, kewajiban awal nonaktif, dan policy dapat diwajibkan Sysadmin; login berikutnya wajib enroll sebelum masuk aplikasi bila belum aktif.
- Koreksi substantif memerlukan alasan/riwayat dan membatalkan penilaian hanya pada finding terdampak.

## Membaca status keputusan

K = keputusan yang telah disepakati; U = usulan teknis penyusun; T = parameter/rincian terbuka. Usulan teknis tidak dinyatakan sebagai persetujuan tambahan pengguna.

Contoh: satu scope aktif adalah keputusan K. Rancangan satu role pada assignment merupakan U-RBAC-01 dan masih perlu penetapan T-10. Pilihan presisi rupiah, ukuran berkas, durasi retensi, serta environment produksi juga belum ditetapkan.

## Fokus peninjauan pertama

1. Cocokkan register K dengan mandat proses bisnis.
2. Tetapkan T-01/T-06/T-10 yang memengaruhi fondasi akun dan akses, lalu T-02/T-11 sebelum schema temuan dikunci.
3. Tinjau model revisi dan pengakuan nilai pada dokumen 02 bersama transisi pada dokumen 03.
4. Gunakan AC sebagai syarat penerimaan; setiap hasil baru dicatat saat implementasi, bukan dianggap lulus dari keberadaan dokumen.

## Sumber

- `discussion_build.md`, versi 7, terlampir dalam sesi dan disertakan tanpa perubahan di folder `referensi` pada ZIP.
- [Percakapan Re-Create SIP-TUNTAS](https://chatgpt.com/share/6ae0896d-17c8-83ec-bd08-8276cc129892).
- Persetujuan dan koreksi pengguna pada sesi lanjutan ini sampai perintah penyusunan dokumen, 27 Oktober 2026.
- Source `SIP-TUNTAS-app.zip`, dipakai untuk analisis kondisi lama, bukan disertakan sebagai implementasi baru.

Diagram memerlukan penampil Markdown yang mendukung Mermaid. Rancangan ERD ini belum berupa migration SQL siap produksi.

---

# SIP-TUNTAS: Spesifikasi Kebutuhan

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

---

# SIP-TUNTAS: ERD dan Kamus Data

Versi 1.0 | 27 Oktober 2026 | Status: rancangan teknis U berdasarkan keputusan K pada dokumen 01.

Dokumen ini merupakan model logis untuk ditinjau sebelum migration dibuat. Nama tabel/kolom dan pilihan ID adalah usulan teknis. Seluruh tabel tanpa prefix. Diagram dibagi per hubungan agar dapat dibaca tanpa satu gambar yang terlalu besar.

## 1. Konvensi dan keputusan teknis U

| ID        | Usulan                                                                                                                                                                                             |
| --------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| U-DATA-01 | ID internal UUID; waktu `timestamptz`; tanggal laporan `date`; nomor urut/revisi integer; JSONB hanya untuk snapshot/konteks yang memang bervariasi.                                               |
| U-DATA-02 | Nilai rupiah menggunakan `numeric(P,S)` dengan P/S ditetapkan T-02. API mengirim nominal sebagai string desimal; TypeScript tidak mengonversinya menjadi Number untuk hitungan uang.               |
| U-DATA-03 | Versi pengajuan, review, keputusan final, koreksi acuan, dan penutupan bersifat append-only. Pointer aktif dapat dipindahkan atau dikosongkan.                                                     |
| U-DATA-04 | Transaksi historis diarsipkan. Penghapusan fisik dibatasi untuk data draf yang tidak mempunyai riwayat dan mengikuti T-11.                                                                         |
| U-RBAC-01 | Rancangan awal satu role pada satu assignment scope aktif. Ini usulan kardinalitas role; keputusan satu scope sudah final, jumlah role harus ditetapkan pada T-10 sebelum migration akses dikunci. |
| U-DATA-05 | Satu akun aktif per pegawai diusulkan melalui unique employee_id; kardinalitas akun harus ditetapkan T-06.                                                                                         |

`M` = wajib, `N` = boleh null. Semua tabel mutable mempunyai `created_at`, `updated_at`, dan `lock_version` bila diperlukan. Tabel historis mempunyai waktu dan pelaksana, tanpa endpoint edit isi versi lama. Kamus berikut mencantumkan kolom domain minimum; field profil terperinci dipetakan pada T-12.

## 2. Organisasi, pegawai, dan akses

```mermaid
erDiagram
    organizational_units ||--o{ organizational_units : parent
    organizational_units ||--o{ employees : workplace
    employees ||--o| users : account
    users ||--o{ user_access_assignments : history
    organizational_units o|--o{ user_access_assignments : scope_unit
    roles ||--o{ user_access_assignments : assigned_role
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : granted_permission
    employees ||--o{ employee_trainings : training
```

### organizational_units

| Kolom                    | Tipe         | Null | Aturan                                                             |
| ------------------------ | ------------ | ---- | ------------------------------------------------------------------ |
| id                       | UUID PK      | M    | Identitas tetap, nama boleh berubah                                |
| parent_id                | UUID FK self | N    | Tidak boleh merujuk diri atau membentuk siklus                     |
| code                     | text         | M    | Unik, identitas master                                             |
| name                     | text         | M    | Nama unit                                                          |
| organization_level       | text         | M    | `eselon1`, `eselon2`; level lain melalui inventaris organisasi     |
| classification           | text         | M    | Minimal `general`, `inspectorate`; vocabulary diperluas terkontrol |
| is_active                | boolean      | M    | Unit nonaktif tidak dipakai untuk penugasan baru                   |
| valid_from / valid_until | date         | N    | Riwayat perubahan organisasi bila diperlukan                       |

Inspektorat I/II/III adalah record master Eselon II berklasifikasi inspectorate. Angka nama/ID tidak di-hardcode dalam policy. Klasifikasi inspectorate tidak membuat unit tersebut menjadi pihak yang diperiksa secara otomatis.

### employees dan employee_trainings

| Tabel              | Kolom minimum                                                                                                                                                                 | Aturan                                                                                                                        |
| ------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| employees          | id UUID PK; organizational_unit_id FK M; employee_number text N; name text M; position text N; grade text N; photo_asset_id FK N; is_active bool M; archived_at timestamptz N | NIP/nomor pegawai disimpan sebagai teks. Aturan unique nomor dan field dikonfirmasi T-12. Profil tidak berisi permission.     |
| employee_trainings | id UUID PK; employee_id FK M; name text M; organizer text N; training_year integer N; certificate_asset_id FK N; completed_at date N                                          | Riwayat diklat terpisah dari akun. Data lama seperti sertifikasi/SKP/pengalaman dipetakan tanpa menebak struktur bisnis baru. |

### users

| Kolom                     | Tipe           | Null | Aturan                                              |
| ------------------------- | -------------- | ---- | --------------------------------------------------- |
| id                        | UUID PK        | M    | Akun tidak menjadi pengganti identitas pegawai      |
| employee_id               | UUID FK        | M    | Satu akun per pegawai adalah U-DATA-05              |
| username                  | text           | M    | Unik dengan aturan normalisasi yang ditetapkan T-06 |
| email                     | text           | N    | Kewajiban/keunikan email ditetapkan T-06            |
| password                  | text           | M    | Hash password, tidak boleh masuk log                |
| is_active                 | boolean        | M    | Akun nonaktif ditolak pada request berikutnya       |
| two_factor_secret         | encrypted text | N    | Penyimpanan terenkripsi, bukan log/snapshot audit   |
| two_factor_recovery_codes | encrypted text | N    | Implementasi mengikuti fondasi autentikasi terpilih |
| two_factor_confirmed_at   | timestamptz    | N    | QR terbuat tidak sama dengan aktivasi selesai       |
| auth_version              | bigint         | M    | Versi untuk pembatalan sesi/refresh akses           |
| archived_at               | timestamptz    | N    | Arsip tidak menghilangkan identitas historis        |

Tabel session, password reset, jobs, failed jobs, dan cache mengikuti adapter Laravel terpilih pada T-01; tidak diwajibkan semua memakai DB. Referensi user pada audit memakai strategi retensi yang mempertahankan snapshot pelaksana bila akun diarsipkan.

### roles, permissions, role_permissions

| Tabel            | Kolom minimum                                                                                            | Aturan                                                                                                    |
| ---------------- | -------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| roles            | id UUID PK; code text unique M; name text M; description text N; is_active bool M; lock_version bigint M | Code adalah identitas konfigurasi. Policy tidak memberikan akses karena code tertentu.                    |
| permissions      | id UUID PK; code text unique M; module text M; description text M; resource_kind text M                  | Katalog tindakan dari modul aplikasi. Mengisi kode baru di DB tidak menciptakan endpoint atau fitur baru. |
| role_permissions | role_id FK; permission_id FK; created_at; created_by FK N                                                | PK pasangan role_id + permission_id; perubahan diaudit; pencabutan menginvalidasi cache akses.            |

### user_access_assignments

| Kolom         | Tipe         | Null | Aturan                                                                  |
| ------------- | ------------ | ---- | ----------------------------------------------------------------------- |
| id            | UUID PK      | M    | Identitas assignment disimpan pada audit keputusan                      |
| user_id       | UUID FK      | M    | Pemilik assignment                                                      |
| role_id       | UUID FK      | M    | U-RBAC-01, perlu penetapan T-10                                         |
| scope_type    | text         | M    | `global`, `audited_eselon1`, `audited_eselon2`, `handling_inspectorate` |
| scope_unit_id | UUID FK unit | N    | Wajib null untuk global; wajib berisi untuk scope lain                  |
| valid_from    | timestamptz  | M    | Awal berlaku                                                            |
| revoked_at    | timestamptz  | N    | Null berarti belum dicabut; request juga memeriksa valid_from           |
| assigned_by   | UUID FK user | N    | Bootstrap oleh sistem boleh null dengan actor_type system               |
| reason        | text         | M    | Alasan perubahan akses                                                  |

Unique partial index `user_id WHERE revoked_at IS NULL` membatasi satu assignment terbuka, termasuk assignment terjadwal agar tidak ada dua yang bersaing. Jadwal kompleks belum menjadi kebutuhan. CHECK pasangan scope/unit pada satu record; validasi level/klasifikasi unit dilakukan policy/service dan dapat diperkuat trigger. Pergantian assignment mencabut yang lama lalu membuat yang baru dalam satu transaksi dengan lock user. Role grants dan sesi/cache dibaca ulang sehingga hak lama tidak bertahan.

Scope per modul tidak boleh diasumsikan dari FK yang kebetulan ada. Scope temuan, scope data pegawai, scope audit, dan izin konfigurasi mempunyai resolver sumber daya masing-masing (dokumen 03).

## 3. Laporan, temuan, dan saran

```mermaid
erDiagram
    audit_reports ||--o{ findings : contains
    findings ||--o{ recommendations : contains
    findings ||--o{ finding_versions : content_history
    recommendations ||--o{ recommendation_versions : baseline_history
    organizational_units ||--o{ findings : audited_unit
    organizational_units ||--o{ findings : handling_inspectorate
    findings ||--o{ finding_assignment_histories : handling_history
```

### audit_reports

| Kolom                         | Tipe         | Null | Aturan                                                                               |
| ----------------------------- | ------------ | ---- | ------------------------------------------------------------------------------------ |
| id                            | UUID PK      | M    | Tidak berubah saat judul/tanggal dikoreksi                                           |
| source                        | text         | M    | APIP, BPK, BPKP                                                                      |
| report_date                   | date         | M    | Bagian identitas bisnis                                                              |
| title                         | text         | M    | Judul tampilan asli                                                                  |
| normalized_title              | text         | M    | Huruf kecil, trim, spasi berulang disatukan; kebijakan normalisasi satu implementasi |
| report_number                 | text         | N    | Informasi dokumen, bukan FK penggabungan                                             |
| issuer                        | text         | N    | Informasi penerbit jika tersedia                                                     |
| audit_year                    | integer      | N    | Informasi periode audit                                                              |
| report_link / assignment_link | text         | N    | Tautan LHP/ST jika tersedia; tautan bertoken disanitasi di log                       |
| lifecycle_status              | text         | M    | `open` atau `closed`; kelayakan close dihitung                                       |
| lock_version                  | bigint       | M    | Bertambah saat perubahan agregat relevan                                             |
| archived_at                   | timestamptz  | N    | Kebijakan arsip T-11                                                                 |
| created_by                    | UUID FK user | N    | Actor sistem dibedakan pada audit                                                    |

UNIQUE `(source, report_date, normalized_title)` berlaku untuk seluruh record termasuk arsip pada rancangan awal U. Koreksi yang menimbulkan benturan ditolak; pemulihan arsip lebih tepat daripada duplikasi. Kebijakan pengecualian duplikasi yang sah perlu perubahan spesifikasi, bukan mengabaikan unique constraint secara diam-diam.

### findings

| Kolom                     | Tipe            | Null | Aturan                                                                                    |
| ------------------------- | --------------- | ---- | ----------------------------------------------------------------------------------------- |
| id                        | UUID PK         | M    | Identitas tetap                                                                           |
| audit_report_id           | UUID FK         | M    | Tidak memindahkan temuan antar laporan melalui edit biasa                                 |
| audited_unit_id           | UUID FK unit    | M    | Unit yang diperiksa; detail tingkat organisasi ditetapkan input                           |
| handling_unit_id          | UUID FK unit    | M    | Satu inspektorat Eselon II aktif                                                          |
| title / description       | text            | M/N  | Substansi temuan                                                                          |
| original_amount           | numeric(P,S)    | N    | Nilai temuan pertama dicatat, immutable setelah pencatatan                                |
| initial_btl_amount        | numeric(P,S)    | N    | Sama dengan original_amount saat pencatatan; historis, tidak menjadi sisa aktif           |
| effective_baseline_amount | numeric(P,S)    | N    | Acuan keuangan setelah koreksi yang berlaku; semua koreksi berversi                       |
| content_version           | integer         | M    | Bertambah ketika substansi/acuan/unit diperiksa berubah                                   |
| lock_version              | bigint          | M    | Optimistic concurrency token                                                              |
| business_status           | text projection | M    | BTL awal, lalu BSS/SS hanya jika mempunyai final berlaku; dapat dihitung dari final aktif |
| current_submission_id     | UUID FK         | N    | Pengajuan terbaru yang sudah disubmit                                                     |
| current_review_id         | UUID FK         | N    | Review berlaku yang sudah disubmit                                                        |
| current_finalization_id   | UUID FK         | N    | Kumpulan final berlaku                                                                    |
| archived_at               | timestamptz     | N    | Arsip sesuai T-11                                                                         |

`business_status` dapat disimpan sebagai projection yang dihitung ulang dalam transaksi atau dihitung saat query. Sumber kebenaran tetap hubungan versi. `work_stage` dihitung: awaiting_evidence, awaiting_review, awaiting_finalization, atau assessed. Pada revisi yang membatalkan final, status kembali BTL/proses dengan penanda penilaian perlu diulang, sementara keputusan sebelumnya tampil sebagai riwayat. Ini adalah U-WF-02 untuk mencegah SS lama terlihat sebagai SS aktif.

Konsistensi nilai temuan direkonsiliasi dengan jumlah alokasi saran keuangan. Sebuah temuan dapat menampung saran nonkeuangan tanpa menambahkan rupiah; perlakuan campuran tidak menghasilkan status baru.

### recommendations dan recommendation_versions

| Tabel                        | Kolom minimum                                                                                                                                                                                               | Aturan                                                                                                                                   |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| recommendations              | id UUID PK; finding_id FK M; sequence integer M; content text M; kind text M; original_baseline_amount numeric N; effective_baseline_amount numeric N; content_version integer M; archived_at timestamptz N | kind financial/nonfinancial. Financial membutuhkan acuan valid; nonfinancial kedua nominal null. Identitas saran tetap ketika dikoreksi. |
| recommendation_versions      | id UUID PK; recommendation_id FK M; version integer M; finding_content_version integer M; content text M; kind text M; baseline_amount numeric N; reason text M; recorded_by FK N; created_at timestamptz M | UNIQUE recommendation_id + version. Isi versi dipakai saat membaca keputusan lama.                                                       |
| finding_versions             | id UUID PK; finding_id FK M; version integer M; snapshot jsonb M; reason text M; recorded_by FK N; created_at timestamptz M                                                                                 | UNIQUE finding_id + version. Snapshot mengacu versi saran dan nilai acuan; tidak menyimpan secret atau seluruh payload request.          |
| finding_assignment_histories | id UUID PK; finding_id FK M; old_handling_unit_id FK N; new_handling_unit_id FK M; changed_by FK N; reason text M; created_at timestamptz M                                                                 | Perubahan penanggung jawab tidak menaikkan content_version, tetapi menaikkan lock_version dan memperbarui scope.                         |

Versi pertama merekam nilai asli. Koreksi menaikkan versi dan mengubah effective_baseline, tanpa menghapus original_baseline. Jika koreksi menghapus/menambah saran, versi temuan menyimpan daftar saran sebelum/sesudah; penilaian aktif seluruh temuan terkait harus diulang. Nominal nol sebagai nilai acuan keuangan perlu ditetapkan T-02; nominal nonkeuangan tidak diganti angka nol agar tidak tercampur dalam rekap.

## 4. Pengajuan dan bukti

```mermaid
erDiagram
    findings ||--o{ evidence_submissions : revisions
    evidence_submissions ||--o{ submission_items : per_recommendation
    recommendations ||--o{ submission_items : supported_claim
    evidence_submissions ||--o{ submission_attachments : attachments
    file_assets o|--o{ submission_attachments : uploaded_file
    submission_items ||--o{ attachment_item_links : evidence_for
    submission_attachments ||--o{ attachment_item_links : supports
```

| Tabel                  | Kolom minimum                                                                                                                                                                                                                 | Aturan                                                                                                                                       |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| evidence_submissions   | id UUID PK; finding_id FK M; revision_no integer M; finding_content_version integer M; status text M; submitted_by FK N; submitted_at timestamptz N; general_description text N; supersedes_id FK self N                      | UNIQUE finding_id + revision_no; status draft/submitted. Hanya submitted menjadi current_submission. Versi submitted immutable.              |
| submission_items       | id UUID PK; submission_id FK M; recommendation_id FK M; recommendation_version integer M; claimed_amount numeric N; followup_description text M                                                                               | UNIQUE submission_id + recommendation_id; saran harus milik finding yang sama; nonkeuangan claimed_amount null.                              |
| file_assets            | id UUID PK; storage_disk text M; storage_key text unique M; original_name text M; mime_type text M; size_bytes bigint M; checksum text M; uploaded_by FK N; scan_status text M; access_class text M; created_at timestamptz M | Bukti disimpan privat. Storage key tidak dibentuk dari nama file bebas; hasil upload belum tentu boleh dipakai sebelum validasi.             |
| submission_attachments | id UUID PK; submission_id FK M; kind text M; file_asset_id FK N; external_url text N; description text M; created_by FK N                                                                                                     | CHECK tepat satu file_asset atau URL sesuai kind file/link; URL HTTP/HTTPS; metadata tidak membuktikan layanan eksternal benar-benar dibuka. |
| attachment_item_links  | attachment_id FK; submission_item_id FK                                                                                                                                                                                       | PK pasangan. Keduanya wajib dalam pengajuan sama. Mendukung satu lampiran untuk beberapa saran tanpa menggandakan nominal.                   |

Berkas gagal/unggahan sementara mempunyai lifecycle dan pembersihan terpisah. Transaksi DB tidak dapat me-rollback object storage; U-FILE-01 memakai upload sementara, validasi, commit referensi, dan pembersihan orphan. Akses lampiran memeriksa scope temuan, permission, scan status, serta audit saat setiap unduhan.

Mengganti URL, deskripsi substantif, nominal, atau lampiran pada pengajuan submitted menghasilkan pengajuan baru. Penghapusan lampiran historis hanya melalui kebijakan retensi yang disepakati; revisi biasa tidak menghapus barang bukti lama.

## 5. Review dan finalisasi

```mermaid
erDiagram
    evidence_submissions ||--o{ review_batches : reviewed_revision
    review_batches ||--o{ review_items : all_recommendations
    recommendations ||--o{ review_items : assessed_item
    review_batches ||--o{ finalization_batches : verified_review
    finalization_batches ||--o{ finalization_items : decisions
    review_items ||--o{ finalization_items : decision_basis
    findings ||--o{ assessment_invalidations : loss_of_validity
```

| Tabel                    | Kolom minimum                                                                                                                                                                                                                  | Aturan                                                                                                                                                                                           |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| review_batches           | id UUID PK; finding_id FK M; submission_id FK M; finding_content_version integer M; revision_no integer M; status text M; reviewed_by FK N; reviewed_at timestamptz N; supersedes_id FK self N                                 | Kumpulan review lengkap seluruh saran saat submit (U-WF-01). UNIQUE finding_id + revision_no.                                                                                                    |
| review_items             | id UUID PK; review_batch_id FK M; recommendation_id FK M; recommendation_version integer M; recommended_status text M; reviewed_amount numeric N; review_description text M                                                    | UNIQUE batch + recommendation; recommended_status SS/BSS; acuan harus sesuai versi pengajuan.                                                                                                    |
| finalization_batches     | id UUID PK; finding_id FK M; review_batch_id FK M; finding_content_version integer M; revision_no integer M; finalized_by FK N; finalized_at timestamptz M; assignment_snapshot jsonb M; request_id UUID M                     | Kumpulan keputusan final atomik. UNIQUE finding_id + revision_no. Pelaksana tidak ditulis sebagai role Admin tetap.                                                                              |
| finalization_items       | id UUID PK; finalization_batch_id FK M; review_item_id FK M; recommendation_id FK M; recommendation_version integer M; final_status text M; recognized_amount numeric N; amount_source text M; verification_description text M | UNIQUE batch + recommendation. SS financial: source review, nominal persis dari review aktif. BSS financial: source manual, nominal wajib. Nonfinancial: source not_applicable dan nominal null. |
| assessment_invalidations | id UUID PK; finding_id FK M; invalidated_review_id FK N; invalidated_finalization_id FK N; cause_type text M; cause_id UUID N; reason text M; actor_id FK N; created_at timestamptz M                                          | Merekam mengapa penilaian tidak berlaku; pointer aktif dikosongkan dalam transaksi yang sama. Versi keputusan tidak ditimpa.                                                                     |

Keberlakuan final membutuhkan rantai: finding.content_version cocok, current_submission cocok, review adalah current_review, dan final adalah current_finalization. Semua item saran harus ada dan versi saran cocok. Pointer atau `is_current` saja tidak cukup jika rantai rujukannya tidak valid.

Tidak ada penjumlahan nominal dari seluruh review/finalization_batches. Projection aktif memakai batch terbaru yang masih berlaku. Ketika tidak ada final berlaku, tampilkan status nilai belum final, dan pisahkan nilai historis dari nilai aktif.

## 6. Penutupan, pembukaan kembali, dan audit

```mermaid
erDiagram
    audit_reports ||--o{ report_lifecycle_events : history
    report_lifecycle_events ||--o{ report_event_findings : snapshot_members
    findings ||--o{ report_event_findings : affected_or_snapshot
    users o|--o{ audit_logs : actor
    user_access_assignments o|--o{ audit_logs : authority_context
```

| Tabel                   | Kolom minimum                                                                                                                                                                                                                                                                                                                                                                                                                                                    | Aturan                                                                                                                                          |
| ----------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| report_lifecycle_events | id UUID PK; audit_report_id FK M; action text M; from_status text M; to_status text M; actor_id FK N; reason text M; report_version bigint M; request_id UUID M; created_at timestamptz M                                                                                                                                                                                                                                                                        | action closed/reopened. Semua event append-only. Close snapshot merekam semua temuan dan final yang mendasari close.                            |
| report_event_findings   | event_id FK; finding_id FK; finalization_batch_id FK N; content_version integer M; is_affected bool M; snapshot jsonb M                                                                                                                                                                                                                                                                                                                                          | PK event + finding. Reopen memuat temuan terdampak; snapshot penutupan memuat semua temuan.                                                     |
| audit_logs              | id UUID PK; occurred_at timestamptz M; actor_user_id FK N; actor_type text M; actor_snapshot jsonb M; assignment_id FK N; authority_snapshot jsonb N; module text M; action text M; result text M; resource_type text N; resource_id UUID N; report_id UUID N; finding_id UUID N; handling_unit_id UUID N; request_id UUID M; route_name text N; http_method text N; response_status integer N; sanitized_changes jsonb N; reason text N; client_context jsonb N | Tidak cascade dari user atau objek. result succeeded/failed/denied. Korelasi job boleh memakai job_id/correlation_id dalam konteks tersanitasi. |

Relasi resource audit bersifat referensi historis, bukan kewajiban FK cascade. Bila FK actor menggunakan SET NULL, actor_snapshot mempertahankan konteks minimum yang diizinkan retensi. Berita/dokumen/surat dapat memakai resource_type/id generik pada audit.

Hak INSERT audit aplikasi dipisahkan dari hak UPDATE/DELETE. Maintenance retensi memakai identitas operasional terpisah. Ini mengurangi perubahan melalui akun aplikasi, tanpa klaim log lokal mustahil diubah oleh administrator DB.

## 7. Tabel modul pendukung

| Tabel                       | Kolom minimum                                                                                                                                   | Catatan U / T                                                                                                                |
| --------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| news_articles               | id; title; slug unique; excerpt; body; cover_asset_id FK N; author_id FK N; publication_status; published_at; archived_at                       | HTML/rich text disanitasi; draft/published dan alur persetujuan ditetapkan T-12.                                             |
| documents                   | id; title; description; file_asset_id FK N; external_url N; visibility; publication_status; created_by; archived_at                             | Dokumen publik berbeda dari evidence privat; XOR file/link bila fitur memilih salah satu.                                    |
| correspondence_items        | id; direction; letter_number; letter_date; sender; recipient; subject; organizational_unit_id FK N; file_asset_id FK N; created_by; archived_at | Kamus arah incoming/outgoing dan kebutuhan unit ditetapkan T-12. Tidak otomatis menjanjikan workflow persuratan lengkap.     |
| correspondence_dispositions | id; correspondence_item_id FK; target_unit_id FK; instructions; created_by; created_at                                                          | Sesuai kebutuhan disposisi yang terverifikasi saat inventaris.                                                               |
| site_settings               | key PK; value jsonb N; encrypted_value text N; is_secret bool; schema_version; updated_by; updated_at                                           | Rahasia tidak disalin ke value biasa atau audit before/after. Kelompok SMTP, tema, identitas, keamanan, retensi, monitoring. |
| security_policy_versions    | id; version unique; totp_required bool default false; effective_at; changed_by FK N; reason; created_at                                         | Versi policy mengikat sesi yang dibuat sesudah kebijakan berlaku.                                                            |
| export_jobs                 | id; requested_by FK; assignment_id FK; resource_kind; filters jsonb; status; result_asset_id FK N; expires_at; request_id; created_at           | Revalidasi permission dan scope saat execute dan download; filter tidak boleh memperluas assignment terkini.                 |
| monitoring_checks           | id; check_code; status; checked_at; expires_at; sanitized_details jsonb                                                                         | Opsional sebagai indeks tampilan; log operasional utama tetap dapat ditulis saat DB gagal.                                   |

Tabel `system_logs` tidak wajib. Log Monolog terstruktur ke kanal di luar ketergantungan tunggal DB. Audit dan log operasional mempunyai retensi, akses, serta tujuan berbeda.

## 8. Constraint dan integritas

| ID    | Invariant                                                   | Penegakan U                                                                                 |
| ----- | ----------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| DB-01 | Satu assignment terbuka per user                            | Unique partial index + lock user saat pergantian                                            |
| DB-02 | Scope global tanpa unit, scope organisasi dengan unit valid | CHECK pasangan field; service/trigger memeriksa organisasi                                  |
| DB-03 | Laporan unik menurut K-24                                   | Unique source + report_date + normalized_title                                              |
| DB-04 | Saran/pengajuan/review/final milik temuan yang sama         | Composite FK yang relevan + validasi transaksi; jangan hanya percaya ID dari form           |
| DB-05 | Satu item per saran per batch                               | Unique batch_id + recommendation_id                                                         |
| DB-06 | Nonfinancial tanpa nominal                                  | CHECK kind dan amount pada record yang mempunyai kind; lintas tabel melalui service/trigger |
| DB-07 | Nilai diakui nonnegatif dan tidak melampaui acuan           | CHECK nonnegatif; perbandingan lintas versi di service/trigger                              |
| DB-08 | Rekonsiliasi alokasi saran dan nilai temuan                 | Aggregate validation dalam transaksi sebelum finalisasi                                     |
| DB-09 | Final merujuk review/submission/content berlaku             | Revalidasi seluruh rantai di service, lock dan version token                                |
| DB-10 | Tidak ada perubahan bisnis pada laporan tertutup            | Semua mutasi mengambil report lock lebih dahulu dan memeriksa status                        |
| DB-11 | Audit sukses menyertai perubahan kritis                     | Satu transaksi; gagal insert audit menggagalkan perubahan                                   |
| DB-12 | Riwayat tidak hilang karena parent dihapus                  | FK RESTRICT/SET NULL sesuai domain; tidak CASCADE ke versi/audit bisnis                     |

CHECK PostgreSQL tidak dipakai untuk mengklaim validasi agregat lintas record. Constraint lokal, relasi FK, dan service transaksi mempunyai tanggung jawab berbeda. Migration harus mempunyai bukti pengujian nyata pada PostgreSQL target.

## 9. Strategi perubahan bersamaan U

Urutan lock konsisten: report, finding (ID terurut bila lebih dari satu), lalu data turunannya. Setiap mutasi bisnis temuan mengambil lock laporan terlebih dahulu agar tidak berlomba dengan close/reopen. Setelah lock, service membaca ulang status, akses, dan token versi.

Pengguna tetap dapat mengerjakan temuan secara independen. Lock ini hanya menserialkan commit singkat pada satu laporan; aplikasi tidak menunggu temuan lain selesai untuk menerima pengajuan. Kontensi diukur pada P-8; optimasi lock lebih rinci hanya setelah pembuktian invariant yang sama.

Close: lock laporan, cek versi, baca seluruh temuan tanpa pembatas scope parsial untuk pemeriksaan internal, pastikan scope pelaksana mencakup semuanya, validasi final SS terkini, tulis event/snapshot/audit, lalu commit. Penambahan temuan, koreksi, dan revisi bukti memakai protokol lock yang sama.

## 10. Indeks dan projection awal U

- findings: audit_report_id; audited_unit_id; handling_unit_id; archived_at, dengan composite index berdasarkan pola query yang diuji.
- audit_reports: unique identitas bisnis; source + report_date untuk daftar.
- recommendations: finding_id + sequence.
- evidence_submissions: finding_id + revision_no; status + submitted_at bila diperlukan antrean.
- review/finalization batches: finding_id + revision_no; FK submission/review.
- audit_logs: occurred_at; request_id; actor + occurred_at; resource_type + resource_id; handling_unit_id + occurred_at sesuai query akses.
- Riwayat laporan/penugasan: parent ID + created_at.

Dashboard tidak memakai tabel rekap manual lama sebagai sumber kebenaran. Bila projection/cache dipakai, kuncinya memasukkan scope dan filter, serta invalidasi mengikuti perubahan versi. Partition audit dan indeks tambahan dipilih setelah T-04/T-08; tidak dibuat hanya karena dianggap umum diperlukan.

## 11. Metrik yang dihitung

| Metrik                  | Sumber                                                                                                                            |
| ----------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| Jumlah laporan terlihat | DISTINCT report dari himpunan temuan yang diizinkan; laporan baru tanpa temuan mengikuti creator/policy U sebelum T-11 ditetapkan |
| Jumlah temuan           | COUNT finding aktif yang diizinkan; terpisah dari jumlah temuan administratif legacy                                              |
| Jumlah saran            | COUNT recommendation aktif dari temuan yang diizinkan                                                                             |
| Nilai awal              | Satu lapis alokasi saran, direkonsiliasi dengan induk                                                                             |
| Nilai diakui            | SUM item finalization aktif dan berlaku                                                                                           |
| Sisa                    | SUM sisa saran keuangan yang final; bagian belum final ditampilkan terpisah                                                       |
| Temuan selesai          | Semua saran final SS berlaku                                                                                                      |
| Laporan eligible        | Ada temuan, semuanya selesai, laporan masih open                                                                                  |

Rincian definisi jumlah administratif lama tetap T-08. Rekap untuk pengguna parsial selalu diberi konteks cakupannya; angka seluruh laporan hanya ditampilkan bila policy mengizinkan.

## 12. Pemeriksaan sebelum migration dikunci

Tim harus menetapkan T-01, T-02, T-06, T-10, dan T-11; memastikan semua FK/pointer aktif mempunyai validasi kepemilikan; menguji loop organisasi, duplicate report, race assignment, nominal eksak, dan lock close melawan pengajuan. Model ini tidak boleh diperlakukan sebagai DDL produksi yang sudah lolos pengujian.

---

# SIP-TUNTAS: Matriks Akses dan Transisi Proses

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

---

# SIP-TUNTAS: Rencana Implementasi dan Kriteria Penerimaan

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
