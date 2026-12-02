# Rencana akun mandiri dan tim verifikator

Tanggal: 2 Desember 2026. Status: rencana implementasi, belum diterapkan.

## Tujuan dan aturan bisnis

Hapus modul pegawai dan ketergantungan akun kepadanya. Identitas akun dikelola langsung pada Akun Pengguna. Role menentukan tindakan, sedangkan keanggotaan tim aktif menentukan cakupan verifikator untuk APIP, BPK, dan BPKP.

- Satu laporan hanya memiliki satu unit kerja yang diperiksa; seluruh temuannya harus konsisten dengan unit tersebut.
- Tim memiliki kode unik, nama, status aktif, anggota berupa akun pengguna, dan unit penugasan. Tidak ada posisi anggota atau masa keanggotaan/penugasan.
- Anggota harus memiliki akun aktif dan role Verifikator yang masih berlaku. Satu akun dapat bergabung dalam beberapa tim; cakupannya merupakan gabungan penugasan tim aktif.
- Penugasan eselon I mencakup unit itu dan seluruh eselon II di bawahnya. Penugasan eselon II hanya mencakup unit tersebut.
- Satu unit tidak boleh ditugaskan pada dua tim. Penugasan induk pada satu tim juga melarang penugasan anak kepada tim lain, dan sebaliknya. Eselon II yang berbeda boleh ditangani tim berbeda.
- Dalam tim yang sama, induk dan anak tidak disimpan sebagai penugasan rangkap; tampilkan petunjuk untuk cukup memilih induk.
- Tim nonaktif tidak memberikan akses, tetapi tetap mempertahankan reservasi unit. Pemindahan unit harus melalui pelepasan atau pemindahan penugasan secara eksplisit.
- Tim lama kehilangan akses setelah pemindahan. Hasil review, identitas pemeriksa, dan riwayat tindakan tetap tersimpan.
- Tanpa tim yang sah, verifikator tidak mendapat akses. Tidak ada fallback ke inspektorat atau akses global untuk role Verifikator.
- Role lain tetap mengikuti aturan aksesnya; perubahan ini tidak memberikan kewenangan baru kepada Admin, IRTAMA, Sekretariat, atau pengguna unit.

## Temuan kode saat penyusunan

- `AdministrationController` masih mewajibkan `employee_id`, menyediakan impor pegawai, dan menonaktifkan akun terkait ketika pegawai dinonaktifkan.
- `User` masih memiliki `employee_id` pada daftar atribut yang dapat diisi.
- `AccessService` mengenal `handling_inspectorate` dan membandingkannya dengan `findings.handling_unit_id`, baik pada query biasa maupun pemilihan penerima secara batch.
- `AccessService::coversReport()` menghitung cakupan dari temuan dan menolak laporan kosong untuk cakupan non-global. Mekanisme baru harus menggunakan unit laporan sebagai dasar akses.
- Endpoint impor pegawai masih terdaftar di `routes/web.php`.

## Tahap 1 — Inventarisasi dan pemeriksaan data

1. Petakan seluruh penggunaan pegawai: schema, autentikasi, akun, impor, foto, penghapusan, permission, navigasi, pencarian, factory, seeder, tes, dan dokumentasi.
2. Petakan seluruh jalur akses laporan dan turunannya, termasuk endpoint berkas, job ekspor, notifikasi, dashboard, dan pekerjaan terjadwal.
3. Periksa unit pada laporan dan temuan yang sudah ada. Identifikasi laporan tanpa unit, unit berbeda dalam satu laporan, hierarki tidak valid, dan penugasan lama yang perlu dipetakan.
4. Buat daftar rekonsiliasi. Jangan menebak tim baru berdasarkan inspektorat lama karena hubungan kewenangannya berbeda.

Hasil: daftar dependensi, rancangan migrasi, dan data yang harus dilengkapi sebelum peralihan akses.

## Tahap 2 — Lepaskan akun dan hapus modul pegawai

1. Hapus pilihan pegawai, validasi pegawai aktif, join pegawai, serta efek penonaktifan pegawai terhadap akun.
2. Pertahankan ID akun, kredensial, status, role, dan riwayatnya. Salin identitas pegawai hanya bila data akun yang dibutuhkan belum tersedia; jangan menimpa identitas akun yang sudah diisi.
3. Hapus halaman, navigasi, endpoint CRUD/impor, komponen impor, layanan workbook, permission, dan referensi runtime pegawai.
4. Lepaskan foreign key dan kolom `users.employee_id`, lalu hapus tabel pegawai setelah pemeriksaan relasi selesai. Hapus hanya aset foto yang benar-benar tidak lagi direferensikan.
5. Sesuaikan factory, seeder, bootstrap akun, dan tes. Migrasi lama tetap dipertahankan sebagai riwayat; gunakan migrasi baru untuk instalasi yang sudah berjalan.

Penerimaan: akun bisa dibuat, diubah, login, dan diberi akses tanpa data pegawai; akun lama tetap berfungsi.

## Tahap 3 — Bangun manajemen tim verifikator

Rancangan tabel:

| Tabel | Isi dan batasan |
|---|---|
| `verifier_teams` | ID, kode unik, nama, status aktif, timestamps |
| `verifier_team_members` | Tim dan akun, unik pasangan tim–akun |
| `verifier_team_units` | Tim dan unit penugasan eksplisit, unik unit |

