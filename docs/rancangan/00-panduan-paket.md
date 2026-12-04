# SIP-TUNTAS — Paket Dokumentasi Implementasi

> **Jenis dokumen:** Panduan paket rekayasa balik
> **Status:** Diverifikasi terhadap source; belum disetujui pemilik bisnis
> **Pemilik:** TBD
> **Terakhir diperbarui:** 2026-11-23
> **Acuan:** [Spesifikasi](01-spesifikasi-kebutuhan.md), [ERD dan kamus data](02-erd-dan-kamus-data.md), [Akses dan alur](03-matriks-akses-dan-transisi.md), [rancangan lengkap](SIP-TUNTAS-rancangan-lengkap-v1.md)

Dokumen ini mendeskripsikan implementasi yang ada pada repository, bukan rancangan sistem baru yang belum dibangun. Status keberadaan fitur diambil dari route, service, konfigurasi permission, model, dan seluruh riwayat migration sampai 2026-11-23. Ini bukan bukti deployment, isi database produksi, atau persetujuan proses bisnis.

## Mulai membaca

| Dokumen                                                             | Cakupan                                                                                                                                     |
| ------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| [01 — Spesifikasi kebutuhan](01-spesifikasi-kebutuhan.md)           | Kemampuan yang dapat dibuktikan dari implementasi, batas bukti, aktor/fitur, dan hal yang belum dapat disimpulkan sebagai kebutuhan bisnis. |
| [02 — ERD dan kamus data](02-erd-dan-kamus-data.md)                 | Skema akhir hasil urutan migration, tabel aktif, relasi dan constraint. Tabel yang pernah dibuat tetapi kemudian dihapus ditandai historis. |
| [03 — Matriks akses dan transisi](03-matriks-akses-dan-transisi.md) | Route, permission nyata, scope backend, alur per saran, transisi lifecycle laporan.                                                         |
| [Rancangan lengkap](SIP-TUNTAS-rancangan-lengkap-v1.md)             | Dokumen indeks terpadu dengan navigasi ke dokumen otoritatif di atas; isi canonical tidak diduplikasi supaya revisi tetap konsisten.        |

## Batas dan sumber

Source code dan migration adalah acuan. Migration dibaca berurutan, termasuk migration `down()`/penghapusan, lalu dibandingkan dengan service, model, route, serta `config/sip-tuntas/permissions.json`. Skema yang didokumentasikan adalah skema yang dihasilkan migration `up()` secara berurutan; koneksi database aktual tidak diintrospeksi.

Dokumen lama pada paket ini memuat asumsi rancangan yang tidak lagi cocok: satu saran aktif, Verifikator/aktor dan tahap workflow lama, serta modul publikasi/persuratan/diklat yang sudah dihapus. Hal tersebut tidak diperlakukan sebagai fitur aktif. Keterangan perubahan historis disimpan hanya untuk menjelaskan perbedaan migration dan keputusan rancangan terdahulu.

Nama produk, aturan bisnis yang tidak tertulis dalam kode, pemilik, persetujuan, kebijakan operasi/retensi, dan keadaan deployment: **TBD — konfirmasi dengan tim**. Jangan menganggap validasi kode sebagai persetujuan bisnis.

## Perubahan penting dari rancangan historis

- Satu temuan dapat memiliki **1–200 saran aktif**. Keunikan indeks partial lama dihapus migration 2026-11-21.
- Status dan tahap proses dicatat per saran. Tahap yang digunakan termasuk `awaiting_evidence`, `awaiting_verification`, `awaiting_validation`, `pic_revision`, `verifier_revision`, dan `completed`; validasi transisi aktual ada di `FindingWorkflow`.
- Role konfigurasi awal bernama Sysadmin, Admin, PIC, Verifikator, Sekretariat, IRTAMA, Inspektur, dan Unit Kerja. Akses efektif memerlukan assignment, permission dan scope, bukan nama tampilan role.
- Tabel berita, dokumen, persuratan/disposisi, dan diklat dihapus oleh migration. Jangan gunakan katalog lama sebagai daftar fitur aktif.
- History impor temuan lama aktif di schema; tabel ini bukan model workflow aktif dan harus dibaca sebagai provenance data impor.
