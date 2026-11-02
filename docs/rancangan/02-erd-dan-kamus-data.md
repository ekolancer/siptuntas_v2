# SIP-TUNTAS: ERD dan Kamus Data

> **Perubahan 2 November 2026:** Relasi berlaku adalah satu laporan banyak temuan dan setiap temuan tepat satu saran aktif. Lihat [flowchart v3](05-flowchart-temuan-apip.md) dan [catatan perubahan](08-single-recommendation.md). Bagian banyak saran per temuan di bawah merupakan rancangan lama.


> **Perubahan alur 1 November 2026:** Untuk peran Verifikator, persetujuan Admin, pengembalian, dan Pernyataan Tuntas, gunakan [flowchart v2](05-flowchart-temuan-apip.md) dan [rencana perubahan](06-rencana-perbaikan-alur-temuan.md). Bagian terkait dalam dokumen awal ini bersifat historis; kontrak baru dan hasil pemeriksaan tersedia pada [validasi implementasi](07-validasi-alur-temuan.md).

Versi 1.0 | 27 Oktober 2026 | Status: rancangan teknis U berdasarkan keputusan K pada dokumen 01.

Dokumen ini merupakan model logis untuk ditinjau sebelum migration dibuat. Nama tabel/kolom dan pilihan ID adalah usulan teknis. Seluruh tabel tanpa prefix. Diagram dibagi per hubungan agar dapat dibaca tanpa satu gambar yang terlalu besar.

## 1. Konvensi dan keputusan teknis U

| ID        | Usulan                                                                                                                                                                                             |
| --------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| U-DATA-01 | ID internal UUID; waktu `timestamptz`; tanggal laporan `date`; nomor urut/revisi integer; JSONB hanya untuk snapshot/konteks yang memang bervariasi.                                               |
| U-DATA-02 | Nilai rupiah menggunakan `numeric(P,S)` dengan P/S ditetapkan T-02. API mengirim nominal sebagai string desimal; TypeScript tidak mengonversinya menjadi Number untuk hitungan uang.               |
| U-DATA-03 | Versi pengajuan, review, keputusan final, koreksi acuan, dan penutupan bersifat append-only. Pointer aktif dapat dipindahkan atau dikosongkan.                                                     |
| U-DATA-04 | Transaksi historis diarsipkan. Penghapusan fisik dibatasi untuk data draf yang tidak mempunyai riwayat dan mengikuti T-11.                                                                         |
| U-RBAC-01 | Rancangan awal satu role pada satu assignment scope aktif. Ini usulan kardinalitas role; keputusan satu scope sudah final, jumlah role harus ditetapkan pada T-10 sebelum migration akses dikunci. |
| U-DATA-05 | Satu akun aktif per pegawai diusulkan melalui unique employee_id; kardinalitas akun harus ditetapkan T-06.                                                                                         |

`M` = wajib, `N` = boleh null. Semua tabel mutable mempunyai `created_at`, `updated_at`, dan `lock_version` bila diperlukan. Tabel historis mempunyai waktu dan pelaksana, tanpa endpoint edit isi versi lama. Kamus berikut mencantumkan kolom domain minimum; field profil terperinci dipetakan pada T-12.

## 2. Organisasi, pegawai, dan akses

```mermaid
erDiagram
    organizational_units ||--o{ organizational_units : parent
    organizational_units ||--o{ employees : workplace
    employees ||--o| users : account
    users ||--o{ user_access_assignments : history
    organizational_units o|--o{ user_access_assignments : scope_unit
    roles ||--o{ user_access_assignments : assigned_role
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : granted_permission
    employees ||--o{ employee_trainings : training
```

### organizational_units

| Kolom                    | Tipe         | Null | Aturan                                                             |
| ------------------------ | ------------ | ---- | ------------------------------------------------------------------ |
| id                       | UUID PK      | M    | Identitas tetap, nama boleh berubah                                |
| parent_id                | UUID FK self | N    | Tidak boleh merujuk diri atau membentuk siklus                     |
| code                     | text         | M    | Unik, identitas master                                             |
| name                     | text         | M    | Nama unit                                                          |
| organization_level       | text         | M    | `eselon1`, `eselon2`; level lain melalui inventaris organisasi     |
| classification           | text         | M    | Minimal `general`, `inspectorate`; vocabulary diperluas terkontrol |
| is_active                | boolean      | M    | Unit nonaktif tidak dipakai untuk penugasan baru                   |
| valid_from / valid_until | date         | N    | Riwayat perubahan organisasi bila diperlukan                       |

