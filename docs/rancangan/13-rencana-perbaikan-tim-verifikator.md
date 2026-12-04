# Rencana perbaikan hasil review Tim Verifikator

Tanggal: 2 Desember 2026. Status: implementasi F1–F6 selesai; smoke test browser belum terverifikasi.

Referensi: [laporan review](../../Optimization_Report.md), [rencana akun mandiri dan tim](12-rencana-tim-verifikator.md).

## Tujuan dan batas penerimaan

Selesaikan F1–F6 dari review. Akun baru dapat diberi role Verifikator, dimasukkan ke tim, dan memeriksa laporan dalam cakupan timnya. Seluruh jalur akses menggunakan aturan kewenangan yang sama. Catatan pelaksanaan dan bukti validasi ada di bagian akhir dokumen.

## Tahap 1 — Pulihkan alur penugasan awal (F1, P1)

- Pada `AdministrationController::assignAccess`, izinkan role auditor dengan scope `verifier_team` dan unit kosong meskipun belum mempunyai tim.
- Tetap tolak scope global, inspektorat, dan scope unit langsung untuk role tersebut.
- Pada form akses akun, otomatis pilih scope Tim Verifikator saat role dipilih; kosongkan unit lama. Tampilkan role tersimpan dan informasi “Belum memiliki cakupan tim aktif” bila belum ada penugasan sah.
- Form anggota tim menerima akun aktif dengan role Verifikator aktif yang berlaku, termasuk akun yang belum mempunyai tim. Pisahkan keberadaan role dari hak membaca laporan.
- Pertahankan penolakan akses laporan bagi akun tanpa tim aktif/unit aktif, akun nonaktif, role nonaktif, dan assignment yang dicabut atau belum berlaku.

Kriteria penerimaan: urutan buat akun → beri role Verifikator → login dengan cakupan kosong → masukkan tim → akses laporan berwenang berjalan melalui endpoint resmi. Tidak memerlukan manipulasi database.

## Tahap 2 — Samakan resolver kewenangan (F2, P2)

- Satukan validasi akun, role, assignment, jenis scope, tim, dan unit pada `AccessService`; gunakan aturan yang sama untuk akses interaktif dan pemilihan penerima batch.
- Tolak auditor dengan scope selain `verifier_team` pada kedua jalur, termasuk data legacy yang masih tersimpan.
- Gunakan unit laporan sebagai dasar scope tim untuk daftar/detail, temuan, review, bukti, surat, pencarian, dashboard, ekspor, dan notifikasi.
- Periksa ulang kewenangan ketika menyimpan tindakan, menjalankan job, dan mengunduh hasilnya. Identifikasi kebutuhan penguncian tim/anggota/unit saat penyimpanan agar pencabutan akses dan review mempunyai urutan transaksi yang konsisten.
- Jangan menyimpan cache kewenangan lintas request/job tanpa mekanisme invalidasi yang teruji.

Kriteria penerimaan: input kewenangan yang sama menghasilkan himpunan laporan/temuan yang sama pada query interaktif dan batch. Assignment auditor global/inspektorat lama tidak menghasilkan data atau notifikasi.

## Tahap 3 — Batasi query scope batch (F4, P2)

Dilakukan setelah resolver tahap 2 ditetapkan.

- Muat assignment, role, permission, anggota, tim, unit eksplisit dan anak Eselon II untuk seluruh akun pada satu batch.
- Bentuk peta cakupan akun sekali per batch; pemeriksaan tiap temuan memakai peta tersebut, tanpa query pada setiap pasangan akun–temuan.
- Pertahankan batas ukuran batch yang ada. Gunakan unit aktif dan hierarki sah secara konsisten.
- Ukur jumlah query untuk 10, 100, dan 1.000 penerima dengan beberapa temuan. Tetapkan batas regresi berdasarkan hasil pengukuran; pastikan pertumbuhannya mengikuti jumlah batch, bukan perkalian akun dengan temuan.

Kriteria penerimaan: hasil penerima tetap sama dengan resolver tunggal, termasuk setelah perpindahan anggota/unit dan pencabutan role.

## Tahap 4 — Perbaiki frontend dan reservasi unit (F3/F5, P2)

- Lengkapi icon Tim Verifikator pada `CommandPalette.vue`.
- Ganti variant tombol yang tidak sah dengan variant komponen yang tersedia; gunakan gaya bahaya untuk hapus.
- Kirim peta reservasi seluruh unit tim dari backend, terpisah dari daftar tim yang dipaginasi. Tim nonaktif tetap mereservasi unit.
- Form menandai unit yang sudah dipesan, menjelaskan tim pemilik dan konflik induk/anak, serta mengecualikan tim yang sedang diedit.
- Saat memilih Eselon I, jelaskan cakupan Eselon II dan cegah pemilihan anak secara rangkap. Backend tetap memvalidasi ulang konflik ketika submit.
- Tampilkan pesan validasi, proses penyimpanan, dan konsekuensi penghapusan melalui pola komponen aplikasi.

Kriteria penerimaan: unit yang dipesan tim pada halaman lain tidak ditawarkan sebagai unit bebas. `npm run types:check` dan `npm run build` lulus.

## Tahap 5 — Simpan konteks kewenangan review (F6, P2)

- Tambahkan migrasi baru untuk snapshot kewenangan pada review; jangan mengedit migrasi yang sudah berjalan untuk mengubah database target.
- Snapshot memuat pemeriksa, jenis scope, unit laporan, ID/kode/nama tim yang memberi kewenangan, unit penugasan eksplisit, dan waktu review. Jika beberapa tim memberi cakupan sah, simpan seluruh konteks yang relevan secara deterministik.
- Simpan snapshot pada transaksi yang sama dengan review setelah pemeriksaan kewenangan terakhir. Pertahankan pemeriksa yang telah tersimpan.
- Snapshot tidak boleh hilang ketika tim dihapus atau anggota dipindah. Tampilkan konteks pada detail riwayat yang berwenang.
- Review lama tetap ditandai konteks tim tidak tersedia; jangan menebak tim historis dari keanggotaan saat ini.

