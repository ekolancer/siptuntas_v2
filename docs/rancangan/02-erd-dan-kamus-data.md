# SIP-TUNTAS — ERD dan Kamus Data

> **Jenis dokumen:** ERD dan kamus data fisik
> **Status:** Diverifikasi dari urutan migration; belum disetujui pemilik bisnis
> **Pemilik:** TBD
> **Terakhir diperbarui:** 2026-12-02
> **Dokumen terkait:** [Spesifikasi](01-spesifikasi-kebutuhan.md), [Akses/alur](03-matriks-akses-dan-transisi.md), [Panduan paket](00-panduan-paket.md)

## 1. Sumber dan cara baca

Skema berikut merupakan hasil rekonstruksi `up()` seluruh `database/migrations/*.php` menurut urutan nama/timestamp, termasuk perubahan kolom, indeks, constraint, dan migration penghapusan. Ini bukan schema dump dari database yang sedang berjalan. Tidak mencantumkan tipe DB runtime atau isi produksi. Di Laravel, `$table->id()`/`foreignId()` adalah unsigned big integer; `timestampsTz()` berarti `created_at` dan `updated_at` timestamp timezone-aware. `PK` = primary key, `FK` = foreign key, `UQ` = unique. `N` = nullable; selain itu not null. Catatan migration yang kondisional PostgreSQL ditandai.

Migration inti: `2026_10_27_000001_create_sidilan_schema.php`; overlay penting: workflow verifikasi, pernyataan, notifikasi, public IDs, import historis, SLA snapshot dan state recommendation. `down()` destructive migrations diperiksa agar tabel yang dihapus tidak salah dicantumkan sebagai aktif.

## 2. ERD logical

```mermaid
erDiagram
  ORGANIZATIONAL_UNITS ||--o{ ORGANIZATIONAL_UNITS : parent
  ORGANIZATIONAL_UNITS ||--o{ AUDIT_REPORTS : audited_unit
  VERIFIER_TEAMS ||--o{ VERIFIER_TEAM_MEMBERS : membership
  USERS ||--o{ VERIFIER_TEAM_MEMBERS : member
  VERIFIER_TEAMS ||--o{ VERIFIER_TEAM_UNITS : assignment
  ORGANIZATIONAL_UNITS ||--o{ VERIFIER_TEAM_UNITS : assigned_unit
  USERS ||--o{ USER_ACCESS_ASSIGNMENTS : assignments
  ROLES ||--o{ USER_ACCESS_ASSIGNMENTS : assigned_role
  ROLES ||--o{ ROLE_PERMISSIONS : grants
  PERMISSIONS ||--o{ ROLE_PERMISSIONS : permission
  AUDIT_REPORTS ||--o{ FINDINGS : contains
  ORGANIZATIONAL_UNITS ||--o{ FINDINGS : audited_or_handling_unit
  FINDINGS ||--o{ RECOMMENDATIONS : contains
  FINDINGS ||--o{ FINDING_VERSIONS : history
  RECOMMENDATIONS ||--o{ RECOMMENDATION_VERSIONS : history
  FINDINGS ||--o{ EVIDENCE_SUBMISSIONS : submissions
  FINDINGS ||--o{ FINDING_RETURNS : returns
  EVIDENCE_SUBMISSIONS ||--o{ SUBMISSION_ITEMS : item
  RECOMMENDATIONS ||--o{ SUBMISSION_ITEMS : recommendation
  EVIDENCE_SUBMISSIONS ||--o{ SUBMISSION_ATTACHMENTS : attachments
  FILE_ASSETS ||--o{ SUBMISSION_ATTACHMENTS : file
  SUBMISSION_ATTACHMENTS ||--o{ ATTACHMENT_ITEM_LINKS : link
  SUBMISSION_ITEMS ||--o{ ATTACHMENT_ITEM_LINKS : supported_item
  EVIDENCE_SUBMISSIONS ||--o{ REVIEW_BATCHES : reviewed
  USERS ||--o{ REVIEW_BATCHES : reviewer
  REVIEW_BATCHES ||--o{ REVIEW_ITEMS : item
  REVIEW_BATCHES ||--o{ FINALIZATION_BATCHES : finalized
  FINALIZATION_BATCHES ||--o{ FINALIZATION_ITEMS : item
  AUDIT_REPORTS ||--o{ REPORT_LIFECYCLE_EVENTS : lifecycle
  REPORT_LIFECYCLE_EVENTS ||--o{ REPORT_EVENT_FINDINGS : snapshot
  FINDINGS ||--o{ REPORT_EVENT_FINDINGS : included
  AUDIT_REPORTS ||--o{ COMPLETION_STATEMENTS : statements
  USERS ||--o{ AUDIT_LOGS : actor
  HISTORICAL_IMPORT_BATCHES ||--o{ HISTORICAL_IMPORT_RECOMMENDATIONS : source
  FINDINGS ||--o{ HISTORICAL_IMPORT_RECOMMENDATIONS : imported_finding
  RECOMMENDATIONS ||--o{ HISTORICAL_IMPORT_RECOMMENDATIONS : imported_recommendation
```