Inspektorat I/II/III adalah record master Eselon II berklasifikasi inspectorate. Angka nama/ID tidak di-hardcode dalam policy. Klasifikasi inspectorate tidak membuat unit tersebut menjadi pihak yang diperiksa secara otomatis.

### employees dan employee_trainings

| Tabel              | Kolom minimum                                                                                                                                                                 | Aturan                                                                                                                        |
| ------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| employees          | id UUID PK; organizational_unit_id FK M; employee_number text N; name text M; position text N; grade text N; photo_asset_id FK N; is_active bool M; archived_at timestamptz N | NIP/nomor pegawai disimpan sebagai teks. Aturan unique nomor dan field dikonfirmasi T-12. Profil tidak berisi permission.     |
| employee_trainings | id UUID PK; employee_id FK M; name text M; organizer text N; training_year integer N; certificate_asset_id FK N; completed_at date N                                          | Riwayat diklat terpisah dari akun. Data lama seperti sertifikasi/SKP/pengalaman dipetakan tanpa menebak struktur bisnis baru. |

### users

| Kolom                     | Tipe           | Null | Aturan                                              |
| ------------------------- | -------------- | ---- | --------------------------------------------------- |
| id                        | UUID PK        | M    | Akun tidak menjadi pengganti identitas pegawai      |
| employee_id               | UUID FK        | M    | Satu akun per pegawai adalah U-DATA-05              |
| username                  | text           | M    | Unik dengan aturan normalisasi yang ditetapkan T-06 |
| email                     | text           | N    | Kewajiban/keunikan email ditetapkan T-06            |
| password                  | text           | M    | Hash password, tidak boleh masuk log                |
| is_active                 | boolean        | M    | Akun nonaktif ditolak pada request berikutnya       |
| two_factor_secret         | encrypted text | N    | Penyimpanan terenkripsi, bukan log/snapshot audit   |
| two_factor_recovery_codes | encrypted text | N    | Implementasi mengikuti fondasi autentikasi terpilih |
| two_factor_confirmed_at   | timestamptz    | N    | QR terbuat tidak sama dengan aktivasi selesai       |
| auth_version              | bigint         | M    | Versi untuk pembatalan sesi/refresh akses           |
| archived_at               | timestamptz    | N    | Arsip tidak menghilangkan identitas historis        |

Tabel session, password reset, jobs, failed jobs, dan cache mengikuti adapter Laravel terpilih pada T-01; tidak diwajibkan semua memakai DB. Referensi user pada audit memakai strategi retensi yang mempertahankan snapshot pelaksana bila akun diarsipkan.

### roles, permissions, role_permissions

| Tabel            | Kolom minimum                                                                                            | Aturan                                                                                                    |
| ---------------- | -------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| roles            | id UUID PK; code text unique M; name text M; description text N; is_active bool M; lock_version bigint M | Code adalah identitas konfigurasi. Policy tidak memberikan akses karena code tertentu.                    |
| permissions      | id UUID PK; code text unique M; module text M; description text M; resource_kind text M                  | Katalog tindakan dari modul aplikasi. Mengisi kode baru di DB tidak menciptakan endpoint atau fitur baru. |
| role_permissions | role_id FK; permission_id FK; created_at; created_by FK N                                                | PK pasangan role_id + permission_id; perubahan diaudit; pencabutan menginvalidasi cache akses.            |

### user_access_assignments

