# Penyempurnaan dashboard

Mode **Operate** · **ENERGY 2 / RHYTHM 2 / MOTION 2**.

Cakupan terbatas pada dashboard `/dasbor`: penyesuaian SaaS premium mengikuti antarmuka yang sudah ada. Dasar implementasi: `Dashboard.vue`, `DashboardStatusWidget.vue`, `DashboardChart.vue`, dan bagian dashboard dalam `panduan-custom-layout.md`.

## Keputusan

- **Toolbar ringkas:** filter tahun audit, sumber, dan unit berada dalam satu panel dengan Terapkan/Reset agar ruang utama tersedia untuk data. Susunan menyesuaikan layar kecil; label tetap terlihat.
- **Ringkasan:** total temuan, total saran, nilai acuan saran keuangan, dan persentase SS berasal dari `analytics.totals` sesuai filter dan cakupan akses. Persentase SS = jumlah SS / total saran; ketika total nol, tampil 0%. Tidak ada angka contoh atau pertumbuhan rekaan.
- **Dua doughnut serasi:** komposisi jumlah saran dan nilai saran memakai susunan, urutan status, serta legenda yang sama. Legenda berupa tombol dengan fokus keyboard dan `aria-pressed`; aktivasi menyorot segmen, aktivasi ulang melepas sorotan. Nilai penuh tersedia dalam legenda nominal.
- **Gerak:** animasi grafik 650 ms membantu membaca perubahan. Preferensi `prefers-reduced-motion` menonaktifkan animasi grafik dan transisi legenda/tabel.
- **Tabel:** angka rata kanan dengan angka tabular; tahun dan label total rata kiri. Kolom tetap dapat digulir dalam wilayah tabel pada layar sempit.

## Sistem visual yang diwarisi

Instrument Sans tetap mengikuti font aplikasi. Panel memakai token tema `--card`, `--background`, `--border`, `--muted`, `--muted-foreground`, `--primary`, dan `--ring`, termasuk tema terang/gelap. Pemetaan status konsisten pada kedua grafik: SS `--chart-2`, BSS `--chart-3`, BTL `--chart-5`; kode dan nama tetap tertulis sehingga warna bukan satu-satunya penanda.

Warna mengodekan status; tipografi membantu pemindaian nominal dan jumlah. Spasi memisahkan filter, ringkasan, grafik, dan tabel. Kartu membatasi pertanyaan yang berbeda: berapa totalnya, bagaimana komposisinya, dan bagaimana rekap per tahunnya. Tidak ada aset dekoratif.

Nilai adalah nilai acuan saran keuangan yang berlaku, bukan pengembalian yang diakui. Saran nonkeuangan masuk jumlah; tanpa keputusan final berlaku dihitung BTL. Tahun audit kosong tampil sebagai “Belum diisi”.

## Bukti verifikasi

Hasil berikut disampaikan koordinator penyempurnaan dashboard:

- Build, pemeriksaan tipe, dan lint lulus.
- Terapkan filter tahun/sumber/unit serta Reset telah diuji.
- Klik dan Enter pada legenda menghasilkan `aria-pressed="true"`.
- Viewport 375 px tidak menimbulkan overflow dokumen.
- Tangkapan layar kedua tema tersimpan di `.impeccable/review`; hasil detector `[]`.

Catatan ini mendokumentasikan bukti tersebut; tidak menyatakan pengujian lain di luar hasil yang tersedia.
