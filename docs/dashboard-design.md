# Dashboard: struktur dan keputusan visual

| Metadata   | Nilai                                                                                                                                |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| Diperbarui | 2026-11-23                                                                                                                           |
| Status     | Referensi turunan source; catatan historis dipertahankan, bukan hasil verifikasi hari ini                                            |
| Pemilik    | TBD                                                                                                                                  |
| Terkait    | [Rekapitulasi](./dashboard-rekapitulasi.md), [Verifikasi historis](./dashboard-ui-verification.md), [Token warna](./color-tokens.md) |

Mode **Operate** · **ENERGY 2 / RHYTHM 2 / MOTION 2** adalah catatan desain historis, bukan kontrak tema aktif.

Cakupan terbatas pada dashboard `/dasbor`: penyesuaian SaaS premium mengikuti antarmuka yang sudah ada. Dasar implementasi: `resources/js/pages/Dashboard.vue`, komponen di `resources/js/components/dashboard/`, dan bagian dashboard dalam `panduan-custom-layout.md`.

## Keputusan

- **Toolbar ringkas:** filter tahun audit, sumber, dan unit berada dalam satu panel dengan Terapkan/Reset agar ruang utama tersedia untuk data. Susunan menyesuaikan layar kecil; label tetap terlihat.
- **Ringkasan:** total temuan, total saran, nilai acuan saran keuangan, dan persentase SS berasal dari `analytics.totals` sesuai filter dan cakupan akses. Persentase SS = jumlah SS / total saran; ketika total nol, tampil 0%. Tidak ada angka contoh atau pertumbuhan rekaan.
- **Grafik sesuai scope:** halaman memakai komponen status, unit, Eselon, PIC, antrean, dan umur rekomendasi sesuai props serta scope. Jangan menganggap dua doughnut sebagai satu-satunya atau selalu tampil; periksa kondisi render tiap widget sebelum mengubah layout. Interaksi legenda/segmen mengikuti implementasi komponen yang dipakai.
- **Gerak:** animasi grafik 650 ms membantu membaca perubahan. Preferensi `prefers-reduced-motion` menonaktifkan animasi grafik dan transisi legenda/tabel.
- **Tabel:** angka rata kanan dengan angka tabular; tahun dan label total rata kiri. Kolom tetap dapat digulir dalam wilayah tabel pada layar sempit.

## Kontrak implementation saat ini

Dashboard operasional dan rekapitulasi berbagi `resources/js/pages/Dashboard.vue`, tetapi memakai data/controller berbeda. Dashboard operasional menerima filter tahun, sumber dan unit (route GET `/dasbor`); rekap manual berstatus `recap` dan menampilkan metadata sumber/tanggal posisi, tanpa filter operasional. Komponen khusus dashboard berada di `resources/js/components/dashboard/`, mencakup `DashboardStatusWidget`, `DashboardQueueChart`, `DashboardAgeChart`, `DashboardUnitChart`, `DashboardEselonOverview`, `DashboardPicOverview` dan `DashboardChart`. Kontrol bersama seperti `ActionButton` berada di `resources/js/components/shared/`; widget terlihat bergantung scope dan ketersediaan data, bukan selalu dua doughnut.

Token warna aktif ditetapkan `resources/css/tokens.css`; `resources/css/report-workspace.css` membatasi style kelompok laporan, bukan tema dashboard. Aplikasi memakai tema terang global. Pemetaan grafik harus dibaca dari token dan props saat ini, bukan mengasumsikan tema gelap atau pemetaan tetap SS/BSS/BTL lintas widget.

Warna mengodekan status; tipografi membantu pemindaian nominal dan jumlah. Spasi memisahkan filter, ringkasan, grafik, dan tabel. Kartu membatasi pertanyaan yang berbeda: berapa totalnya, bagaimana komposisinya, dan bagaimana rekap per tahunnya. Tidak ada aset dekoratif.

Nilai adalah nilai acuan saran keuangan yang berlaku, bukan pengembalian yang diakui. Saran nonkeuangan masuk jumlah; tanpa keputusan final berlaku dihitung BTL. Tahun audit kosong tampil sebagai “Belum diisi”.

## Catatan verifikasi historis

Hasil berikut disampaikan koordinator penyempurnaan dashboard pada saat pengerjaan terdahulu; browser checks **not run** pada pembaruan dokumentasi ini:

- Build, pemeriksaan tipe, dan lint lulus.
- Terapkan filter tahun/sumber/unit serta Reset telah diuji.
- Klik dan Enter pada legenda menghasilkan `aria-pressed="true"`.
- Viewport 375 px tidak menimbulkan overflow dokumen.
- Tangkapan layar kedua tema tersimpan di `.impeccable/review`; hasil detector `[]`.

Catatan ini mendokumentasikan bukti tersebut; tidak menyatakan pengujian lain di luar hasil yang tersedia.
