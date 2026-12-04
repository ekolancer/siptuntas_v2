# Dashboard Rekapitulasi

| Metadata   | Nilai                                                                                                                               |
| ---------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| Diperbarui | 2026-11-23                                                                                                                          |
| Status     | Referensi turunan source; isi historis dataset dipertahankan dengan batas validitas                                                 |
| Pemilik    | TBD                                                                                                                                 |
| Terkait    | [Dashboard](./dashboard-design.md), [UI verification historis](./dashboard-ui-verification.md), [Design system](./design-system.md) |

Route `GET /dasbor/rekapitulasi` bernama `dashboard.recap`, dilayani `DashboardRecapController` dan merender komponen `Dashboard` yang sama dengan `/dasbor`. Data dipasok dari `config/dashboard_recap.php`; akses lewat middleware route terautentikasi. Halaman membedakan status data tersedia, sumber, dan tanggal posisi. Route operasional dashboard `/dasbor` memakai `DashboardController` dan bukan data rekap manual.

## Sumber data

Data statis berada di `config/dashboard_recap.php`, terpisah dari database operasional. Selama data belum siap, `available` tetap `false`: angka ditampilkan sebagai tanda pisah dan widget menampilkan “Data belum tersedia”. Tidak ada filter maupun tautan ke detail laporan operasional.

Saat rekap manual tersedia:

- Isi `as_of` dengan tanggal posisi data yang akan ditampilkan.
- Isi `analytics.totals` dan `analytics.rows` (rekap per tahun).
- Isi `global_analytics.units`, `queues`, dan `ageBuckets` sesuai kontrak props Dashboard.
- Set `available` menjadi `true` setelah angka lengkap dan konsisten. Jangan mengisi data proses/SLA yang tidak tersedia dengan angka nol; tambahkan status ketersediaan per widget jika rekap hanya mencakup sebagian data.
- Jika konfigurasi di-cache, jalankan ulang `php artisan config:cache` sesuai prosedur deployment.

Struktur setiap total/rekap tahunan: `findings`, `recommendations`, `amount` (string desimal), `statuses` dengan key SS/BSS/BTL yang masing-masing berisi `count` dan `amount`. Baris tahunan menambahkan `year`.

Baris unit menambahkan `unit_id`, `unit`, `completed_percent`, dan `unfinished` pada struktur total. Di dashboard langsung, persentase selesai dihitung server sebagai jumlah rekomendasi SS dibagi seluruh rekomendasi; `unfinished` adalah seluruh rekomendasi dikurangi SS. Rekap manual menyimpan nilai persentase/unfinished sebagai data input, bukan menghitungnya dari task queue. `queues` operasional memakai key `awaiting_evidence`, `pic_revision`, `awaiting_verification`, `awaiting_validation`, `verifier_revision`; `ageBuckets` memuat `name`, `range`, `value`. Pada data recap saat ini dua properti itu null dan widget terkait disembunyikan; jangan menganggap kosong bermakna nol.

## Dataset yang terpasang

Konfigurasi lokal saat ini mengaktifkan `available`, berisi tanggal posisi `16 November 2026`, totals/rows tahunan dan unit; `queues` serta `ageBuckets` tetap `null` dan ditandai tidak tersedia. Catatan asal berikut adalah metadata historis yang tersimpan dalam dokumentasi terdahulu, bukan file sumber yang dapat diverifikasi ulang dari konfigurasi: `Data Rekap Temuan (1).xlsx`, blok ITTAMA pada sheet `Rekapan Pemantauan Oleh Masing-`, baris 4–10; subtotal unit pada sheet `Rekapan Pemantaua TL APIP per U`, baris 14, 29, 39, 50, 61, 70, 80, 89, 98, 110. Validitas angka dan posisi data tetap harus dikonfirmasi pemilik dataset sebelum dipakai sebagai laporan resmi.

Angka uang disimpan sebagai string desimal sesuai nilai tersimpan dalam Excel. Tanda `-`, `Rp -`, dan sel kosong pada subtotal unit diterjemahkan menjadi nol untuk keperluan grafik agregat; bukan data SLA. Nama unit mengikuti sumber, tanpa pemetaan induk Eselon 1. Total ITTAMA tidak dihitung ulang dari subtotal unit. Selisih total dan rincian status Puskris dicatat di halaman. Tanggal posisi data belum diberikan.

Antrean proses dan distribusi umur/SLA tidak tersedia pada data rekap manual: `queues` dan `ageBuckets` bernilai `null` dalam konfigurasi. Controller memakai array kosong sebagai fallback props, namun `queuesAvailable`/`agesAvailable` tetap `false`; widget yang bergantung data tidak ditampilkan. Dashboard operasional menghitung datanya sendiri dari workflow langsung.
