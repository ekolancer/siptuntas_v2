# Workflow mandiri per saran

> **Tanggal pembaruan:** 2026-11-23
> **Status:** Ringkasan source-derived; tidak mengklaim tes runtime dijalankan pada tanggal ini.
> **Pemilik:** TBD
> **Sumber:** [FindingWorkflow](../../app/Services/FindingWorkflow.php), [FindingController](../../app/Http/Controllers/FindingController.php), [ReportController](../../app/Http/Controllers/ReportController.php), [RecommendationLifecycleTest](../../tests/Feature/RecommendationLifecycleTest.php), [WorkflowSmokeTest](../../tests/Feature/WorkflowSmokeTest.php), [historical import](../../app/Http/Controllers/HistoricalFindingImportController.php).

## Aturan dan status

Satu laporan dapat berisi banyak temuan. Tiap temuan memiliki **1–200 saran aktif**. Setiap saran menjalani bukti, verifikasi, pengembalian, dan persetujuan secara terpisah.

| Tingkat | Status / kondisi                       | Ketentuan                                                                                                                                                                                                   |
| ------- | -------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Saran   | BTL, BSS, SS                           | Status bisnis mengikuti finalisasi yang masih berlaku pada versi saran.                                                                                                                                     |
| Temuan  | Belum tuntas / tuntas                  | Tuntas hanya bila semua saran aktif SS berlaku.                                                                                                                                                             |
| Progres | Belum ada SS / parsial / seluruhnya SS | Parsial adalah sebagian saran SS; BSS bukan status progres.                                                                                                                                                 |
| Laporan | Terbuka / ditutup                      | Close memerlukan semua temuan lengkap. Workflow baru juga memerlukan Pernyataan Tuntas berlaku; laporan yang sepenuhnya lengkap historis dari import dikecualikan dari assertion surat di `changeReport()`. |

Persentase, jika disajikan, menghitung jumlah saran SS. Nominal total merangkum nilai acuan saran keuangan aktif; saran nonkeuangan tidak memiliki nominal.

## Alur tiap saran

PIC mengajukan bukti untuk saran terpilih; submission mewajibkan bukti dukung per saran, dan satu lampiran hanya boleh terkait tepat satu saran. Verifikator memberi SS/BSS, deskripsi, nominal bila keuangan, serta arahan wajib untuk BSS. SS keuangan harus memenuhi acuan; nilai review tidak boleh melebihinya. Admin memutuskan review terkini: menyetujui tanpa mengirim status/nilai terpisah, mengembalikan ke Verifikator, atau menyetujui BSS dan mengembalikan ke PIC. Jalur BSS mengikat persetujuan serta return dalam transaksi. Target lintas temuan atau data stale ditolak.

Pengajuan bukti baru membatalkan penilaian/persetujuan saran yang terdampak. Koreksi substansi saran menaikkan versi dan menyimpan riwayat; perubahan urutan saja tidak menandai perubahan substansi. Menambah saran memulai saran itu dari BTL; saran lain tetap berlaku. Pengarsipan saran mensyaratkan alasan/audit dan paling sedikit satu saran aktif tetap ada. Laporan tertutup menolak mutasi; buka kembali lebih dahulu.

## Lifecycle laporan, koreksi, dan sejarah

Close memerlukan laporan berisi temuan aktif dan setiap temuan lengkap. Untuk data workflow kini, `CompletionStatementService::assertCurrent()` juga memastikan surat berlaku. Reopen mensyaratkan daftar temuan terdampak valid; hanya temuan yang dipilih yang mendapat lock-version increment dan penilaian terdampak ditangani sesuai alur. Snapshot dan lifecycle event dicatat.

`FindingWorkflow::correctReport()` mengubah identitas laporan di dalam transaksi setelah memeriksa duplikasi. Koreksi **menginvalidasi Pernyataan Tuntas saja**; tidak membatalkan review/finalisasi saran. Pengalihan unit sendiri mempertahankan penilaian/surat sesuai source lifecycle.

Pengecualian histori: `isHistoricallyComplete()` mengenali kondisi SS tertentu dari historical import, dan close tidak mewajibkan surat bila semua temuan sepenuhnya historis lengkap. Jangan menerapkan pengecualian ini pada workflow baru.

## Data, verifikasi, dan batas

Migration `2026_11_21_000001_allow_multiple_active_recommendations` menghapus unique index lama satu-saran; `FindingWorkflow` dan validasi controller membatasi 1–200. Migration `2026_11_21_000002_add_recommendation_workflow_state` menginisialisasi state dalam batch. Pembacaan source tidak membuktikan migration telah dijalankan pada database mana pun. Tes yang relevan tercantum pada tautan di atas, tetapi tidak dijalankan dalam pembaruan dokumen ini.

## Tautan

[Flowchart](05-flowchart-temuan-apip.md) · [Catatan satu-saran historis](08-single-recommendation.md) · [Validasi historis](07-validasi-alur-temuan.md) · [Penghapusan permanen](10-penghapusan-permanen.md) · [CLI deletion](../cli-bulk-report-deletion.md).