| Kolom         | Tipe         | Null | Aturan                                                                  |
| ------------- | ------------ | ---- | ----------------------------------------------------------------------- |
| id            | UUID PK      | M    | Identitas assignment disimpan pada audit keputusan                      |
| user_id       | UUID FK      | M    | Pemilik assignment                                                      |
| role_id       | UUID FK      | M    | U-RBAC-01, perlu penetapan T-10                                         |
| scope_type    | text         | M    | `global`, `audited_eselon1`, `audited_eselon2`, `handling_inspectorate` |
| scope_unit_id | UUID FK unit | N    | Wajib null untuk global; wajib berisi untuk scope lain                  |
| valid_from    | timestamptz  | M    | Awal berlaku                                                            |
| revoked_at    | timestamptz  | N    | Null berarti belum dicabut; request juga memeriksa valid_from           |
| assigned_by   | UUID FK user | N    | Bootstrap oleh sistem boleh null dengan actor_type system               |
| reason        | text         | M    | Alasan perubahan akses                                                  |

Unique partial index `user_id WHERE revoked_at IS NULL` membatasi satu assignment terbuka, termasuk assignment terjadwal agar tidak ada dua yang bersaing. Jadwal kompleks belum menjadi kebutuhan. CHECK pasangan scope/unit pada satu record; validasi level/klasifikasi unit dilakukan policy/service dan dapat diperkuat trigger. Pergantian assignment mencabut yang lama lalu membuat yang baru dalam satu transaksi dengan lock user. Role grants dan sesi/cache dibaca ulang sehingga hak lama tidak bertahan.

Scope per modul tidak boleh diasumsikan dari FK yang kebetulan ada. Scope temuan, scope data pegawai, scope audit, dan izin konfigurasi mempunyai resolver sumber daya masing-masing (dokumen 03).

## 3. Laporan, temuan, dan saran

```mermaid
erDiagram
    audit_reports ||--o{ findings : contains
    findings ||--o{ recommendations : contains
    findings ||--o{ finding_versions : content_history
    recommendations ||--o{ recommendation_versions : baseline_history
    organizational_units ||--o{ findings : audited_unit
    organizational_units ||--o{ findings : handling_inspectorate
    findings ||--o{ finding_assignment_histories : handling_history
```

### audit_reports

| Kolom                         | Tipe         | Null | Aturan                                                                               |
| ----------------------------- | ------------ | ---- | ------------------------------------------------------------------------------------ |
| id                            | UUID PK      | M    | Tidak berubah saat judul/tanggal dikoreksi                                           |
| source                        | text         | M    | APIP, BPK, BPKP                                                                      |
| report_date                   | date         | M    | Bagian identitas bisnis                                                              |
| title                         | text         | M    | Judul tampilan asli                                                                  |
| normalized_title              | text         | M    | Huruf kecil, trim, spasi berulang disatukan; kebijakan normalisasi satu implementasi |
| report_number                 | text         | N    | Informasi dokumen, bukan FK penggabungan                                             |
| issuer                        | text         | N    | Informasi penerbit jika tersedia                                                     |
| audit_year                    | integer      | N    | Informasi periode audit                                                              |
| report_link / assignment_link | text         | N    | Tautan LHP/ST jika tersedia; tautan bertoken disanitasi di log                       |
| lifecycle_status              | text         | M    | `open` atau `closed`; kelayakan close dihitung                                       |
| lock_version                  | bigint       | M    | Bertambah saat perubahan agregat relevan                                             |
| archived_at                   | timestamptz  | N    | Kebijakan arsip T-11                                                                 |
| created_by                    | UUID FK user | N    | Actor sistem dibedakan pada audit                                                    |

UNIQUE `(source, report_date, normalized_title)` berlaku untuk seluruh record termasuk arsip pada rancangan awal U. Koreksi yang menimbulkan benturan ditolak; pemulihan arsip lebih tepat daripada duplikasi. Kebijakan pengecualian duplikasi yang sah perlu perubahan spesifikasi, bukan mengabaikan unique constraint secara diam-diam.

### findings