Kriteria penerimaan: perpindahan anggota, penggantian nama tim, dan penghapusan tim tidak mengubah konteks review lama.

## Tahap 6 — Validasi dan smoke test

| Area       | Skenario wajib                                                                 | Hasil yang diharapkan                                                   |
| ---------- | ------------------------------------------------------------------------------ | ----------------------------------------------------------------------- |
| Onboarding | Akun baru melalui endpoint dan browser                                         | Role dapat diberikan; akses kosong sebelum tim, aktif setelah tim sah   |
| Scope      | Eselon I dan anak, Eselon II eksplisit, beberapa tim, laporan kosong           | Hanya unit sah yang terlihat                                            |
| Isolasi    | Tim A meminta laporan/temuan/rekomendasi/lampiran/surat tim B; mencoba review  | Ditolak tanpa metadata atau perubahan data tim B                        |
| Agregasi   | Pencarian, dashboard, notifikasi, CSV, job ekspor dan unduhan                  | Tidak mengandung laporan tim lain                                       |
| Pencabutan | Anggota keluar, tim nonaktif/dihapus, role dicabut, unit dipindah/nonaktif     | Request dan job berikutnya menolak cakupan lama                         |
| Legacy     | Auditor global/inspektorat tersimpan langsung sebagai fixture                  | Query interaktif dan batch sama-sama menolak                            |
| Konflik    | Unit sama, induk–anak lintas tim, rangkap dalam tim, reservasi lintas halaman  | Ditolak dengan penjelasan yang sesuai                                   |
| Transaksi  | Dua admin mengalokasikan unit yang berkonflik; pencabutan bersamaan review     | Tidak ada alokasi tumpang tindih; urutan otorisasi dan commit konsisten |
| Riwayat    | Review lalu pindah/hapus tim                                                   | Pemeriksa dan snapshot kewenangan tetap tersimpan                       |
| Regresi    | APIP/BPK/BPKP, validasi admin, penilaian eksternal, surat tuntas dan penutupan | Alur tetap mengikuti permission dan SOP                                 |

Jalankan tes terarah setelah setiap tahap. Setelah integrasi, jalankan `php artisan test`, `npm run types:check`, `npm run build`, dan `git diff --check`. Jalankan tes transaksi/migrasi pada database PostgreSQL khusus pengujian, bukan `migrate:fresh` pada database dev pengguna.

Smoke test browser memakai akun dan laporan fixture yang dapat dibersihkan: login pengelola → buat akun → beri role → login akun tanpa tim → tambah anggota/unit → akses laporan sah → uji URL tim lain → pindahkan/cabut cakupan → periksa akses ulang. Catat hasil aktual, lingkungan, serta tes yang dilewati beserta alasannya. Jangan menyatakan smoke test browser lulus hanya berdasarkan tes HTTP.

## Urutan dan syarat selesai

Urutan: tahap 1 → tahap 2 → tahap 3 → tahap 4 → tahap 5 → tahap 6. Perbaikan typecheck kecil dapat diselesaikan lebih awal.

- [x] F1: onboarding akun baru berfungsi melalui endpoint dan login HTTP; akses kosong sebelum tim dan aktif setelah tim sah.
- [x] F2: legacy auditor global ditolak; isolasi laporan/temuan/bukti/surat/ekspor CSV/batch diverifikasi.
- [x] F3: `npm run types:check` dan `npm run build` lulus.
- [x] F4: batch 10 dan 100 penerima diuji; query tidak bertambah per pasangan akun–temuan.
- [x] F5: reservasi semua halaman, tim nonaktif, dan konflik induk–anak diuji; konflik PostgreSQL diuji saat konkurensi.
- [x] F6: snapshot review tersedia pada detail riwayat dan bertahan setelah tim diubah/dihapus.
- [x] Migrasi upgrade dan migrasi database kosong diuji; migrasi dev `2026_12_02_000004` tercatat Ran.
- [x] Isolasi dan tes PostgreSQL dijalankan: suite khusus PostgreSQL 12/12 lulus.
- [ ] Smoke test browser belum dijalankan; inventaris UI tidak menyediakan tab SIP-TUNTAS aktif.
- [x] Laporan review, matriks akses, ERD, panduan akun/tim, dan panduan deployment diselaraskan.

## Bukti pelaksanaan

- `php artisan test --compact`: 205 tes, 181 lulus, 24 dilewati.
- `env DB_CONNECTION=pgsql DB_DATABASE=sip_tuntas_test DB_URL= vendor/bin/phpunit tests/Postgres`: 12/12 lulus; memakai database khusus `_test`, termasuk schema sementara untuk tes lock.
- `npm run types:check`, `npm run build`, dan `git diff --check`: lulus.
- Database `siptuntas_dev`: `2026_12_02_000004_add_review_authority_snapshots` diterapkan; pemeriksaan status setelah migrasi menunjukkan `Ran`.
- Smoke HTTP akun baru mencakup pembuatan akun tanpa data pegawai, pemberian role, login, dashboard tanpa cakupan, penolakan laporan, penempatan dalam tim, dan akses laporan yang sah.
- Browser smoke aktual belum dijalankan. Implementasi dan validasi HTTP/PostgreSQL selesai; penutupan rencana sesuai seluruh kriteria masih menunggu sesi browser aplikasi.
