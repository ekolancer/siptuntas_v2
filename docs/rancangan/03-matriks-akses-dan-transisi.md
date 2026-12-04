# SIP-TUNTAS — Matriks Akses dan Alur Aktual

> **Jenis dokumen:** Deskripsi kontrol akses/workflow
> **Status:** Diverifikasi terhadap source; belum disetujui pemilik bisnis
> **Pemilik:** TBD
> **Terakhir diperbarui:** 2026-12-02
> **Dokumen terkait:** [Spesifikasi](01-spesifikasi-kebutuhan.md), [ERD](02-erd-dan-kamus-data.md), [Panduan](00-panduan-paket.md)

Ini catatan implementasi, bukan kebijakan akses yang disahkan. Bukti utama `AccessService`, `FindingWorkflow`, `config/sip-tuntas/permissions.json`, route dan migration. Nama/label role bukan izin dengan sendirinya. Scope/aksi tambahan yang tidak terbukti tidak diasumsikan.

## 1. Evaluasi akses aktual

`AccessService::assignment` menerima assignment hanya bila user aktif, ada tepat satu assignment yang belum dicabut dengan `valid_from <= now()`, role aktif, dan scope valid. Assignment kedua yang masih terbuka membuat resolver tidak menerima assignment. Sumber scope harus aktif. Scope yang dikenali:

| `scope_type`            | Syarat dan resolver finding                                                                                                                                                                                                                                                                                                                       |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `global`                | `scope_unit_id` harus null; semua finding, tetap perlu permission.                                                                                                                                                                                                                                                                                |
| `verifier_team`         | Hanya role `auditor` (label Verifikator); `scope_unit_id` harus null. Memerlukan akun dan role aktif, anggota tim aktif, tim aktif, serta unit penugasan aktif. Cakupan dicocokkan dengan `audit_reports.audited_unit_id`: penugasan Eselon I mencakup anak Eselon II, Eselon II hanya unit eksplisit. Tanpa cakupan tim yang sah, akses ditolak. |
| `audited_eselon1`       | Unit Eselon I; finding unit audit sama atau anak Eselon II.                                                                                                                                                                                                                                                                                       |
| `audited_eselon2`       | Unit audit sama dengan unit scope Eselon II.                                                                                                                                                                                                                                                                                                      |
| `handling_inspectorate` | Unit Eselon II berklasifikasi `inspectorate`; `handling_unit_id` harus sama.                                                                                                                                                                                                                                                                      |

Permission berasal dari join role-permission. `authorize` menguji permission, beberapa dependency baca (lihat daftar berikut), serta scope finding bila objek finding diberikan. Di dalam transaksi, service mengunci user, assignment terbuka, role. `findings()` gagal tertutup ketika assignment atau `findings.view` tidak valid. `coversReport()` mensyaratkan semua temuan pada laporan tercakup (scope global diterima langsung).

Role Verifikator dengan `global`, `audited_eselon1`, `audited_eselon2`, atau `handling_inspectorate` dianggap tidak valid, termasuk assignment legacy. Scope `verifier_team` ditolak untuk role lain. Akun boleh diberi role Verifikator sebelum ditambahkan ke tim, tetapi belum mendapatkan laporan. Daftar tim mengizinkan akun aktif dengan role Verifikator aktif; akses efektif baru ada jika anggota, tim, assignment unit, dan unit organisasi aktif. Resolver batch menerapkan aturan yang sama dengan resolver interaktif. Ketika review disimpan, transaksi mengunci baris kewenangan terkait dan menyimpan konteks tim/unit yang mengesahkan pada `review_batches.authority_snapshot`.

| Aksi                                                                                    | Permission prasyarat yang terlihat                                      |
| --------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| `findings.finalize`                                                                     | `findings.view`, `evidence.view`, `reviews.view`, `finalizations.view`  |
| `evidence.review`                                                                       | `findings.view`, `evidence.view`, `reviews.view`                        |
| `evidence.submit`, `evidence.download`                                                  | `findings.view`, `evidence.view`                                        |
| `reports.statement_upload`, `reports.statement_view`, `reports.close`, `reports.reopen` | `reports.view`, `findings.view`                                         |
| Aksi lain                                                                               | Permission aksi; objek finding tetap diverifikasi scope bila diberikan. |

Daftar kode terdaftar dapat berbeda dari aksi route yang benar-benar tersedia. Katalog yang dibaca meliputi `users.*`, `roles.*`, `access_assignments.manage`, `verifier_teams.*`, `organizational_units.*`, `reports.*`, `findings.*`, `evidence.*`, `reviews.view`, `finalizations.view`, `dashboards.view`, `audit_logs.*`, `system_logs.*`, `monitoring.*`, `impersonation.start`, `log_retention.manage`, `security_policy.manage`, `settings.site.*`, `settings.theme.*`, `settings.smtp.*`. Modul pegawai telah dihapus; beberapa permission lama yang tersisa pada konfigurasi tidak berarti fiturnya masih aktif. Kode persis serta permission grant role awal mengacu pada `config/sip-tuntas/permissions.json` dan migration permission.