1. Tambahkan permission lihat, buat, ubah, nonaktifkan, dan hapus tim; distribusikan melalui pengaturan role yang ada.
2. Bangun daftar, detail, form anggota, dan pemilihan unit eselon I/II. Tampilkan pratinjau cakupan turunan dan informasi alasan unit tidak dapat dipilih.
3. Validasi status akun, role, status unit, tingkat organisasi, duplikasi, dan bentrok induk–anak di backend.
4. Lindungi penyimpanan dengan transaksi dan penguncian yang konsisten. Unique index unit hanya mencegah duplikasi langsung; bentrok hierarki harus diperiksa di dalam transaksi, termasuk ketika dua admin menyimpan bersamaan.
5. Gunakan mekanisme penguncian yang sama ketika induk/tingkat organisasi berubah agar tidak membuka bentrok penugasan.
6. Simpan audit perubahan anggota, status, penugasan, pemindahan, dan penghapusan. Menghapus tim hanya melepas relasi tim; tidak menghapus laporan atau hasil pemeriksaan.

Penerimaan: seluruh aturan cakupan dan konflik berlaku pada pembuatan, perubahan, aktivasi kembali, serta perubahan hierarki.

## Tahap 4 — Ganti dasar scope pemeriksaan

1. Tambahkan jenis scope khusus tim verifikator pada penugasan role. Keanggotaan tim tidak membuat role otomatis, dan role Verifikator tidak memperoleh scope global/inspektorat sebagai jalan alternatif.
2. Buat resolver cakupan terpusat dari anggota, tim aktif, unit eksplisit, dan turunan eselon II yang sah. Gunakan resolver yang sama pada query tunggal dan batch.
3. Jadikan unit laporan sebagai dasar akses laporan, termasuk laporan tanpa temuan. Pastikan tambah/edit/impor temuan tidak dapat menyimpang dari unit laporan.
4. Terapkan cakupan pada daftar/detail, review, rekomendasi, bukti dukung, unggah/unduh, surat, pencarian, rekap, dashboard, ekspor, notifikasi, dan job terkait.
5. Periksa kembali kewenangan saat tindakan disimpan dan saat job/unduhan dijalankan. Cabut cache kewenangan saat anggota, role, tim, unit penugasan, atau hierarki berubah.
6. Pertahankan data inspektorat sebagai informasi bisnis bila masih diperlukan, tetapi jangan gunakan `handling_unit_id` untuk menentukan akses verifikator.
7. Catat konteks tim dan unit kewenangan saat review dilakukan. Tindakan historis tetap menampilkan pemeriksa lama walaupun anggota atau tim berubah.
8. Tampilkan informasi kepada admin jika laporan belum tercakup tim. Verifikator tanpa cakupan memperoleh keadaan kosong yang jelas dan penolakan pada URL langsung.

Penerimaan: tim lain tidak dapat membaca atau bertindak atas laporan di luar cakupannya melalui jalur apa pun.

## Tahap 5 — Migrasi dan peralihan

1. Cadangkan database dan berkas terkait; uji migrasi pada salinan data pengembangan.
2. Jalankan perubahan schema secara bertahap: siapkan struktur baru, rekonsiliasi identitas/unit laporan, isi tim dan penugasan yang sudah dikonfirmasi, lalu alihkan akses.
3. Sediakan pemeriksaan kesiapan: jumlah akun yang masih bergantung pegawai, laporan tanpa unit, data tidak konsisten, konflik hierarki, dan verifikator tanpa tim.
4. Jangan mengubah penugasan inspektorat lama menjadi tim secara otomatis tanpa pemetaan yang disahkan. Verifikator yang belum dipetakan tetap tidak memperoleh akses laporan setelah peralihan.
5. Lepaskan struktur pegawai pada tahap akhir setelah seluruh referensi hilang. Jadwalkan peralihan singkat agar aplikasi tidak berjalan dengan campuran aturan lama dan baru; mulai ulang worker dan bersihkan cache terkait.
6. Jangan mengaktifkan aturan inspektorat lama sebagai fallback. Pemulihan yang membutuhkan data pegawai menggunakan cadangan, bukan mengandalkan rollback schema untuk mengembalikan data yang sudah dihapus.

## Tahap 6 — Pengujian dan smoke test

- Akun: pembuatan tanpa pegawai, login akun lama/baru, ubah akun, penonaktifan, dan pengaturan role.
- Cakupan: eselon I beserta anak, eselon II eksplisit, gabungan beberapa tim, serta laporan kosong.
- Konflik: unit sama, induk–anak lintas tim, anak berbeda lintas tim, redundansi dalam tim, dan penyimpanan bersamaan.
- Perubahan: anggota dikeluarkan, role dicabut, tim nonaktif, unit dipindah, unit dinonaktifkan, dan induk organisasi diubah.
- Isolasi: tim A ditolak saat mengakses ID laporan/temuan/rekomendasi/lampiran tim B; hasil pencarian, total dashboard, notifikasi, dan ekspor tidak membocorkan data tim B.
- Regresi: APIP/BPK/BPKP, validasi admin, penilaian eksternal, Pernyataan Tuntas, dan penutupan laporan tetap berjalan sesuai permission.
- Migrasi: instalasi database kosong dan upgrade database berisi data; pastikan ID akun, bukti, hasil review, dan audit tetap utuh.
- Smoke test browser: buat akun → beri role Verifikator → masukkan tim → pilih unit → login → review laporan berwenang → uji penolakan laporan tim lain → pindahkan penugasan → periksa akses ulang.

Selesaikan dengan tes backend terkait, pemeriksaan frontend/build, laporan hasil smoke test, serta pembaruan matriks akses, ERD, panduan pengguna, dan panduan deployment. Jangan mengklaim lolos sebelum pemeriksaan dijalankan.

## Urutan pelaksanaan

Tahap 1 → perubahan akun tahap 2 → tahap 3 → tahap 4 → rekonsiliasi dan peralihan tahap 5 → penghapusan akhir struktur pegawai → tahap 6. Pengujian terarah dilakukan pada setiap tahap; smoke test menyeluruh dilakukan setelah integrasi selesai.