Satu finding dapat mempunyai beberapa recommendations aktif. Status current workflow dan pointer disimpan di masing-masing recommendation; finding masih memiliki pointer submission/review/finalization lama sebagai kolom kompatibilitas/proses. Relasi detail pointer dan aturan transisi dirinci pada dokumen [03](03-matriks-akses-dan-transisi.md).

## 3. Kamus tabel dan atribut aktif

Daftar atribut mencakup seluruh kolom domain pada migration akhir. `id` adalah PK big integer kecuali dinyatakan berbeda; penanda kolom `created_at/updated_at` tidak diulang setiap baris bila tabel memakai `timestampsTz()`. FK menyebut tabel target. `decimal(24,2)` adalah representasi uang pada migration; tidak mengasumsikan aturan bisnis lain.

### Identitas, organisasi, akses

| Tabel | Kolom fisik dan aturan penting |
|---|---|
| `users` | `id`; `name`; `email` UQ; `email_verified_at` N; `password`; `remember_token` N; `created_at`, `updated_at`; `two_factor_secret` N; `two_factor_recovery_codes` N; `two_factor_confirmed_at` N; `username` N UQ; `is_active` default true; `auth_version` unsigned big integer default 0; `archived_at` N. Kolom two-factor confirmation ditambahkan migration 2025-08-14. Tabel pegawai dan `employee_id` dihapus migration `2026_12_02_000002`. |
| `organizational_units` | `id`; `parent_id` FK self N, restrict delete; `code` UQ; `name`; `organization_level` varchar(20); `classification` varchar(30), default `general`; `is_active` default true; timestamps TZ. |
| `verifier_teams` | `id`; `code` varchar(100) UQ; `name`; `is_active` default true; timestamps TZ. |
| `verifier_team_members` | `id`; `verifier_team_id` FK verifier_teams cascade; `user_id` FK users cascade; timestamps TZ; UQ (`verifier_team_id`,`user_id`). |
| `verifier_team_units` | `id`; `verifier_team_id` FK verifier_teams cascade; `organizational_unit_id` FK organizational_units restrict dan unique global; timestamps TZ; UQ (`verifier_team_id`,`organizational_unit_id`). Unit induk/anak yang berkonflik divalidasi dalam transaksi aplikasi. |
| `roles` | `id`; `code` UQ; `name`; `description` N; `is_active` default true; `lock_version` unsigned big integer default 0; timestamps TZ. |
| `permissions` | `id`; `code` UQ; `module`; `description`; `resource_kind`; timestamps TZ. |
| `role_permissions` | `role_id` FK roles, `permission_id` FK permissions, `created_by` FK users N, `created_at` N; PK (`role_id`,`permission_id`). Role delete cascade; permission delete restrict. |
| `user_access_assignments` | `id`; `user_id` FK users restrict; `role_id` FK roles restrict; `scope_type` varchar(30); `scope_unit_id` FK organizational_units N restrict; `valid_from`; `revoked_at` N; `assigned_by` FK users N; `reason`; timestamps TZ. PostgreSQL: unique partial index per `user_id` saat `revoked_at IS NULL`; CHECK global iff unit null, scope organisasi yang dikenali iff unit not null. |
| `file_assets` | `id`; `public_id` UUID UQ NOT NULL (migration public IDs); `storage_disk` default `local`; `storage_key` UQ; `original_name`; `mime_type`; `size_bytes` unsigned big integer; `checksum` varchar(64); `uploaded_by` FK users N null-on-delete; `scan_status` default `validated`; `access_class` default `private`; timestamps TZ. |

