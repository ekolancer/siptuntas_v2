# Paket Rancangan Pengembangan SIP-TUNTAS

Versi 1.0 | 27 Oktober 2026 | Nama kerja: SIP-TUNTAS, referensi aplikasi lama: SIP-TUNTAS.

Paket ini menggabungkan ringkasan versi 7 dan keputusan tambahan dalam sesi penyusunan. Isinya siap digunakan untuk meninjau kebutuhan serta memulai penguncian rancangan teknis. Aplikasi baru belum dibangun dan kriteria runtime belum diuji.

## Isi dan urutan baca

| Berkas                                                                                 | Isi                                                                                                                                      |
| -------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| [01-spesifikasi-kebutuhan.md](01-spesifikasi-kebutuhan.md)                             | 28 keputusan K, 40 kebutuhan fungsional FR, 8 kebutuhan nonfungsional NFR, register T, dan pemetaan kondisi lama.                        |
| [02-erd-dan-kamus-data.md](02-erd-dan-kamus-data.md)                                   | ERD Mermaid per kelompok, kamus tabel/kolom, hubungan revisi dan nominal, constraint, indeks, serta strategi transaksi.                  |
| [03-matriks-akses-dan-transisi.md](03-matriks-akses-dan-transisi.md)                   | Katalog permission modular, empat scope, mapping role awal, transisi TR-01 sampai TR-14, TOTP, invalidasi, dan akses lintas inspektorat. |
| [04-rencana-implementasi-dan-penerimaan.md](04-rencana-implementasi-dan-penerimaan.md) | Tahap P-0 sampai P-8, kriteria AC-01 sampai AC-45, strategi pengujian, inventaris lama, UAT, dan gerbang kesiapan penggunaan.            |

Versi gabungan `SIP-TUNTAS-rancangan-lengkap-v1.md` memuat isi kelima berkas secara berurutan. Arsip ZIP memuat versi terpisah, versi gabungan, dan salinan ringkasan sumber sebagai referensi. ZIP tidak menyertakan kode, database, kredensial, atau unggahan produksi dari proyek lama.

## Keputusan tambahan yang sudah dimasukkan

- Finalisasi, close, dan reopen merupakan permission mandiri yang dapat dialihkan antarrole melalui UI.
- Mapping awal: Admin finalisasi, Sekretariat close, IRTAMA reopen; Sysadmin teknis berbeda dari Admin bisnis.
- Satu pengguna hanya mempunyai satu assignment cakupan aktif; scope unit diperiksa dan scope inspektorat penanggung jawab berbeda.
- Identitas bisnis laporan memakai sumber, tanggal, dan judul yang dinormalisasi; ID internal tetap.
- TOTP akun baru nonaktif, kewajiban awal nonaktif, dan policy dapat diwajibkan Sysadmin; login berikutnya wajib enroll sebelum masuk aplikasi bila belum aktif.
- Koreksi substantif memerlukan alasan/riwayat dan membatalkan penilaian hanya pada finding terdampak.

## Membaca status keputusan

K = keputusan yang telah disepakati; U = usulan teknis penyusun; T = parameter/rincian terbuka. Usulan teknis tidak dinyatakan sebagai persetujuan tambahan pengguna.

Contoh: satu scope aktif adalah keputusan K. Rancangan satu role pada assignment merupakan U-RBAC-01 dan masih perlu penetapan T-10. Pilihan presisi rupiah, ukuran berkas, durasi retensi, serta environment produksi juga belum ditetapkan.

## Fokus peninjauan pertama

1. Cocokkan register K dengan mandat proses bisnis.
2. Tetapkan T-01/T-06/T-10 yang memengaruhi fondasi akun dan akses, lalu T-02/T-11 sebelum schema temuan dikunci.
3. Tinjau model revisi dan pengakuan nilai pada dokumen 02 bersama transisi pada dokumen 03.
4. Gunakan AC sebagai syarat penerimaan; setiap hasil baru dicatat saat implementasi, bukan dianggap lulus dari keberadaan dokumen.

## Sumber

- `discussion_build.md`, versi 7, terlampir dalam sesi dan disertakan tanpa perubahan di folder `referensi` pada ZIP.
- [Percakapan Re-Create SIP-TUNTAS](https://chatgpt.com/share/6ae0896d-17c8-83ec-bd08-8276cc129892).
- Persetujuan dan koreksi pengguna pada sesi lanjutan ini sampai perintah penyusunan dokumen, 27 Oktober 2026.
- Source `SIP-TUNTAS-app.zip`, dipakai untuk analisis kondisi lama, bukan disertakan sebagai implementasi baru.

Diagram memerlukan penampil Markdown yang mendukung Mermaid. Rancangan ERD ini belum berupa migration SQL siap produksi.
