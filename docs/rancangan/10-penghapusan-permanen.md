# Penghapusan permanen

Permission hapus terpisah tersedia untuk `reports.delete`, `findings.delete`, `organizational_units.delete`, `employees.delete`, `trainings.delete`, `users.delete`, dan `roles.delete`. Migration `2026_11_06_000002_add_permanent_deletion_permissions` menambahkan katalog tanpa memberi grant otomatis. Pengelola akses memilih permission tersebut di halaman Role dan Permission. Permission baca dan cakupan data tetap diperiksa backend.

Setiap penghapusan meminta konfirmasi `HAPUS`. Alasan minimal lima karakter tetap wajib untuk laporan, temuan, dan transaksi tindak lanjut. Modul administrasi (organisasi, pegawai, diklat, akun, dan role) serta pengaturan tidak meminta alasan; audit mencatat tindakan dan pelakunya secara otomatis. Dialog menyebut dampak permanen. Kesalahan validasi, relasi yang masih dipakai, dan versi data yang berubah ditampilkan pada formulir; keberhasilan ditampilkan melalui notifikasi.

| Data             | Dampak dan batas                                                                                                                                                                                         |
| ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Laporan          | Seluruh temuan, saran, bukti, review, validasi, surat Pernyataan Tuntas, dan riwayat workflow turunannya ikut dihapus dalam transaksi. Memerlukan cakupan seluruh laporan dan versi terbaru.             |
| Temuan           | Saran dan seluruh transaksi temuan dihapus; laporan dan temuan lain tetap ada. Surat Pernyataan Tuntas menjadi tidak berlaku. Laporan tertutup harus dibuka kembali sebelum menghapus temuan.            |
| Pegawai          | Diklat milik pegawai ikut dihapus. Akun atau relasi transaksi yang masih menunjuk pegawai memblokir penghapusan.                                                                                         |
| Unit, akun, role | Relasi dan riwayat transaksi harus dilepas atau dipindahkan dahulu. Penghapusan akun sendiri dan pengelola akses aktif terakhir ditolak. Grant role yang sudah tidak dipakai dapat dihapus bersama role. |
| Diklat           | Catatan diklat dihapus melalui permission hapus; endpoint Arsipkan lama tidak lagi dapat dipakai untuk menghapus diklat.                                                                                 |
| Audit aktivitas  | Tetap disimpan, termasuk pelaku, alasan, identitas dan nama/judul data yang dihapus.                                                                                                                     |

Aset lampiran dibersihkan setelah transaksi berhasil. Aset yang masih direferensikan data lain tetap disimpan. Jika pembersihan penyimpanan gagal, record aset dipertahankan, pengguna mendapat peringatan, dan log mencatat ID aset untuk penanganan pengelola. Notifikasi workflow temuan yang telah dihapus ikut dibersihkan.

Verifikasi menggunakan fixture sintetis pada database pengujian: penolakan permission/konfirmasi/versi usang, pembatasan cakupan, cascade sampai pengembalian BSS, keberlangsungan temuan lain, relasi master yang masih dipakai, dan pembersihan aset. Migration belum dijalankan pada database aplikasi dalam pekerjaan ini.

Penyimpanan permission role memeriksa password pada request simpan yang sama. Saat sesi konfirmasi kedaluwarsa, form menampilkan kesalahan pada kolom password tanpa mengarahkan pengguna ke halaman lain. Menu aksi ditutup sebelum membuka dialog agar fokus input tetap dapat digunakan.
