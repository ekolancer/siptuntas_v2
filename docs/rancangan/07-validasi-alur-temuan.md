# Validasi alur temuan — catatan historis

> **Tanggal pembaruan:** 2026-11-23
> **Status:** Hasil lama hanya histori; tidak ada test terdahulu dijalankan ulang. Perilaku kini diringkas dari source.
> **Pemilik:** TBD
> **Sumber:** [FindingWorkflow](../../app/Services/FindingWorkflow.php), [controllers](../../app/Http/Controllers/FindingController.php), [RecommendationLifecycleTest](../../tests/Feature/RecommendationLifecycleTest.php), [WorkflowSmokeTest](../../tests/Feature/WorkflowSmokeTest.php).

## Source behavior

1. Temuan dapat memiliki 1–200 saran aktif. Workflow bukti, review, finalisasi, return, dan koreksi beroperasi atas saran target; setiap lampiran hanya mengarah ke satu saran.
2. Verifikator menetapkan SS/BSS dan deskripsi per saran. BSS memerlukan arahan; nominal hanya pada keuangan, tidak melebihi acuan, dan SS sama dengan acuan.
3. Admin memutuskan review terkini tanpa input status/nominal terpisah. Jalur return ke PIC mengesahkan BSS dan mencatat return dalam satu transaksi.
4. Perubahan bukti/review/koreksi membatalkan hasil terdampak dan mempertahankan riwayat; saran lain tetap independen.
5. Temuan tuntas bila semua saran aktif SS berlaku. Close perlu semua temuan lengkap; workflow baru juga perlu Pernyataan Tuntas berlaku. Seluruhnya complete dari historical import menjadi pengecualian surat. Reopen mencatat snapshot dan target temuan terdampak.
6. `FindingWorkflow::correctReport()` menginvalidasi surat saja; penilaian/finalisasi saran tetap berlaku.

## Bukti dan batas

Angka tes, perintah, hasil browser, dan migration dalam versi lama bukan hasil tanggal ini. Pembaruan ini hanya membaca source; tidak menjalankan tes, browser, migration, atau deletion. Karena itu tidak membuktikan runtime UI, instalasi DB, concurrency produksi, deployment, UAT, maupun backup/restore. Jalankan tes terkait hanya pada fixture/DB disposable sebelum menerbitkan klaim hasil baru.

## Dokumen terkait

[Flowchart](05-flowchart-temuan-apip.md) · [Rencana historis](06-rencana-perbaikan-alur-temuan.md) · [Satu saran historis](08-single-recommendation.md) · [Workflow per saran](11-workflow-per-saran.md).
