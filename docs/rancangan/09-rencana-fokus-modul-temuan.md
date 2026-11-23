# Rencana fokus modul temuan — catatan historis

> **Tanggal pembaruan:** 2026-11-23
> **Status:** Rencana historis diselaraskan dengan aturan workflow dan penghapusan yang ada di source; bukan status deployment/migrasi.
> **Pemilik:** TBD
> **Sumber:** [routes](../../routes/web.php), [workflow](../../app/Services/FindingWorkflow.php), [deletion service](../../app/Services/PermanentDeletionService.php), [migration permission](../../database/migrations/2026_11_06_000002_add_permanent_deletion_permissions.php), [workflow per saran](11-workflow-per-saran.md), [CLI deletion](../cli-bulk-report-deletion.md).

Rencana pemfokusan aplikasi sebelumnya mengeluarkan modul berita/dokumen/persuratan/diklat dan merencanakan penghapusan data terkait. Checklist F-01–F-06 bukan bukti semua langkah operasional, arsip, migration, atau pemulihan telah dilakukan. Jangan mengasumsikan database instalasi kosong atau migration sudah dijalankan.

## Perilaku workflow yang menggantikan rancangan satu-saran

Tiap temuan kini menerima 1–200 rekomendasi aktif. Pengajuan bukti dan review menargetkan saran; setiap lampiran tertaut tepat satu saran. Koreksi atau perubahan bukti/review menginvalidasi hanya hasil terdampak. Temuan tuntas memerlukan SS berlaku bagi seluruh saran aktif; close laporan workflow baru juga memerlukan surat berlaku. Laporan lengkap historis dari import memiliki pengecualian surat. Koreksi identitas laporan membatalkan surat, bukan status penilaian saran. Detail ada di [dokumen 11](11-workflow-per-saran.md).

## Penghapusan modul dan batas data

Jangan menyamakan penghapusan kode/schema konten dengan penghapusan storage bersama. `file_assets` dipakai oleh bukti, surat, dan ekspor; pembersihan file harus melindungi aset yang masih direferensikan. Catatan lama menyebut migration data modul tidak dijalankan dalam pekerjaan terdahulu; status database terkini tidak diverifikasi di sini.

Untuk menghapus laporan uji secara permanen, gunakan hanya [CLI berscope](../cli-bulk-report-deletion.md) pada dataset disposable di `local`/`testing`; preview dahulu, actor dan scope eksplisit, alasan wajib, ketik `HAPUS`. CLI menolak laporan tertutup dan me-rollback seluruh batch jika scope/version berubah. Ini bukan pengganti backup/arsip dan bukan izin menghapus data produksi.

Sebelum operasi pada instalasi berisi data: verifikasi inventaris/arsip dengan pemilik data, checksum dan pemulihan pada database terpisah, cakupan permission, aset bersama, serta rencana rollback. Dokumen ini tidak menyatakan langkah tersebut telah dilakukan.

## Tautan

[Penghapusan permanen](10-penghapusan-permanen.md) · [Workflow per saran](11-workflow-per-saran.md) · [CLI penghapusan laporan](../cli-bulk-report-deletion.md) · [README rancangan](../README.md).