| Kolom                     | Tipe            | Null | Aturan                                                                                    |
| ------------------------- | --------------- | ---- | ----------------------------------------------------------------------------------------- |
| id                        | UUID PK         | M    | Identitas tetap                                                                           |
| audit_report_id           | UUID FK         | M    | Tidak memindahkan temuan antar laporan melalui edit biasa                                 |
| audited_unit_id           | UUID FK unit    | M    | Unit yang diperiksa; detail tingkat organisasi ditetapkan input                           |
| handling_unit_id          | UUID FK unit    | M    | Satu inspektorat Eselon II aktif                                                          |
| title / description       | text            | M/N  | Substansi temuan                                                                          |
| original_amount           | numeric(P,S)    | N    | Nilai temuan pertama dicatat, immutable setelah pencatatan                                |
| initial_btl_amount        | numeric(P,S)    | N    | Sama dengan original_amount saat pencatatan; historis, tidak menjadi sisa aktif           |
| effective_baseline_amount | numeric(P,S)    | N    | Acuan keuangan setelah koreksi yang berlaku; semua koreksi berversi                       |
| content_version           | integer         | M    | Bertambah ketika substansi/acuan/unit diperiksa berubah                                   |
| lock_version              | bigint          | M    | Optimistic concurrency token                                                              |
| business_status           | text projection | M    | BTL awal, lalu BSS/SS hanya jika mempunyai final berlaku; dapat dihitung dari final aktif |
| current_submission_id     | UUID FK         | N    | Pengajuan terbaru yang sudah disubmit                                                     |
| current_review_id         | UUID FK         | N    | Review berlaku yang sudah disubmit                                                        |
| current_finalization_id   | UUID FK         | N    | Kumpulan final berlaku                                                                    |
| archived_at               | timestamptz     | N    | Arsip sesuai T-11                                                                         |

`business_status` dapat disimpan sebagai projection yang dihitung ulang dalam transaksi atau dihitung saat query. Sumber kebenaran tetap hubungan versi. `work_stage` dihitung: awaiting_evidence, awaiting_review, awaiting_finalization, atau assessed. Pada revisi yang membatalkan final, status kembali BTL/proses dengan penanda penilaian perlu diulang, sementara keputusan sebelumnya tampil sebagai riwayat. Ini adalah U-WF-02 untuk mencegah SS lama terlihat sebagai SS aktif.

Konsistensi nilai temuan direkonsiliasi dengan jumlah alokasi saran keuangan. Sebuah temuan dapat menampung saran nonkeuangan tanpa menambahkan rupiah; perlakuan campuran tidak menghasilkan status baru.

### recommendations dan recommendation_versions

| Tabel                        | Kolom minimum                                                                                                                                                                                               | Aturan                                                                                                                                   |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| recommendations              | id UUID PK; finding_id FK M; sequence integer M; content text M; kind text M; original_baseline_amount numeric N; effective_baseline_amount numeric N; content_version integer M; archived_at timestamptz N | kind financial/nonfinancial. Financial membutuhkan acuan valid; nonfinancial kedua nominal null. Identitas saran tetap ketika dikoreksi. |
| recommendation_versions      | id UUID PK; recommendation_id FK M; version integer M; finding_content_version integer M; content text M; kind text M; baseline_amount numeric N; reason text M; recorded_by FK N; created_at timestamptz M | UNIQUE recommendation_id + version. Isi versi dipakai saat membaca keputusan lama.                                                       |
| finding_versions             | id UUID PK; finding_id FK M; version integer M; snapshot jsonb M; reason text M; recorded_by FK N; created_at timestamptz M                                                                                 | UNIQUE finding_id + version. Snapshot mengacu versi saran dan nilai acuan; tidak menyimpan secret atau seluruh payload request.          |
| finding_assignment_histories | id UUID PK; finding_id FK M; old_handling_unit_id FK N; new_handling_unit_id FK M; changed_by FK N; reason text M; created_at timestamptz M                                                                 | Perubahan penanggung jawab tidak menaikkan content_version, tetapi menaikkan lock_version dan memperbarui scope.                         |

Versi pertama merekam nilai asli. Koreksi menaikkan versi dan mengubah effective_baseline, tanpa menghapus original_baseline. Jika koreksi menghapus/menambah saran, versi temuan menyimpan daftar saran sebelum/sesudah; penilaian aktif seluruh temuan terkait harus diulang. Nominal nol sebagai nilai acuan keuangan perlu ditetapkan T-02; nominal nonkeuangan tidak diganti angka nol agar tidak tercampur dalam rekap.

