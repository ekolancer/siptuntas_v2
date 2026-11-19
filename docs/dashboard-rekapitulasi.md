# Dashboard Rekapitulasi

Halaman `/dasbor/rekapitulasi` diakses melalui ikon grafik di sebelah broadcast pada topbar. Halaman membutuhkan login dan menampilkan scope Global untuk seluruh akun aktif. Komponen halaman dan widget menggunakan `resources/js/pages/Dashboard.vue` yang sama dengan dashboard operasional.

## Sumber data

Data statis berada di `config/dashboard_recap.php`, terpisah dari database operasional. Selama data belum siap, `available` tetap `false`: angka ditampilkan sebagai tanda pisah dan widget menampilkan “Data belum tersedia”. Tidak ada filter maupun tautan ke detail laporan operasional.

Saat rekap manual tersedia:

- Isi `as_of` dengan tanggal posisi data yang akan ditampilkan.
- Isi `analytics.totals` dan `analytics.rows` (rekap per tahun).
- Isi `global_analytics.units`, `queues`, dan `ageBuckets` sesuai kontrak props Dashboard.
- Set `available` menjadi `true` setelah angka lengkap dan konsisten. Jangan mengisi data proses/SLA yang tidak tersedia dengan angka nol; tambahkan status ketersediaan per widget jika rekap hanya mencakup sebagian data.
- Jika konfigurasi di-cache, jalankan ulang `php artisan config:cache` sesuai prosedur deployment.

Struktur setiap total/rekap tahunan: `findings`, `recommendations`, `amount` (string desimal), `statuses` dengan key SS/BSS/BTL yang masing-masing berisi `count` dan `amount`. Baris tahunan menambahkan `year`.

Baris unit menambahkan `unit_id`, `unit`, `completed_percent`, dan `unfinished` pada struktur total. `queues` menggunakan key `awaiting_evidence`, `pic_revision`, `awaiting_verification`, `awaiting_validation`, `verifier_revision`. `ageBuckets` berisi objek `name`, `range`, `value`.

## Dataset yang terpasang

Sumber: `Data Rekap Temuan (1).xlsx`. Ringkasan dan enam baris tahunan 2020–2025 menggunakan blok ITTAMA pada sheet `Rekapan Pemantauan Oleh Masing-`, baris 4–10. Grafik unit menggunakan sepuluh subtotal pada sheet `Rekapan Pemantaua TL APIP per U`: baris 14, 29, 39, 50, 61, 70, 80, 89, 98, 110.

Angka uang disimpan sebagai string desimal sesuai nilai tersimpan dalam Excel. Tanda `-`, `Rp -`, dan sel kosong pada subtotal unit diterjemahkan menjadi nol untuk keperluan grafik agregat; bukan data SLA. Nama unit mengikuti sumber, tanpa pemetaan induk Eselon 1. Total ITTAMA tidak dihitung ulang dari subtotal unit. Selisih total dan rincian status Puskris dicatat di halaman. Tanggal posisi data belum diberikan.

Antrean proses dan SLA tidak tersedia: `queues` dan `ageBuckets` bernilai `null` di konfigurasi, lalu controller mengirim array kosong disertai flag ketersediaan `false`. Widget antrean proses dan distribusi sisa waktu disembunyikan khusus di Dashboard Rekapitulasi; dashboard operasional tetap menampilkannya.