## 2. Role awal yang dikonfigurasi

Konfigurasi `permissions.json` memasangkan code `sysadmin`, `admin`, `pic`, `auditor`, `sekretariat`, `irtama`, `inspektur`, `unit_kerja` dengan label tampilan. `auditor` berlabel **Verifikator**. Sysadmin memperoleh konfigurasi administratif/operasional; Admin memperoleh input/koreksi dan `findings.finalize`; PIC memperoleh `evidence.submit`; Verifikator memperoleh `evidence.review`; Sekretariat memperoleh `reports.close`; IRTAMA memperoleh `reports.reopen`. Grant lengkap menjadi acuan file JSON, bukan tabel rancangan lama.

Assignment scope tetap diperlukan; `permissions.json` tidak mendefinisikan scope spesifik assignment pengguna. Jangan menyamakan grant default role dengan keputusan organisasi penugasan aktual.

## 3. Route bisnis terdaftar

Semua route pada `routes/web.php` berada dalam middleware `auth`, antara lain:

- `/laporan`, `/laporan/{report}`, pembuatan laporan/temuan dan aksi `close`, `reopen`, `correct`;
- `/temuan/{finding}`, koreksi/reassign/review/finalize dan `/kembalikan-verifikator`;
- submit bukti, unduh lampiran, unggah/unduh surat pernyataan;
- preview/commit impor historis, ekspor dan unduhan hasil;
- administrasi, organisasi, role-permission dan assignment;
- audit/log operasional, pengaturan, SMTP test, dashboard, notifikasi, impersonasi.

Route menunjukkan permukaan URL/metode/controller, bukan kontrak API publik atau hasil akses tanpa otorisasi. Lihat `routes/web.php` untuk nama route dan middleware persis.

## 4. State workflow yang disimpan

Tabel `recommendations` menyimpan `business_status`, `workflow_stage`, `current_submission_id`, `current_review_id`, `current_finalization_id`; satu finding dapat mempunyai banyak rekomendasi aktif. Migration yang terakhir menghapus indeks “satu rekomendasi aktif per finding” dan menambahkan state ini. Batas 1–200 saran divalidasi service.

State workflow yang ditemukan pada jalur implementasi mencakup:

- awal: `BTL` dan `awaiting_evidence`;
- bukti tersubmit: `awaiting_verification`;
- review tersimpan: `awaiting_validation`;
- pengembalian: `pic_revision` atau `verifier_revision`;
- final SS: `completed`; final BSS: `pic_revision`.

State diproses per saran. Temuan mengagregasi business status dan workflow stage berdasarkan saran. Import historis dapat menjadi sumber status historis; tidak boleh disamakan dengan keputusan aktif yang dibuat workflow baru.

```mermaid
stateDiagram-v2
  [*] --> awaiting_evidence
  awaiting_evidence --> awaiting_verification: submit bukti
  awaiting_verification --> awaiting_validation: review
  awaiting_validation --> pic_revision: return ke PIC / final BSS
  awaiting_validation --> completed: final SS
  pic_revision --> awaiting_verification: revisi bukti
  awaiting_validation --> verifier_revision: return ke Verifikator
  verifier_revision --> awaiting_validation: review ulang
```

Diagram merangkum state yang tersimpan pada service, bukan keseluruhan validasi setiap aksi. Rincian otoritatif ada di `FindingWorkflow` dan controller/validator terkait.

## 5. Siklus laporan

`audit_reports.lifecycle_status` menyimpan `open`/`closed`; `report_lifecycle_events` menyimpan action, status asal/tujuan, actor, alasan, versi laporan, request ID, timestamp; `report_event_findings` menyimpan snapshot temuan terkait. `FindingWorkflow::changeReport` menjadi jalur close/reopen. Detail kelayakan, lock, aturan laporan yang kosong, dan daftar affected findings harus dirujuk dari implementasi aktual sebelum dijadikan aturan bisnis lebih jauh.

## 6. Catatan historis

`finding_returns` adalah tabel aktif pada skema akhir: migration 2026-11-01 membuatnya pada `up()` dan menghapusnya hanya jika migration di-rollback melalui `down()`. Tabel merekam finding, submission, review, finalization opsional, tujuan, alasan, daftar recommendation JSON, actor, dan waktu. Modul `news`, `documents`, `correspondence`, `trainings` dan permission terkait dihapus oleh migration 2026-11-06/07.

## 7. Batas verifikasi

Dokumen diperbarui setelah perbaikan F1–F6 pada 2026-12-02. Smoke test HTTP, tes regresi isolasi dan suite PostgreSQL khusus lulus; migrasi snapshot review sudah diterapkan pada database `siptuntas_dev`. Smoke test browser belum dijalankan karena tidak ada tab aplikasi pada sesi. Ini bukan pengesahan kebijakan bisnis atau audit konfigurasi seluruh lingkungan. Pemilik kebijakan/akses dan interpretasi bisnis: **TBD — konfirmasi dengan tim**.
