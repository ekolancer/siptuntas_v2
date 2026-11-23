# Rencana perbaikan alur temuan — catatan historis

> **Tanggal pembaruan:** 2026-11-23
> **Status:** Rencana v2 digantikan workflow per saran; rangkuman ini source-derived, bukan test report.
> **Pemilik:** TBD
> **Sumber:** [FindingWorkflow](../../app/Services/FindingWorkflow.php), [FindingController](../../app/Http/Controllers/FindingController.php), [ReportController](../../app/Http/Controllers/ReportController.php), [workflow tests](../../tests/Feature/WorkflowSmokeTest.php).

Rancangan terdahulu menetapkan satu rekomendasi aktif per temuan. Aturan tersebut diganti: source mengizinkan 1–200 saran aktif dan menangani tiap saran mandiri. Checklist T-01–T-08 dan AP-01–AP-16 dalam versi historis bukan backlog aktual atau bukti pekerjaan selesai.

## Perilaku implementasi yang menjadi acuan

- PIC mengajukan bukti untuk saran terpilih. Setiap submission item wajib punya dukungan; satu lampiran tertaut ke tepat satu saran.
- Verifikator memberi status SS/BSS, deskripsi, nominal hanya untuk keuangan, dan arahan wajib untuk BSS. Nilai dibatasi acuan; SS keuangan wajib memenuhi seluruh acuan.
- Admin mengesahkan review terkini tanpa input status/nilai kedua, atau mengembalikan ke Verifikator. Persetujuan BSS dan return PIC dilakukan bersama; PIC perlu mengirim bukti baru sebelum verifikasi ulang.
- Koreksi/revisi memengaruhi saran yang ditargetkan; riwayat tetap ada dan proses saran lain tidak otomatis batal.
- Temuan lengkap bila seluruh saran aktif SS berlaku. Close workflow baru perlu surat berlaku; laporan seluruhnya lengkap historis dari import dikecualikan. Reopen mencatat snapshot dan hanya menargetkan temuan yang dipilih.
- `FindingWorkflow::correctReport()` memperbarui identitas/versi laporan dan menginvalidasi surat Pernyataan Tuntas. Ia tidak menginvalidasi status/finalisasi saran.

## Batas dokumentasi

Hasil tes dan migration yang disebut pada versi lama adalah bukti historis saat dicatat; tidak dijalankan ulang untuk pembaruan ini. Tidak ada klaim UAT, migrasi produksi, pemulihan, atau test runtime terkini. Perubahan selanjutnya perlu menilai controller/service, permission/scope, transaksi/lock, UI/ekspor, dan tes terkait.

## Dokumen terkait

[Flowchart](05-flowchart-temuan-apip.md) · [Validasi historis](07-validasi-alur-temuan.md) · [Satu saran historis](08-single-recommendation.md) · [Workflow per saran](11-workflow-per-saran.md) · [CLI penghapusan](../cli-bulk-report-deletion.md).
