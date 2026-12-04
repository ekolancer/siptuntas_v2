# Laporan Review dan Penyelesaian F1–F6

## Ringkasan

Temuan F1–F6 dari review akun mandiri dan Tim Verifikator telah diperbaiki. Uji HTTP onboarding akun baru, isolasi akses lintas tim, suite PostgreSQL khusus pengujian, pemeriksaan TypeScript, dan build frontend lulus. Migrasi snapshot kewenangan telah diterapkan pada database `siptuntas_dev`.

Smoke test melalui browser belum dijalankan karena tidak tersedia tab SIP-TUNTAS aktif pada sesi browser. Karena itu, implementasi dan smoke test HTTP terverifikasi, sementara kriteria smoke test browser belum tertutup.

## Status temuan

| Temuan                                          | Status  | Hasil                                                                                                                                            |
| ----------------------------------------------- | ------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| F1 — Siklus penetapan role dan tim              | Selesai | Role Verifikator dapat diberikan sebelum keanggotaan tim. Akun tanpa tim tetap tidak dapat membaca laporan.                                      |
| F2 — Perbedaan resolver akses tunggal dan batch | Selesai | Scope auditor non-tim ditolak konsisten; daftar, aksi, dan penerima batch memakai cakupan tim.                                                   |
| F3 — Error komponen frontend                    | Selesai | Icon Tim Verifikator dan variant tombol sesuai komponen; typecheck lulus.                                                                        |
| F4 — Query scope batch berulang                 | Selesai | Cakupan akun dimuat dan dipakai ulang per batch. Tes 10 dan 100 pengguna memastikan query tidak berkembang pada setiap pasangan pengguna-temuan. |
| F5 — Reservasi unit hanya pada halaman aktif    | Selesai | Reservasi dikirim untuk semua tim, termasuk tim nonaktif; backend menolak konflik unit dan induk-anak.                                           |
| F6 — Konteks kewenangan review tidak historis   | Selesai | Snapshot kewenangan disimpan bersama review dan tetap tampil setelah tim diubah/dihapus.                                                         |

## Validasi yang dijalankan

- `php artisan test --compact`: 205 tes, 181 lulus, 24 dilewati; 2.051 assertion.
- Suite PostgreSQL khusus tes: 12/12 lulus, 61 assertion, menggunakan database `sip_tuntas_test`.
- `npm run types:check`: lulus.
- `npm run build`: lulus.
- `git diff --check`: lulus.
- Smoke test HTTP akun baru: membuat akun tanpa data pegawai, memberikan role Verifikator, login, membuktikan akses laporan ditolak sebelum anggota tim, kemudian menguji akses laporan setelah unit yang sah ditugaskan.
- Isolasi tim: akses silang ke laporan/temuan, bukti dukung, surat, ekspor CSV, dan penerima notifikasi ditolak atau dikecualikan.
- Migrasi `2026_12_02_000004_add_review_authority_snapshots`: diterapkan pada `siptuntas_dev`; status migrasi dikonfirmasi `Ran`.

## Batas validasi

- Browser smoke belum dijalankan. Sesi browser yang tersedia tidak memiliki tab aplikasi SIP-TUNTAS. Ini bukan bukti kegagalan aplikasi, namun pemeriksaan visual/interaksi UI nyata tetap belum dilakukan.
- Pengujian concurrency dijalankan terhadap PostgreSQL khusus tes, bukan database pengembangan.
- Tidak dilakukan backup/restore drill.

## Tindak lanjut

Jalankan smoke test browser pada lingkungan dev dengan akun uji yang dapat dibersihkan: buat akun mandiri, beri role Verifikator, login sebelum masuk tim, tambahkan akun ke tim dan unit, verifikasi laporan dalam cakupan, lalu uji URL laporan tim lain. Implementasi F1–F6 tidak memerlukan perubahan kode tambahan berdasarkan hasil uji yang telah dijalankan.

# Review ulang F1–F6 — 2 Desember 2026

Branch `main`, commit `dc99be4` beserta working tree. Review terarah; kode aplikasi tidak diubah.

## Temuan baru

### R1 [P1, Confirmed] Anak Eselon II nonaktif tetap tercakup akses interaktif

