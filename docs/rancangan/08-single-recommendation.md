# Satu rekomendasi aktif per temuan — riwayat

> **Tanggal pembaruan:** 2026-11-23
> **Status:** Aturan ini sudah digantikan workflow multi-saran mandiri. Hasil lama bukan bukti validasi terbaru.
> **Pemilik:** TBD
> **Sumber:** [migration yang melepas unique index](../../database/migrations/2026_11_21_000001_allow_multiple_active_recommendations.php), [migration workflow state](../../database/migrations/2026_11_21_000002_add_recommendation_workflow_state.php), [FindingWorkflow](../../app/Services/FindingWorkflow.php), [controller](../../app/Http/Controllers/ReportController.php), [tes lifecycle](../../tests/Feature/RecommendationLifecycleTest.php).

## Perubahan aturan

Dokumen 08 sebelumnya menetapkan tepat satu rekomendasi aktif per temuan dan mencatat migration/index `recommendations_one_active_per_finding`. Aturan itu tidak lagi berlaku: migration 2026-11-21-000001 menghapus unique index tersebut; source saat ini mengizinkan 1 sampai 200 rekomendasi aktif pada satu temuan. Tiap saran menjalani workflow independen. Jangan jalankan prosedur lama untuk mengarsipkan/menyatukan rekomendasi aktif.

Laporan tetap dapat memiliki banyak temuan. Temuan dianggap tuntas ketika semua rekomendasi aktifnya memiliki SS berlaku. Pengajuan, review, persetujuan, koreksi, pengembalian dan invalidasi menargetkan saran; status saran lain tidak otomatis berubah. Lihat [workflow saat ini](11-workflow-per-saran.md).

## Catatan historis yang tetap berguna

Versi lama menjelaskan alasan pembuatan partial unique index, pemeriksaan data sebelum penerapan, serta hasil tes pada waktu itu. Catatan tersebut tidak membuktikan migration/index masih berlaku, migration dijalankan ulang, ataupun tes lulus pada 2026-11-23. Rincian historis tidak dipakai sebagai arahan operasi.

## Tautan

[Flowchart](05-flowchart-temuan-apip.md) · [Rencana terdahulu](06-rencana-perbaikan-alur-temuan.md) · [Validasi historis](07-validasi-alur-temuan.md) · [Workflow per saran](11-workflow-per-saran.md).
