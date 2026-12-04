# Kontrak tanggal, waktu, dan SLA

Zona bisnis SIP-TUNTAS adalah `Asia/Jakarta` (WIB), terlepas dari zona perangkat pengguna.

| Data               | Kontrak                                                                                                          |
| ------------------ | ---------------------------------------------------------------------------------------------------------------- |
| Timestamp kejadian | Respons halaman/API memakai ISO 8601 UTC dengan `Z`. UI memakai formatter WIB bersama dan menampilkan label WIB. |
| Tanggal kalender   | `YYYY-MM-DD`, tanpa konversi zona waktu. Termasuk tanggal laporan, tanggal surat, hasil eksternal, dan cutoff.   |
| Tahun audit        | Angka tahun, bukan timestamp.                                                                                    |
| SLA                | Dihitung backend dengan hari kalender WIB. Frontend tidak menghitung ulang kategori atau sisa hari.              |

## Penyimpanan dan kompatibilitas

Kolom domain utama PostgreSQL menggunakan `timestamp with time zone`, yang menyimpan instant secara internal. Zona sesi koneksi disamakan dengan `APP_TIMEZONE` (default `Asia/Jakarta`), sehingga binding timestamp lama yang tidak memiliki offset tidak tergantung zona default server database. Respons dinormalisasi menjadi UTC oleh `App\Support\DateTime::payload()`.

Sebagian kolom lama, termasuk `users.created_at` dan notifikasi, masih berupa `timestamp without time zone`. Nilainya dipertahankan dan diinterpretasikan dengan timezone aplikasi yang digunakan saat penulisan. Jangan mengganti `APP_TIMEZONE` menjadi UTC atau menggeser data lama secara massal tanpa verifikasi asal nilainya. Perubahan ini tidak mengubah timestamp tersimpan atau tipe kolom lama. Normalisasi penuh kolom lama ke UTC memerlukan migrasi tersendiri dengan bukti timezone sumber.

`DateTime::payload()` memproses atribut timestamp (`*_at`, `at`, `time`, `datetime`) pada batas respons. Tanggal kalender, termasuk `finished_at` historis yang hanya memiliki ketelitian tanggal, tidak diubah menjadi jam kejadian.

## Tampilan dan input

Gunakan `resources/js/lib/dateTime.ts`:

- `formatCalendarDate()` untuk tanggal kalender.
- `formatInstant()` untuk timestamp lengkap berlabel WIB.
- `formatInstantPart()` untuk susunan tanggal/jam terpisah yang sudah menyediakan label WIB.
- `wibDateKey()` dan `wibDayOffset()` untuk hari ini, kemarin, serta pengelompokan notifikasi.
- `wibDateTimeInput()` untuk menampilkan timestamp sebagai input waktu WIB.

Fallback timestamp tanpa offset hanya untuk kompatibilitas respons lama dan diperlakukan sebagai WIB. Respons baru wajib menyertakan offset. Nilai kosong ditampilkan sebagai “Belum tersedia”, nilai invalid sebagai “Tanggal tidak valid”. Kalender menghitung tanggal melalui UTC agar operasi kalender tidak bergantung DST perangkat; tombol Hari ini memakai hari WIB.

## Aturan SLA

`RecommendationPicSla` menjadi sumber kategori, jumlah hari, sisa hari, hari keterlambatan, dan status selesai/dijeda. Dashboard, detail temuan, pengingat, dan notifikasi memakai hasil yang sama.

Hari aktif dihitung inklusif dan tanggal yang berulang tidak dihitung dua kali. Pengajuan menjeda hari PIC, pengembalian melanjutkannya, dan SS dengan keputusan yang berlaku menghentikannya. Event pada hari setelah tanggal evaluasi tidak ikut dihitung. Batas kueri memakai awal hari berikutnya secara eksklusif agar pecahan detik pada akhir hari tetap tercakup.

Cutoff historis 16 November 2026 berlaku sampai akhir tanggal tersebut di WIB. SS historis selesai berdasarkan tanggal itu, tanpa jam persetujuan atau keputusan baru yang direkayasa. BSS/BTL historis tetap lewat SLA menurut kebijakan impor; jumlah hari sejak cutoff bukan pengganti durasi penyelesaian lama yang tidak diketahui. Data tersebut tidak mendapat pengingat “sisa 3 hari”.

## Verifikasi

- `npm run test:dates` (juga dijalankan oleh `composer ci:check`): hasil stabil pada UTC, WIB, Los Angeles, dan UTC+14, termasuk tanggal invalid dan pergantian tahun.
- `php artisan test --compact --filter='DateTimeContractTest|RecommendationSlaTest|HistoricalFindingImportTest'`: serialisasi, cutoff, acuan waktu UTC/WIB, event masa depan, batas SLA yang dikonfigurasi, dan status historis.

Pemeriksaan read-only database mengonfirmasi tipe kolom domain dan tanggal kalender; bukan bukti bahwa semua timestamp lama memiliki asal timezone yang sama.