`app/Services/AccessService.php`, metode `teamUnitIds()`, mengambil anak dari penugasan Eselon I tanpa filter `is_active`. `teamCoverageByUsers()` baris 238–239 memakai filter tersebut. Akibatnya pengguna tim induk tetap dapat membaca laporan/temuan unit anak yang dinonaktifkan melalui jalur interaktif, sedangkan penerima batch dikecualikan. Ini tidak membuktikan akses ke tim lain yang tidak berkaitan, tetapi melanggar aturan pencabutan cakupan unit nonaktif dan kesetaraan resolver F2. Gunakan resolver cakupan yang sama; tambahkan regresi unit anak nonaktif untuk daftar/detail dan batch.

### R2 [P2, Confirmed] Validasi backend anggota lebih longgar daripada pilihan frontend

`app/Http/Controllers/AdministrationController.php:348–350` hanya memeriksa akun aktif, kode role auditor, assignment berlaku dan belum dicabut. Tidak memeriksa `r.is_active` dan `a.scope_type = verifier_team` sebagaimana query opsi anggota. Request langsung dapat menyimpan anggota dengan role nonaktif atau assignment legacy global. AccessService tetap menolak akses efektifnya, sehingga ini kesalahan integritas penugasan, bukan bypass laporan langsung. Samakan validasi penyimpanan dengan query pilihan anggota dan tambahkan tes endpoint negatif.

## Status incremental

| Temuan awal | Status review ulang                                                                         |
| ----------- | ------------------------------------------------------------------------------------------- |
| F1          | Resolved pada kode dan pengujian HTTP; browser belum diverifikasi                           |
| F2          | Partially Resolved: larangan auditor legacy tersedia; R1 menunjukkan resolver belum identik |
| F3          | Resolved berdasarkan perubahan icon/variant; typecheck tidak diulang pada review ini        |
| F4          | Resolved untuk query batch; pengukuran 1.000 penerima belum ada                             |
| F5          | Resolved pada reservasi global dan penolakan konflik backend                                |
| F6          | Resolved pada penyimpanan dan tampilan snapshot review                                      |

## Validasi review ini

`php artisan test --compact --filter=VerifierTeamIsolationTest`: 5/5 lulus, 47 assertions. Suite tersebut belum mempunyai skenario anak Eselon II nonaktif, sehingga kelulusan belum menutup R1. Tidak menjalankan ulang migrasi atau mengubah database dev. Hasil suite lengkap dan PostgreSQL di bagian sebelumnya adalah bukti sesi implementasi sebelumnya, bukan eksekusi ulang sesi review ini.

## Urutan tindak lanjut

1. P1: perbaiki kesetaraan cakupan unit nonaktif, termasuk akses interaktif dan batch, lalu uji regresi.
2. P2: samakan validasi anggota pada endpoint penyimpanan.
3. Lengkapi pemeriksaan browser akun baru, pencabutan akses dan unit nonaktif; ukur batch 1.000 penerima sesuai rencana.

Status akhir: belum layak menyatakan seluruh F1–F6 tertutup. Ditemukan 1 High dan 1 Medium; tidak ditemukan bukti baru kebocoran lintas tim yang tidak berkaitan pada lingkup yang diperiksa.

## Penyelesaian R1/P1 dan R2/P2 — 2 Desember 2026

- R1: Resolved. `teamUnitIds()` memakai `teamCoverageByUsers()` sehingga akses tunggal dan batch sama-sama mengecualikan anak Eselon II nonaktif. Regresi menguji laporan/temuan, URL langsung, batch, dan akses ke anak aktif yang tetap sah.
- R2: Resolved. Endpoint penyimpanan anggota mensyaratkan role auditor aktif, scope verifier_team dan scope_unit_id kosong, selain akun aktif dan assignment berlaku. Tes endpoint menolak role nonaktif dan scope legacy, lalu menerima anggota valid.
- Validasi aktual: suite Laravel 206 tes, 182 lulus, 24 dilewati, 2.066 assertions. Tes terarah akun dan isolasi 24/24 lulus, 291 assertions. TypeScript dan git diff --check lulus.
- Smoke test HTTP mencakup alur akun baru, isolasi laporan antar tim, berkas/surat, ekspor, serta unit anak nonaktif. Smoke test browser belum dijalankan pada sesi perbaikan ini; status browser sebelumnya tetap belum terverifikasi. Suite PostgreSQL tidak diulang karena perubahan ini tidak mengubah schema atau mekanisme lock.