### Laporan, temuan, saran dan proses

| Tabel | Kolom fisik dan aturan penting |
|---|---|
| `audit_reports` | `id`; `public_id` UUID UQ NOT NULL; `source` varchar(10); `audited_unit_id` FK organizational_units restrict (nullable hanya untuk kompatibilitas tingkat schema; migrasi memeriksa dan mengisi dari temuan); `report_date`; `title` varchar(512); `normalized_title` varchar(512); `report_number` N; `issuer` N; `audit_year` N; `report_link` text N; `assignment_link` text N; `lifecycle_status` varchar(10), default `open`; `lock_version` unsigned big integer default 0; `archived_at` N; `created_by` FK users N null-on-delete; timestamps TZ. UQ (`source`,`report_date`,`normalized_title`); index (`source`,`report_date`) dan `audited_unit_id`. PostgreSQL CHECK source APIP/BPK/BPKP, lifecycle open/closed. |
| `findings` | `id`; `public_id` UUID UQ NOT NULL; `audit_report_id` FK audit_reports restrict; `audited_unit_id`, `handling_unit_id` FK organizational_units restrict; `title` varchar(512); `description` text N; `original_amount`, `initial_btl_amount`, `effective_baseline_amount` decimal(24,2) N; `content_version` unsigned integer default 1; `lock_version` unsigned big integer default 0; `business_status` varchar(10) default BTL; `workflow_stage` varchar(40) default `awaiting_evidence`; `current_submission_id` FK evidence_submissions N; `current_review_id` FK review_batches N; `current_finalization_id` FK finalization_batches N; `archived_at` N; timestamps TZ. Indexes `handling_unit_id`, `audited_unit_id`. Workflow column ditambahkan/dihapus lalu ditambahkan lagi oleh migration historis; skema akhir memiliki `workflow_stage`. |
| `recommendations` | `id`; `finding_id` FK findings restrict; `sequence` unsigned integer; `content` text; `kind` varchar(20); `original_baseline_amount`, `effective_baseline_amount` decimal(24,2) N; `content_version` unsigned integer default 1; `archived_at` N; timestamps TZ; `current_submission_id`, `current_review_id`, `current_finalization_id` unsigned big integer N dengan index (migrasi 2026-11-21; pointer bukan FK); `business_status` varchar(10) default BTL; `workflow_stage` varchar(40) default `awaiting_evidence`. PostgreSQL CHECK validasi nominal dasar. Unique saran aktif per finding **tidak ada** pada schema akhir; indeks lama dihapus 2026-11-21. |
| `finding_versions` | `id`; `finding_id` FK findings restrict; `version` unsigned integer; `snapshot` JSONB; `reason`; `recorded_by` FK users N null-on-delete; `created_at`; UQ (`finding_id`,`version`). |
| `recommendation_versions` | `id`; `recommendation_id` FK recommendations restrict; `version`, `finding_content_version` unsigned integer; `content` text; `kind`; `baseline_amount` decimal(24,2) N; `reason`; `recorded_by` FK users N null-on-delete; `created_at`; UQ (`recommendation_id`,`version`). |
| `finding_assignment_histories` | `id`; `finding_id` FK findings restrict; `old_handling_unit_id` FK organizational_units N restrict; `new_handling_unit_id` FK organizational_units restrict; `changed_by` FK users N null-on-delete; `reason`; `created_at`. |
| `evidence_submissions` | `id`; `finding_id` FK findings restrict; `revision_no`, `finding_content_version` unsigned integer; `status` varchar(20) default `submitted`; `submitted_by` FK users N null-on-delete; `submitted_at`; `general_description` text N; `supersedes_id` FK self N restrict; timestamps TZ; UQ (`finding_id`,`revision_no`). |
| `submission_items` | `id`; `submission_id` FK evidence_submissions restrict; `recommendation_id` FK recommendations restrict; `recommendation_version` unsigned integer; `claimed_amount` decimal(24,2) N; `followup_description` text; UQ (`submission_id`,`recommendation_id`). PostgreSQL CHECK nominal null/nonnegative. |
| `submission_attachments` | `id`; `public_id` UUID UQ NOT NULL; `submission_id` FK evidence_submissions restrict; `kind` varchar(10); `file_asset_id` FK file_assets N restrict; `external_url` text N; `description` text; `created_by` FK users N null-on-delete; `created_at`. PostgreSQL CHECK: kind file dengan file ID saja atau link dengan URL saja. |
| `attachment_item_links` | `attachment_id` FK submission_attachments; `submission_item_id` FK submission_items; PK pasangan, kedua FK restrict. |
| `review_batches` | `id`; `finding_id` FK findings restrict; `submission_id` FK evidence_submissions restrict; `finding_content_version`, `revision_no` unsigned integer; `status` varchar(20) default `submitted`; `reviewed_by` FK users N null-on-delete; `reviewed_at`; `supersedes_id` FK self N restrict; `authority_snapshot` JSON N (migration `2026_12_02_000004`); timestamps TZ; UQ (`finding_id`,`revision_no`). |
| `review_items` | `id`; `review_batch_id` FK review_batches restrict; `recommendation_id` FK recommendations restrict; `recommendation_version` unsigned integer; `recommended_status` varchar(10); `reviewed_amount` decimal(24,2) N; `review_description` text; `improvement_guidance` text N; UQ (`review_batch_id`,`recommendation_id`). PostgreSQL CHECK status SS/BSS dan nominal null/nonnegative. |
| `finalization_batches` | `id`; `finding_id` FK findings restrict; `review_batch_id` FK review_batches restrict; `finding_content_version`, `revision_no` unsigned integer; `finalized_by` FK users N null-on-delete; `finalized_at`; `assignment_snapshot` JSONB; `request_id` UUID; timestamps TZ; UQ (`finding_id`,`revision_no`). |
| `finalization_items` | `id`; `finalization_batch_id` FK finalization_batches restrict; `review_item_id` FK review_items restrict; `recommendation_id` FK recommendations restrict; `recommendation_version` unsigned integer; `final_status` varchar(10); `recognized_amount` decimal(24,2) N; `amount_source` varchar(30); `verification_description` text; `sla_pic_days` unsigned integer N; `sla_thresholds` JSON N; UQ (`finalization_batch_id`,`recommendation_id`). PostgreSQL CHECK final_status SS/BSS dan recognized null/nonnegative. SLA ditambahkan migration 2026-11-15. |
| `assessment_invalidations` | `id`; `finding_id` FK findings restrict; `invalidated_review_id` FK review_batches N restrict; `invalidated_finalization_id` FK finalization_batches N restrict; `cause_type`; `cause_id` unsigned big integer N; `reason`; `actor_id` FK users N null-on-delete; `created_at`. |