## 4. Pengajuan dan bukti

```mermaid
erDiagram
    findings ||--o{ evidence_submissions : revisions
    evidence_submissions ||--o{ submission_items : per_recommendation
    recommendations ||--o{ submission_items : supported_claim
    evidence_submissions ||--o{ submission_attachments : attachments
    file_assets o|--o{ submission_attachments : uploaded_file
    submission_items ||--o{ attachment_item_links : evidence_for
    submission_attachments ||--o{ attachment_item_links : supports
```

| Tabel                  | Kolom minimum                                                                                                                                                                                                                 | Aturan                                                                                                                                       |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| evidence_submissions   | id UUID PK; finding_id FK M; revision_no integer M; finding_content_version integer M; status text M; submitted_by FK N; submitted_at timestamptz N; general_description text N; supersedes_id FK self N                      | UNIQUE finding_id + revision_no; status draft/submitted. Hanya submitted menjadi current_submission. Versi submitted immutable.              |
| submission_items       | id UUID PK; submission_id FK M; recommendation_id FK M; recommendation_version integer M; claimed_amount numeric N; followup_description text M                                                                               | UNIQUE submission_id + recommendation_id; saran harus milik finding yang sama; nonkeuangan claimed_amount null.                              |
| file_assets            | id UUID PK; storage_disk text M; storage_key text unique M; original_name text M; mime_type text M; size_bytes bigint M; checksum text M; uploaded_by FK N; scan_status text M; access_class text M; created_at timestamptz M | Bukti disimpan privat. Storage key tidak dibentuk dari nama file bebas; hasil upload belum tentu boleh dipakai sebelum validasi.             |
| submission_attachments | id UUID PK; submission_id FK M; kind text M; file_asset_id FK N; external_url text N; description text M; created_by FK N                                                                                                     | CHECK tepat satu file_asset atau URL sesuai kind file/link; URL HTTP/HTTPS; metadata tidak membuktikan layanan eksternal benar-benar dibuka. |
| attachment_item_links  | attachment_id FK; submission_item_id FK                                                                                                                                                                                       | PK pasangan. Keduanya wajib dalam pengajuan sama. Mendukung satu lampiran untuk beberapa saran tanpa menggandakan nominal.                   |

Berkas gagal/unggahan sementara mempunyai lifecycle dan pembersihan terpisah. Transaksi DB tidak dapat me-rollback object storage; U-FILE-01 memakai upload sementara, validasi, commit referensi, dan pembersihan orphan. Akses lampiran memeriksa scope temuan, permission, scan status, serta audit saat setiap unduhan.

Mengganti URL, deskripsi substantif, nominal, atau lampiran pada pengajuan submitted menghasilkan pengajuan baru. Penghapusan lampiran historis hanya melalui kebijakan retensi yang disepakati; revisi biasa tidak menghapus barang bukti lama.

## 5. Review dan finalisasi

```mermaid
erDiagram
    evidence_submissions ||--o{ review_batches : reviewed_revision
    review_batches ||--o{ review_items : all_recommendations
    recommendations ||--o{ review_items : assessed_item
    review_batches ||--o{ finalization_batches : verified_review
    finalization_batches ||--o{ finalization_items : decisions
    review_items ||--o{ finalization_items : decision_basis
    findings ||--o{ assessment_invalidations : loss_of_validity
```

