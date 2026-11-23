# SIP-TUNTAS — Rancangan Lengkap (Dokumentasi Implementasi)

> **Jenis dokumen:** Indeks terpadu implementasi
> **Status:** Diverifikasi terhadap source; belum disetujui pemilik bisnis
> **Pemilik:** TBD
> **Terakhir diperbarui:** 2026-11-23
> **Dokumen canonical:** [Panduan paket](00-panduan-paket.md), [Spesifikasi](01-spesifikasi-kebutuhan.md), [ERD/kamus data](02-erd-dan-kamus-data.md), [Matriks akses/transisi](03-matriks-akses-dan-transisi.md)

## Tujuan dan batas

Berkas ini menggantikan bundel rancangan historis yang menggambarkan banyak asumsi pra-implementasi. Source repository dan migration berurutan menjadi bukti; konten dokumen lama tidak otomatis dianggap benar. Materi terverifikasi dipelihara pada tiga dokumen canonical yang ditautkan di atas, bukan disalin menjadi salinan kedua yang mudah kedaluwarsa.

`v1` adalah nama berkas historis dan bukan nomor versi produk atau klaim persetujuan. Dokumen ini merangkum perubahan penting dan memberikan navigasi seluruh paket.

## Peta dokumen

1. [Spesifikasi kebutuhan](01-spesifikasi-kebutuhan.md) — fitur yang terbukti ada, kemampuan per area, prasyarat dan keterbatasan bukti.
2. [ERD dan kamus data](02-erd-dan-kamus-data.md) — skema hasil migration akhir, kolom, relasi, constraint, dan tabel historis yang dihapus.
3. [Matriks akses dan transisi](03-matriks-akses-dan-transisi.md) — permission terdaftar, assignment/scope, route, workflow aktual.
4. [Panduan paket](00-panduan-paket.md) — urutan baca, status, dan perubahan dari materi historis.

## Koreksi terhadap versi historis

- Workflow saat ini per **saran**. Temuan menyimpan beberapa saran aktif (batas 1–200), setiap saran memiliki state dan pointer pengajuan/review/finalisasi masing-masing. Gagasan “tepat satu saran aktif per temuan” sudah tidak berlaku.
- Status UI/proses tidak identik dengan status bisnis. Pemeriksaan per saran dan agregasi temuan dilakukan pada `FindingWorkflow`; jangan memakai tabel transisi historis sebagai kontrak endpoint.
- `news_articles`, `documents`, `correspondence_items`, `correspondence_dispositions`, dan `employee_trainings` dibuat pada migration awal namun di-drop oleh migration berikutnya; tidak ada pada skema akhir hasil migration. `finding_returns` dibuat pada migration workflow dan masih aktif pada schema akhir.
- `completion_statements` dan `historical_import_*` adalah tabel aktif dalam skema migration akhir. `finalization_items` menyimpan snapshot SLA PIC. `audit_reports` dan `findings` memiliki `public_id` wajib unik.
- Katalog kebutuhan, integrasi, metrik layanan, dan konfigurasi produksi yang tidak dapat dibuktikan oleh source tetap **TBD — konfirmasi dengan tim**.

## Batas verifikasi

Ditinjau pada 2026-11-23. Pembacaan ini tidak menjalankan migration terhadap database produksi, tidak membuktikan tabel aktual (termasuk drift), tidak menguji layanan eksternal atau deployment, dan tidak mengesahkan perilaku sebagai kebutuhan yang disetujui. Lihat bukti source dan catatan validasi di dokumen canonical.