### Lifecycle, audit, settings, dan import historis

| Tabel | Kolom fisik dan aturan penting |
|---|---|
| `report_lifecycle_events` | `id`; `audit_report_id` FK audit_reports restrict; `action`; `from_status`; `to_status`; `actor_id` FK users N null-on-delete; `reason`; `report_version` unsigned big integer; `request_id` UUID; `created_at`. |
| `report_event_findings` | `event_id` FK report_lifecycle_events restrict; `finding_id` FK findings restrict; `finalization_batch_id` FK finalization_batches N restrict; `content_version` unsigned integer; `is_affected` default false; `snapshot` JSONB; PK (`event_id`,`finding_id`). |
| `finding_returns` | `id`; `finding_id` FK findings restrict; `submission_id` FK evidence_submissions restrict; `review_id` FK review_batches restrict; `finalization_id` FK finalization_batches N restrict; `destination` varchar(20); `reason` text; `recommendation_ids` JSON; `actor_id` FK users N null-on-delete; `created_at`. Tabel dibuat pada migration workflow 2026-11-01 dan masih aktif pada urutan migration akhir. |
| `audit_logs` | `id`; `occurred_at` timestamp TZ index; `actor_user_id` FK users N null-on-delete; `actor_type` default `user`; `actor_snapshot` JSONB N; `assignment_id` FK user_access_assignments N null-on-delete; `authority_snapshot` JSONB N; `module`; `action`; `result` default `succeeded`; `resource_type` N; `resource_id`, `report_id`, `finding_id`, `handling_unit_id` unsigned big integer N (tanpa FK); `request_id` UUID index; `route_name` N; `http_method` varchar(10) N; `response_status` unsigned small integer N; `sanitized_changes` JSONB N; `reason` text N; `client_context` JSONB N. Index resource pair dan (`handling_unit_id`,`occurred_at`). |
| `site_settings` | `key` varchar PK; `value` JSONB N; `encrypted_value` text N; `is_secret` default false; `schema_version` unsigned integer default 1; `updated_by` FK users N null-on-delete; timestamps TZ. |
| `security_policy_versions` | `id`; `version` unsigned integer UQ; `totp_required` default false; `effective_at`; `changed_by` FK users N null-on-delete; `reason`; `created_at`. |
| `completion_statements` | `id`; `public_id` UUID UQ NOT NULL; `audit_report_id` FK audit_reports restrict; `file_asset_id` FK file_assets restrict; `completion_fingerprint` varchar(64); `uploaded_by` FK users N null-on-delete; `uploaded_at`; `invalidated_at` N. |
| `historical_import_batches` | `id`; `digest` char(64); `cutoff_date` (Tanggal Acuan Data); `imported_by` FK users restrict; `report_count`, `finding_count`, `recommendation_count` unsigned integer; `source_metadata` JSON; `imported_at`; timestamps TZ; UQ (`digest`,`cutoff_date`). |
| `historical_import_recommendations` | `id`; `batch_id` FK historical_import_batches restrict; `audit_report_id` FK audit_reports restrict; `finding_id` FK findings restrict; `recommendation_id` FK recommendations restrict; `source_report_id` varchar(100); `source_namespace` varchar(10); `source_finding_id` varchar(100); `source_recommendation_id` varchar(100); `source_status` varchar(10); `cutoff_date`; `followup_amount` decimal(24,2) N; `evidence_link`, `source_note` text N; timestamps TZ. UQ empat source identity; index (`cutoff_date`,`source_status`). |
| `monitoring_checks` | `id`; `check_code` index; `status`; `checked_at`; `expires_at`; `sanitized_details` JSONB N. |
| `export_jobs` | `id`; `public_id` UUID UQ NOT NULL; `requested_by` FK users restrict; `assignment_id` FK user_access_assignments restrict; `resource_kind`; `filters` JSONB; `status` default `pending`; `result_asset_id` FK file_assets N restrict; `expires_at` N; `request_id` UUID; timestamps TZ. |
| `notifications` | `id` UUID PK; `type`; `notifiable_type`; `notifiable_id`; `data` text; `read_at` timestamp N; timestamps. Morph target tanpa FK relasional. |