| Tabel                    | Kolom minimum                                                                                                                                                                                                                  | Aturan                                                                                                                                                                                           |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| review_batches           | id UUID PK; finding_id FK M; submission_id FK M; finding_content_version integer M; revision_no integer M; status text M; reviewed_by FK N; reviewed_at timestamptz N; supersedes_id FK self N                                 | Kumpulan review lengkap seluruh saran saat submit (U-WF-01). UNIQUE finding_id + revision_no.                                                                                                    |
| review_items             | id UUID PK; review_batch_id FK M; recommendation_id FK M; recommendation_version integer M; recommended_status text M; reviewed_amount numeric N; review_description text M                                                    | UNIQUE batch + recommendation; recommended_status SS/BSS; acuan harus sesuai versi pengajuan.                                                                                                    |
| finalization_batches     | id UUID PK; finding_id FK M; review_batch_id FK M; finding_content_version integer M; revision_no integer M; finalized_by FK N; finalized_at timestamptz M; assignment_snapshot jsonb M; request_id UUID M                     | Kumpulan keputusan final atomik. UNIQUE finding_id + revision_no. Pelaksana tidak ditulis sebagai role Admin tetap.                                                                              |
| finalization_items       | id UUID PK; finalization_batch_id FK M; review_item_id FK M; recommendation_id FK M; recommendation_version integer M; final_status text M; recognized_amount numeric N; amount_source text M; verification_description text M | UNIQUE batch + recommendation. SS financial: source review, nominal persis dari review aktif. BSS financial: source manual, nominal wajib. Nonfinancial: source not_applicable dan nominal null. |
| assessment_invalidations | id UUID PK; finding_id FK M; invalidated_review_id FK N; invalidated_finalization_id FK N; cause_type text M; cause_id UUID N; reason text M; actor_id FK N; created_at timestamptz M                                          | Merekam mengapa penilaian tidak berlaku; pointer aktif dikosongkan dalam transaksi yang sama. Versi keputusan tidak ditimpa.                                                                     |

Keberlakuan final membutuhkan rantai: finding.content_version cocok, current_submission cocok, review adalah current_review, dan final adalah current_finalization. Semua item saran harus ada dan versi saran cocok. Pointer atau `is_current` saja tidak cukup jika rantai rujukannya tidak valid.

Tidak ada penjumlahan nominal dari seluruh review/finalization_batches. Projection aktif memakai batch terbaru yang masih berlaku. Ketika tidak ada final berlaku, tampilkan status nilai belum final, dan pisahkan nilai historis dari nilai aktif.

## 6. Penutupan, pembukaan kembali, dan audit

```mermaid
erDiagram
    audit_reports ||--o{ report_lifecycle_events : history
    report_lifecycle_events ||--o{ report_event_findings : snapshot_members
    findings ||--o{ report_event_findings : affected_or_snapshot
    users o|--o{ audit_logs : actor
    user_access_assignments o|--o{ audit_logs : authority_context
```

| Tabel                   | Kolom minimum                                                                                                                                                                                                                                                                                                                                                                                                                                                    | Aturan                                                                                                                                          |
| ----------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| report_lifecycle_events | id UUID PK; audit_report_id FK M; action text M; from_status text M; to_status text M; actor_id FK N; reason text M; report_version bigint M; request_id UUID M; created_at timestamptz M                                                                                                                                                                                                                                                                        | action closed/reopened. Semua event append-only. Close snapshot merekam semua temuan dan final yang mendasari close.                            |
| report_event_findings   | event_id FK; finding_id FK; finalization_batch_id FK N; content_version integer M; is_affected bool M; snapshot jsonb M                                                                                                                                                                                                                                                                                                                                          | PK event + finding. Reopen memuat temuan terdampak; snapshot penutupan memuat semua temuan.                                                     |
| audit_logs              | id UUID PK; occurred_at timestamptz M; actor_user_id FK N; actor_type text M; actor_snapshot jsonb M; assignment_id FK N; authority_snapshot jsonb N; module text M; action text M; result text M; resource_type text N; resource_id UUID N; report_id UUID N; finding_id UUID N; handling_unit_id UUID N; request_id UUID M; route_name text N; http_method text N; response_status integer N; sanitized_changes jsonb N; reason text N; client_context jsonb N | Tidak cascade dari user atau objek. result succeeded/failed/denied. Korelasi job boleh memakai job_id/correlation_id dalam konteks tersanitasi. |

Relasi resource audit bersifat referensi historis, bukan kewajiban FK cascade. Bila FK actor menggunakan SET NULL, actor_snapshot mempertahankan konteks minimum yang diizinkan retensi. Berita/dokumen/surat dapat memakai resource_type/id generik pada audit.

Hak INSERT audit aplikasi dipisahkan dari hak UPDATE/DELETE. Maintenance retensi memakai identitas operasional terpisah. Ini mengurangi perubahan melalui akun aplikasi, tanpa klaim log lokal mustahil diubah oleh administrator DB.

