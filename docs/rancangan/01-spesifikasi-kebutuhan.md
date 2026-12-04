# SIP-TUNTAS — Spesifikasi Implementasi

> **Jenis dokumen:** Spesifikasi hasil pemeriksaan source (SRS)
> **Status:** Diverifikasi terhadap source; belum disetujui pemilik bisnis
> **Pemilik:** TBD
> **Terakhir diperbarui:** 2026-11-23
> **Dokumen terkait:** [Panduan](00-panduan-paket.md), [ERD](02-erd-dan-kamus-data.md), [akses/alur](03-matriks-akses-dan-transisi.md)

Dokumen ini menyatakan kemampuan yang terlihat dalam implementasi, bukan kontrak bisnis baru. “Tersedia di kode” tidak membuktikan telah diuji di produksi, dikonfigurasi, atau disetujui oleh pengguna. Tidak ada batas validasi yang dinyatakan jika tidak terlihat pada validator/service/migration yang dirujuk.

## 1. Tujuan, ruang lingkup, dan stack yang terbukti

Aplikasi web Laravel dengan antarmuka Vue/Inertia. Route web berada di `routes/web.php`; operasi transaksi workflow dikelola `app/Services/FindingWorkflow.php`; akses dan resolver scope temuan berada di `app/Services/AccessService.php`. Konfigurasi permission berasal dari `config/sip-tuntas/permissions.json`. Versi dependency/runtime dan kondisi deployment tidak ditetapkan dokumen ini.

Ruang lingkup teramati: administrasi pegawai/pengguna/role/permission/assignment/organisasi; laporan, temuan, saran, impor historis; pengajuan bukti, review, pengembalian, finalisasi; lifecycle laporan; dashboard, ekspor; audit/log operasional, monitoring, impersonasi, pengaturan dan pernyataan penyelesaian. Modul yang dihapus bukan ruang lingkup aktif (lihat §6).

## 2. Batas bukti

- Fitur route/service/config/schema dapat diidentifikasi dari source. Tes hanya memvalidasi skenario yang tertulis pada test suite; tidak menyatakan semua kebutuhan terpenuhi.
- Migration mendefinisikan target skema bila diterapkan berurutan; DB hidup tidak diinspeksi.
- Validasi wajib dirujuk ke backend aktual. Batas maksimal saran 200, nilai menggunakan decimal `24,2` pada schema, dan akses memiliki resolver sebagaimana dirinci pada dokumen terkait.
- Tujuan bisnis, regulasi, SLA, retensi, pemilik proses, target kinerja, backup/RPO/RTO, serta persetujuan: **TBD — konfirmasi dengan tim**.

## 3. Kemampuan yang dibuktikan

| ID     | Kemampuan implementasi                                                                                                                                                                                                                      | Bukti utama                                                                                                           |
| ------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| CAP-01 | Pengguna terautentikasi mengakses dashboard, daftar/detail laporan dan temuan melalui route web; operasi berada dalam middleware `auth`.                                                                                                    | `routes/web.php`; `DashboardController`, `ReportController`, `FindingController`                                      |
| CAP-02 | Administrasi mencakup pegawai (termasuk impor), akun, role/permission, assignment akses, unit organisasi; tersedia pengaturan aplikasi/SMTP dan aksi terproteksi konfirmasi sensitif/password.                                              | `routes/web.php`; `AdministrationController`; `OperationsController`; `permissions.json`                              |
| CAP-03 | Laporan APIP/BPK/BPKP mempunyai identitas publik dan identitas bisnis unik berdasarkan `source`, `report_date`, `normalized_title`; laporan memuat temuan.                                                                                  | Migration utama, migration public ID, `AuditReport`, `FindingWorkflow`                                                |
| CAP-04 | Temuan dapat memiliki banyak saran. Validasi service menerima 1–200 saran pada operasi pencatatan/koreksi; `kind` financial/nonfinancial menentukan penggunaan nominal.                                                                     | `FindingWorkflow::validateRecommendations` / `writeRecommendations`; migration 2026-11-21 menghapus indeks satu-saran |
| CAP-05 | Setiap saran memiliki `business_status`, `workflow_stage`, serta current submission/review/finalization. Submission/review/final item terikat recommendation ID dan version.                                                                | Migration `2026_11_21_000002...`; `FindingWorkflow`                                                                   |
| CAP-06 | PIC mengirim/merevisi bukti; auditor/verifikator mereview; terdapat return-to-verifier; finalisasi menghasilkan SS/BSS dan perhitungan status pada saran serta agregasi finding.                                                            | Route `/temuan/...`; `FindingWorkflow::submitEvidence`, `review`, `returnToVerifier`, `finalize`                      |
| CAP-07 | Laporan dapat ditutup/dibuka kembali melalui route aksi tersendiri; syarat dan mutasi dijalankan service `changeReport`.                                                                                                                    | `routes/web.php`; `FindingWorkflow::changeReport`; tabel lifecycle                                                    |
| CAP-08 | Bukti/berkas, pernyataan penyelesaian, impor historis, ekspor, notifikasi, audit, log operasional, monitoring, impersonasi dan konfigurasi mempunyai route/schema atau service terkait.                                                     | `routes/web.php`; migration; controller/service                                                                       |
| CAP-09 | Permission bersifat kode konfigurasi; assignment aktif, status akun/role, waktu mulai, validasi scope, permission serta prasyarat permission baca diperiksa server. Scope audited Eselon I/II atau handling inspectorate memfilter finding. | `AccessService`; `permissions.json`                                                                                   |