### Infrastruktur framework

| Tabel | Kolom fisik dan aturan penting |
|---|---|
| `passkeys` | `id`; `user_id` FK users cascade; `name`; `credential_id` UQ; `credential` JSON; `last_used_at` timestamp N; timestamps; index `user_id`. |
| `password_reset_tokens` | `email` varchar PK; `token`; `created_at` timestamp N. |
| `sessions` | `id` varchar PK; `user_id` big integer N index; `ip_address` varchar(45) N; `user_agent` text N; `payload` long text; `last_activity` integer index. |
| `cache` | `key` varchar PK; `value` medium text; `expiration` integer. |
| `cache_locks` | `key` varchar PK; `owner`; `expiration` integer. |
| `jobs` | `id`; `queue` index; `payload` long text; `attempts` unsigned small integer; `reserved_at`, `available_at`, `created_at` unsigned integer. |
| `job_batches` | `id` varchar PK; `name`; `total_jobs`, `pending_jobs`, `failed_jobs` integer; `failed_job_ids` long text; `options` medium text N; `cancelled_at`, `created_at` integer; `finished_at` integer N. |
| `failed_jobs` | `id`; `uuid` UQ; `connection`; `queue`; `payload` long text; `exception` long text; `failed_at` timestamp default current; index (`connection`,`queue`,`failed_at`). |

