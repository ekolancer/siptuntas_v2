# Dokumentasi SIP-TUNTAS

| Metadata            | Keterangan                                                                   |
| ------------------- | ---------------------------------------------------------------------------- |
| Jenis dokumen       | Portal dokumentasi                                                           |
| Status              | Referensi implementasi, bukan persetujuan bisnis atau sertifikasi produksi   |
| Pemilik             | [TBD: penanggung jawab dokumentasi]                                          |
| Terakhir diperbarui | 23 November 2026                                                             |
| Dokumen terkait     | [README proyek](../README.md), [Indeks bisnis dan data](rancangan/README.md) |

Dokumen diselaraskan dengan sumber implementasi. Nama berkas bertanggal atau bernama rancangan lama dipertahankan agar tautan tetap bekerja; isinya kini menjelaskan kondisi saat ini, bukan bukti bahwa pemeriksaan lama dijalankan ulang. Hasil pengujian berlaku hanya untuk perintah, waktu, dan lingkungan yang disebutkan.

## Mulai dari sini

1. Baca [panduan proyek](../README.md) untuk instalasi dan cakupan aplikasi.
2. Pelajari [flowchart bisnis](rancangan/05-flowchart-temuan-apip.md), lalu [workflow per saran](rancangan/11-workflow-per-saran.md).
3. Untuk pengembangan, buka [skema dan kamus data](rancangan/02-erd-dan-kamus-data.md), [akses dan transisi](rancangan/03-matriks-akses-dan-transisi.md), serta [peta halaman](panduan-custom-layout.md).
4. Untuk operasi, ikuti [deployment](deployment-dev.md), [penghapusan permanen](rancangan/10-penghapusan-permanen.md), dan [CLI penghapusan laporan](cli-bulk-report-deletion.md).

## Bisnis, kebutuhan, dan data

- [Indeks lengkap](rancangan/README.md): kebutuhan, skema, akses, proses, penerimaan, dan batas validasi.

## Antarmuka dan dashboard

- [Design system](design-system.md): komponen dan konvensi tampilan.
- [Token warna](color-tokens.md): sumber warna dan pemeriksaan konsistensi.
- [Peta custom layout](panduan-custom-layout.md): route, halaman, dan komponen.
- [Desain dashboard](dashboard-design.md): struktur dan sumber data.
- [Rekapitulasi dashboard](dashboard-rekapitulasi.md): filter, agregasi, dan nilai.
- [Verifikasi dashboard](dashboard-ui-verification.md): pemeriksaan tersedia dan batas bukti.
- [Ruang kerja laporan](redesign-laporan.md): implementasi laporan, temuan, dan saran.
- [Ruang kerja aplikasi](redesign-workspace.md): pola layout dan kontrol.

## Operasi dan pemeriksaan

- [Rencana pemeriksaan dan optimasi keamanan](security-check-plan.md): minimum requirement, skenario verifikasi, roadmap P0–P3, dan kriteria rilis; bukan hasil audit.
- [Deployment server dev](deployment-dev.md): instalasi, worker, scheduler, dan pembaruan.
- [Worker Supervisor dan cron produksi](../deploy/README.md): konfigurasi, instalasi, rotasi log dan verifikasi untuk `/var/www/html/siptuntas_v2`.
- [Nginx produksi sip-tuntas.bnpb.go.id](../deploy/nginx/README.md): virtual host HTTPS, PHP-FPM, batas unggahan dan aktivasi.
- [CLI penghapusan laporan](cli-bulk-report-deletion.md): scope, pratinjau, dan konfirmasi.
- [Tinjauan optimasi](audits/optimization-report.md): bukti sumber dan pekerjaan verifikasi lanjutan.
- [Tinjauan antarmuka](audits/2026-11-04-ui-audit.md): kondisi kode dan pemeriksaan visual yang masih diperlukan.
- [Status verifikasi](archive/verification-status-2026-10-28.md): cakupan pengujian dan batas kesimpulan.
- [Kontrak tanggal, waktu, dan SLA](date-time-contract.md)

- [Penuntasan 24 tes yang dilewati](audits/skipped-tests-2026-12-04.md)
