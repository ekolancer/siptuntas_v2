# Rencana implementasi dan penerimaan

> **Tanggal pembaruan:** 2026-11-23
> **Status:** Rancangan historis diselaraskan dari source terkini; bukan jadwal atau laporan test.
> **Pemilik:** TBD
> **Sumber:** [FindingWorkflow](../../app/Services/FindingWorkflow.php), [FindingController](../../app/Http/Controllers/FindingController.php), [ReportController](../../app/Http/Controllers/ReportController.php), [workflow per saran](11-workflow-per-saran.md).

## Arah implementasi saat ini

Setiap temuan mempunyai 1–200 saran aktif; tiap saran menjalani bukti, review, persetujuan, koreksi, dan pengembalian secara mandiri. Temuan tuntas bila semua saran aktif memiliki SS berlaku. Close laporan workflow baru memerlukan semua temuan tuntas serta Pernyataan Tuntas berlaku. Laporan yang sepenuhnya lengkap berdasarkan historical import memiliki pengecualian surat. Koreksi identitas laporan menginvalidasi surat saja, bukan penilaian saran.

Rencana tahap P-0–P-8 dan acceptance criteria AC-01–AC-45 dalam versi terdahulu adalah daftar kebutuhan historis, bukan backlog terkini atau bukti penerimaan. Gunakan ulang hanya setelah menurunkan ulang kriteria terhadap perilaku source di atas, scope/permission, audit, versi, dan hasil uji aktual.

## Prinsip penerimaan

- Bedakan kebutuhan, hasil pembacaan source, dan hasil runtime test.
- Jangan mengklaim migration, deployment, UAT, concurrency produksi, atau backup/restore tanpa hasil nyata bertanggal.
- Buktikan nominal eksak, data stale, scope backend, semua jalur return, invalidasi per saran, close/reopen, serta pengecualian laporan historis.
- Gunakan fixture sintetis dan DB disposable untuk pemeriksaan destruktif.
- Sinkronkan dokumen dengan source; jangan mengubah [flowchart](05-flowchart-temuan-apip.md) dalam pembaruan ini.

## Dokumen terkait

[Rencana alur historis](06-rencana-perbaikan-alur-temuan.md) · [Validasi historis](07-validasi-alur-temuan.md) · [Aturan satu-saran historis](08-single-recommendation.md) · [Fokus modul historis](09-rencana-fokus-modul-temuan.md) · [Penghapusan permanen](10-penghapusan-permanen.md) · [Workflow per saran](11-workflow-per-saran.md).