Tabel `passkeys` tetap tersedia: `id`; `user_id` FK users cascade; `name`; `credential_id` UQ; `credential` JSON; `last_used_at` timestamp N; timestamps; index user_id.

## 4. Constraint dan integritas yang benar-benar didefinisikan

1. FK dan delete action seperti dinyatakan per tabel di atas; banyak relasi bisnis memakai `restrictOnDelete`, actor memakai `nullOnDelete`, pasangan role permission memakai cascade hanya untuk role.
2. Unique kunci bisnis laporan, code permission/role/unit, public IDs, username/email, unit tim global, storage key, nomor revisi, pasangan item/batch, dan identitas source import.
3. PostgreSQL conditional CHECK: scope/unit assignment; source/lifecycle laporan; jenis/nilai rekomendasi; jenis lampiran; status review/final; nonnegative claim/review/recognized amounts. Migration utama tidak membuat CHECK rentang cross-table recognized amount <= baseline, keseluruhan total alokasi, seluruh child milik finding yang sama, atau workflow pointer yang stale.
4. Assignment aktif satu per user dijamin unique partial index PostgreSQL. Index unik active recommendation/finding yang pernah dibuat dihapus oleh migration 2026-11-21.
5. Foreign-key pointer `findings.current_*` nyata; pointer recommendations yang ditambahkan pada migration akhir adalah unsigned big integer nullable ber-index tanpa FK. Jangan menyamakan skema proposal lama dengan migration.

## 5. Tabel historis yang di-drop dan kolom yang berubah

- `employees` dan `employee_trainings`: tabel pegawai dihapus melalui migration `2026_12_02_000002`; `employee_trainings` sebelumnya dihapus 2026-11-07.
- `news_articles`, `documents`, `correspondence_items`, `correspondence_dispositions`: dihapus 2026-11-06.
- `finding_returns` tetap aktif pada urutan migration `up()` akhir; `down()` workflow hanya menghapusnya bila migration tersebut di-rollback.

Migration berikut juga membuang kolom yang pernah dirancang: `users.employee_id`, `employees.grade`; `finalization_batches.decision_source`, `external_result_date`, `external_result_reference`; kolom SLA awal pernah dicoba lalu drop, kemudian snapshot SLA baru `sla_pic_days`/`sla_thresholds` ditambahkan ke `finalization_items`. Kolom-kolom yang telah di-drop tidak dianggap aktif. Penghapusan historis tidak menyatakan ada/tidaknya data backup.

## 6. Validasi dan batas

Kamus ini diturunkan dari migration dan diuji terhadap migration upgrade serta tes PostgreSQL khusus. Database dev telah menerima migration snapshot review `2026_12_02_000004`; ini bukan pemeriksaan drift produksi. Source tidak selalu menjamin semua aturan lintas tabel pada DB constraint. Definisi bisnis dari nama field/status serta owner: **TBD — konfirmasi dengan tim**.