Kemampuan tidak menyatakan kinerja, kepatuhan, kelengkapan audit untuk setiap jalur, atau hasil pengujian produksi.

## 4. Aktor konfigurasi dan hak

Seed/konfigurasi permission memberikan label awal Sysadmin, Admin, PIC, Verifikator, Sekretariat, IRTAMA, Inspektur, Unit Kerja. Ini nama konfigurasi awal yang bisa berubah dan bukan identitas aktor hard-coded yang dapat disimpulkan dari role semata. Matriks kode lengkap dan lingkup masing-masing ada di [03-matriks-akses-dan-transisi.md](03-matriks-akses-dan-transisi.md).

Kewenangan efektif ditentukan assignment tunggal yang berlaku, role aktif, grant permission, scope yang valid, dan permission baca prasyarat. Permission yang tidak terdaftar dalam katalog tidak otomatis menyediakan endpoint/fitur. `AccessService::authorize` mensyaratkan permission prasyarat bagi beberapa tindakan; route yang tersedia tidak dengan sendirinya berarti semua user dapat memanggilnya.

## 5. Perilaku data/proses yang terlihat

- `FindingWorkflow` membuat laporan dan temuan; validasi rekomendasi menerima 1 sampai 200 item, menolak nominal pada saran nonkeuangan dan menggunakan aritmetika BCMath untuk uang.
- Perubahan koreksi saran/temuan menulis versi/invalidasi pada jalur service; pengalihan handling unit memiliki history.
- Pengajuan, review, finalisasi diproses per finding dengan item recommendations; status aktif disimpan pada rekomendasi. Return merekam alasan, tujuan, referensi submission/review dan daftar recommendation yang terkait.
- Close/reopen dilakukan pada laporan; kelengkapan dinilai melalui saran/finding, termasuk penanganan data impor historis.
- Validasi detail, state prasyarat, atau exception yang tidak dijelaskan di atas perlu diperiksa langsung pada service/controller/validator. Jangan menggantinya dengan aturan dari dokumen rancangan lawas.

Diagram ringkas:

```mermaid
flowchart LR
  R[Laporan] --> F[Temuan]
  F --> N1[Saran 1]
  F --> N2[Saran 2..200]
  N1 --> E[Pengajuan bukti]
  E --> V[Review]
  V --> D[Finalisasi]
  D --> A[Agregasi status temuan]
  A --> C[Close atau reopen laporan]
```

## 6. Modul historis yang tidak aktif pada schema akhir

Migration awal mendefinisikan `news_articles`, `documents`, `correspondence_items`, `correspondence_dispositions`, dan `employee_trainings`; migration lanjutan menghapus tabel/fitur tersebut (diklat sempat dibuat ulang, lalu dihapus lagi). `finding_returns` dibuat pada migration workflow dan tetap aktif pada skema akhir. Jangan mendaftar modul yang telah di-drop sebagai fitur aktif. `completion_statements` dan `historical_import_batches`/`historical_import_recommendations` justru masih dibuat oleh migration aktif dan termasuk dalam skema akhir.

Migration `2026_11_21_000001_allow_multiple_active_recommendations.php` menghapus unique partial index saran tunggal. Rancangan yang menyebut tepat satu saran atau permission modul konten/persuratan/diklat menggambarkan keadaan lama.

## 7. Non-functional dan hal yang belum dibuktikan

| Area           | Bukti/limit                                                                                                                                          |
| -------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| Database       | Migration utama menyebut decimal `(24,2)`, timestamp timezone-aware, constraint PostgreSQL kondisional dan FK. Jenis DB saat runtime/deployment TBD. |
| Akses          | Ada pemeriksaan server AccessService, tetapi audit keamanan independen dan pembuktian seluruh jalur belum dilakukan.                                 |
| Operasional    | Tabel job/cache/log dan route log/monitoring terlihat; tidak membuktikan ketersediaan, alerting, backup, RPO/RTO atau retensi.                       |
| UX/performance | Tidak ada target terukur yang dapat dipastikan dari bukti yang dibaca.                                                                               |
| Eksternal      | Email/SMTP dapat dikonfigurasi/diuji pada route; layanan eksternal, pengiriman sukses dan integrasi lain belum diverifikasi.                         |

Semua target dan keputusan bisnis yang tidak dibuktikan source: **TBD — konfirmasi dengan tim**.

## 8. Rujukan source utama

`database/migrations/*.php` (seluruhnya dibaca termasuk migration yang menghapus tabel/kolom); `app/Models/{AuditReport,Finding,Recommendation,User}.php`; `app/Services/{AccessService,FindingWorkflow}.php`; `config/sip-tuntas/permissions.json`; `routes/web.php`. Untuk kolom dan constraint final, lihat [dokumen 02](02-erd-dan-kamus-data.md).