## 7. Tabel modul pendukung

| Tabel                       | Kolom minimum                                                                                                                                   | Catatan U / T                                                                                                                |
| --------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| news_articles               | id; title; slug unique; excerpt; body; cover_asset_id FK N; author_id FK N; publication_status; published_at; archived_at                       | HTML/rich text disanitasi; draft/published dan alur persetujuan ditetapkan T-12.                                             |
| documents                   | id; title; description; file_asset_id FK N; external_url N; visibility; publication_status; created_by; archived_at                             | Dokumen publik berbeda dari evidence privat; XOR file/link bila fitur memilih salah satu.                                    |
| correspondence_items        | id; direction; letter_number; letter_date; sender; recipient; subject; organizational_unit_id FK N; file_asset_id FK N; created_by; archived_at | Kamus arah incoming/outgoing dan kebutuhan unit ditetapkan T-12. Tidak otomatis menjanjikan workflow persuratan lengkap.     |
| correspondence_dispositions | id; correspondence_item_id FK; target_unit_id FK; instructions; created_by; created_at                                                          | Sesuai kebutuhan disposisi yang terverifikasi saat inventaris.                                                               |
| site_settings               | key PK; value jsonb N; encrypted_value text N; is_secret bool; schema_version; updated_by; updated_at                                           | Rahasia tidak disalin ke value biasa atau audit before/after. Kelompok SMTP, tema, identitas, keamanan, retensi, monitoring. |
| security_policy_versions    | id; version unique; totp_required bool default false; effective_at; changed_by FK N; reason; created_at                                         | Versi policy mengikat sesi yang dibuat sesudah kebijakan berlaku.                                                            |
| export_jobs                 | id; requested_by FK; assignment_id FK; resource_kind; filters jsonb; status; result_asset_id FK N; expires_at; request_id; created_at           | Revalidasi permission dan scope saat execute dan download; filter tidak boleh memperluas assignment terkini.                 |
| monitoring_checks           | id; check_code; status; checked_at; expires_at; sanitized_details jsonb                                                                         | Opsional sebagai indeks tampilan; log operasional utama tetap dapat ditulis saat DB gagal.                                   |

Tabel `system_logs` tidak wajib. Log Monolog terstruktur ke kanal di luar ketergantungan tunggal DB. Audit dan log operasional mempunyai retensi, akses, serta tujuan berbeda.

## 8. Constraint dan integritas

| ID    | Invariant                                                   | Penegakan U                                                                                 |
| ----- | ----------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| DB-01 | Satu assignment terbuka per user                            | Unique partial index + lock user saat pergantian                                            |
| DB-02 | Scope global tanpa unit, scope organisasi dengan unit valid | CHECK pasangan field; service/trigger memeriksa organisasi                                  |
| DB-03 | Laporan unik menurut K-24                                   | Unique source + report_date + normalized_title                                              |
| DB-04 | Saran/pengajuan/review/final milik temuan yang sama         | Composite FK yang relevan + validasi transaksi; jangan hanya percaya ID dari form           |
| DB-05 | Satu item per saran per batch                               | Unique batch_id + recommendation_id                                                         |
| DB-06 | Nonfinancial tanpa nominal                                  | CHECK kind dan amount pada record yang mempunyai kind; lintas tabel melalui service/trigger |
| DB-07 | Nilai diakui nonnegatif dan tidak melampaui acuan           | CHECK nonnegatif; perbandingan lintas versi di service/trigger                              |
| DB-08 | Rekonsiliasi alokasi saran dan nilai temuan                 | Aggregate validation dalam transaksi sebelum finalisasi                                     |
| DB-09 | Final merujuk review/submission/content berlaku             | Revalidasi seluruh rantai di service, lock dan version token                                |
| DB-10 | Tidak ada perubahan bisnis pada laporan tertutup            | Semua mutasi mengambil report lock lebih dahulu dan memeriksa status                        |
| DB-11 | Audit sukses menyertai perubahan kritis                     | Satu transaksi; gagal insert audit menggagalkan perubahan                                   |
| DB-12 | Riwayat tidak hilang karena parent dihapus                  | FK RESTRICT/SET NULL sesuai domain; tidak CASCADE ke versi/audit bisnis                     |

