# Penghapusan permanen

> **Tanggal pembaruan:** 2026-11-23
> **Status:** Ringkasan diturunkan dari source. Bukan hasil tes terkini atau izin menghapus data.
> **Pemilik:** TBD
> **Sumber:** [PermanentDeletionService](../../app/Services/PermanentDeletionService.php), [controller temuan](../../app/Http/Controllers/FindingController.php), [controller laporan](../../app/Http/Controllers/ReportController.php), [test deletion](../../tests/Feature/PermanentDeletionTest.php), [CLI bulk deletion](../cli-bulk-report-deletion.md).

## Penghapusan melalui aplikasi

Permission terpisah `reports.delete` dan `findings.delete` melindungi aksi terkait; backend tetap mengecek assignment, scope, versi terkini, dan lifecycle laporan. Endpoint meminta konfirmasi literal `HAPUS`, alasan 5–2000 karakter, serta `lock_version` terkini. Alasan tindakan tercatat pada audit. Kegagalan otorisasi/validasi/relasi menolak perubahan.

- **Laporan:** penghapusan transaksional mencakup temuan dan turunan workflow, submission/lampiran, rekomendasi/riwayat, review, finalisasi, import mapping yang terkait, lifecycle statements/events. Batch/metadata provenance import tetap disimpan. Laporan tertutup harus dibuka kembali melalui alur normal terlebih dahulu.
- **Temuan:** menghapus hanya temuan dan turunannya; laporan dan temuan lain tetap. Surat Pernyataan Tuntas laporan diinvalidasi. Laporan tertutup menolak penghapusan.
- **Aset:** pembersihan dijadwalkan setelah transaksi commit. Aset yang masih direferensikan/shared dilindungi `UnusedAssetCleanup`; kegagalan storage dapat menyisakan file untuk tindak lanjut operator. Penghapusan record database tidak menjamin penghapusan fisik berhasil.
- **Audit:** event penghapusan dipertahankan. Tidak ada purge audit yang dilakukan oleh layanan ini.

## CLI penghapusan laporan secara massal

Gunakan [panduan CLI](../cli-bulk-report-deletion.md) untuk argumen/scope. Preview adalah default. Eksekusi hanya pada `local` atau `testing`, wajib actor dengan `reports.delete`, satu atau lebih filter eksplisit, alasan, `--execute`, dan input interaktif tepat `HAPUS`. Filter digabung sebagai intersection. Scope unit hanya mencakup laporan yang seluruh temuan aktifnya berada pada unit persis itu; laporan lintas unit dikecualikan. Laporan tak terjangkau menolak seluruh pilihan. Laporan tertutup harus di-reopen dulu.

Saat eksekusi, layanan mengunci dan membandingkan target, versi, snapshot data, scope, serta akses dengan preview. Perubahan scope/data/izin atau kegagalan mengembalikan seluruh batch, termasuk audit transaksi. Audit sukses berisi actor eksplisit, reason, authority snapshot. Proteksi aset dan batas lock mengikuti implementasi; tes SQLite bukan bukti concurrency database produksi.

## Keselamatan operasional

Tidak menjalankan deletion untuk validasi dokumentasi ini. Jangan mengubah `APP_ENV` untuk melewati batas lingkungan, jangan gunakan `--no-interaction` sebagai konfirmasi, dan jangan menjalankan pada data utama/produksi. Gunakan fixture database disposable, tinjau preview dari invocation eksekusi, backup dataset yang memang diizinkan, dan verifikasi audit serta aset setelahnya. Test source menyediakan skenario penolakan permission/konfirmasi/version, scope, laporan tertutup, preview drift, dan rollback; test tidak dijalankan ulang pada pembaruan ini.
