# Tes yang sebelumnya dilewati — 4 Desember 2026

Pada validasi sebelumnya terdapat 24 tes dilewati: 13 administrasi karena flag PostgreSQL khusus belum diaktifkan, serta 11 registrasi/verifikasi email karena fitur tersebut nonaktif. Daftar berikut memakai nama lama agar dapat dicocokkan dengan laporan sebelumnya.

## AdministrationTest (13 tes)

- `test_secret_settings_are_encrypted_and_never_returned_in_snapshot`
- `test_user_without_permission_cannot_create_role_even_with_global_scope`
- `test_create_account_requires_employee_and_hashes_password`
- `test_last_effective_access_manager_cannot_be_disabled_after_renaming`
- `test_smtp_secret_is_not_exposed_by_settings_screen`
- `test_organization_validation_accepts_seeded_hierarchy_and_protects_root`
- `test_organization_seeder_preserves_existing_changes_on_repeat`
- `test_organization_filter_includes_ancestor_context_in_tree_order`
- `test_organization_lifecycle_preserves_children_and_allows_unused_leaf_deletion`
- `test_active_employee_blocks_unit_deactivation_through_both_paths`
- `test_tree_pagination_keeps_large_branches_whole`
- `test_legacy_root_can_be_edited_when_other_roots_exist`
- `test_active_scope_assignment_blocks_deactivation_and_preserves_history`

## EmailVerificationTest (7 tes)

- `test_email_verification_screen_can_be_rendered`
- `test_unverified_users_are_redirected_to_the_email_verification_prompt`
- `test_email_can_be_verified`
- `test_email_is_not_verified_with_invalid_hash`
- `test_email_is_not_verified_with_invalid_user_id`
- `test_verified_user_is_redirected_to_dashboard_from_verification_prompt`
- `test_already_verified_user_visiting_verification_link_is_redirected_without_firing_event_again`

## RegistrationTest (2 tes)

- `test_registration_screen_can_be_rendered`
- `test_new_users_can_register`

## VerificationNotificationTest (2 tes)

- `test_sends_verification_notification`
- `test_does_not_send_verification_notification_if_email_is_verified`

## Perbaikan

- Tes administrasi umum menggunakan `RefreshDatabase` dan dapat dijalankan pada suite utama. Fixture pegawai yang telah dihapus diganti dengan akun mandiri dan penugasan tim verifikator. Pemeriksaan enkripsi, hashing, otorisasi, proteksi pengelola terakhir, hierarki, pagination, dan riwayat tetap dijalankan.
- Dua tes registrasi sekarang memverifikasi bahwa halaman dan POST registrasi publik tertutup serta tidak menciptakan akun.
- Tujuh tes verifikasi email sekarang memverifikasi kontrak fitur yang nonaktif: prompt/tautan tertutup, tidak mengubah email pengguna, tidak mengirim event Verified, dan tidak memaksa pengguna ke fitur nonaktif. Tautan pengujian ditandatangani dan validitas signature diperiksa sebelum permintaan.
- Dua tes notifikasi verifikasi memeriksa endpoint tertutup dan tidak mengirim notifikasi, baik untuk pengguna terverifikasi maupun belum terverifikasi.
- Konfigurasi aplikasi produksi tidak diubah untuk mengaktifkan registrasi/verifikasi email.
- Suite PostgreSQL terpisah menguji administrasi, constraint, transaksi, lock laporan, lock keanggotaan tim, dan reservasi unit yang tumpang tindih.
- Bootstrap tes memeriksa nama database PostgreSQL aktual berakhiran `_test` sebelum trait tes menjalankan migrasi. URL database kosong dipaksakan pada suite PostgreSQL agar tidak mewarisi URL aplikasi.
- CI utama gagal jika ada tes dilewati. Job PostgreSQL memiliki service database khusus dan juga gagal untuk skip, warning, atau risky test.

## Menjalankan ulang

```sh
composer ci:check
DB_DATABASE=sip_tuntas_test composer test:postgres
```

Perintah kedua hanya boleh diarahkan ke database pengujian terpisah: suite melakukan migrasi fresh. Database tersebut harus sudah tersedia dan kredensial koneksinya dikonfigurasi. Jangan gunakan database aplikasi.

Validasi lokal terakhir sebelum pemeriksaan CI penutup: suite utama 219/219 lulus tanpa skip; suite PostgreSQL 25/25 lulus tanpa skip, warning, atau risky test. Sebanyak 13 tes administrasi dijalankan pada kedua suite; 12 tes PostgreSQL merupakan pengujian tambahan. Database sementara terpisah digunakan untuk pengujian PostgreSQL.