CHECK PostgreSQL tidak dipakai untuk mengklaim validasi agregat lintas record. Constraint lokal, relasi FK, dan service transaksi mempunyai tanggung jawab berbeda. Migration harus mempunyai bukti pengujian nyata pada PostgreSQL target.

## 9. Strategi perubahan bersamaan U

Urutan lock konsisten: report, finding (ID terurut bila lebih dari satu), lalu data turunannya. Setiap mutasi bisnis temuan mengambil lock laporan terlebih dahulu agar tidak berlomba dengan close/reopen. Setelah lock, service membaca ulang status, akses, dan token versi.

Pengguna tetap dapat mengerjakan temuan secara independen. Lock ini hanya menserialkan commit singkat pada satu laporan; aplikasi tidak menunggu temuan lain selesai untuk menerima pengajuan. Kontensi diukur pada P-8; optimasi lock lebih rinci hanya setelah pembuktian invariant yang sama.

Close: lock laporan, cek versi, baca seluruh temuan tanpa pembatas scope parsial untuk pemeriksaan internal, pastikan scope pelaksana mencakup semuanya, validasi final SS terkini, tulis event/snapshot/audit, lalu commit. Penambahan temuan, koreksi, dan revisi bukti memakai protokol lock yang sama.

## 10. Indeks dan projection awal U

- findings: audit_report_id; audited_unit_id; handling_unit_id; archived_at, dengan composite index berdasarkan pola query yang diuji.
- audit_reports: unique identitas bisnis; source + report_date untuk daftar.
- recommendations: finding_id + sequence.
- evidence_submissions: finding_id + revision_no; status + submitted_at bila diperlukan antrean.
- review/finalization batches: finding_id + revision_no; FK submission/review.
- audit_logs: occurred_at; request_id; actor + occurred_at; resource_type + resource_id; handling_unit_id + occurred_at sesuai query akses.
- Riwayat laporan/penugasan: parent ID + created_at.

Dashboard tidak memakai tabel rekap manual lama sebagai sumber kebenaran. Bila projection/cache dipakai, kuncinya memasukkan scope dan filter, serta invalidasi mengikuti perubahan versi. Partition audit dan indeks tambahan dipilih setelah T-04/T-08; tidak dibuat hanya karena dianggap umum diperlukan.

## 11. Metrik yang dihitung

| Metrik                  | Sumber                                                                                                                            |
| ----------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| Jumlah laporan terlihat | DISTINCT report dari himpunan temuan yang diizinkan; laporan baru tanpa temuan mengikuti creator/policy U sebelum T-11 ditetapkan |
| Jumlah temuan           | COUNT finding aktif yang diizinkan; terpisah dari jumlah temuan administratif legacy                                              |
| Jumlah saran            | COUNT recommendation aktif dari temuan yang diizinkan                                                                             |
| Nilai awal              | Satu lapis alokasi saran, direkonsiliasi dengan induk                                                                             |
| Nilai diakui            | SUM item finalization aktif dan berlaku                                                                                           |
| Sisa                    | SUM sisa saran keuangan yang final; bagian belum final ditampilkan terpisah                                                       |
| Temuan selesai          | Semua saran final SS berlaku                                                                                                      |
| Laporan eligible        | Ada temuan, semuanya selesai, laporan masih open                                                                                  |

Rincian definisi jumlah administratif lama tetap T-08. Rekap untuk pengguna parsial selalu diberi konteks cakupannya; angka seluruh laporan hanya ditampilkan bila policy mengizinkan.

## 12. Pemeriksaan sebelum migration dikunci

Tim harus menetapkan T-01, T-02, T-06, T-10, dan T-11; memastikan semua FK/pointer aktif mempunyai validasi kepemilikan; menguji loop organisasi, duplicate report, race assignment, nominal eksak, dan lock close melawan pengajuan. Model ini tidak boleh diperlakukan sebagai DDL produksi yang sudah lolos pengujian.
