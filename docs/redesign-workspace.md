# Redesign ruang kerja: catatan historis dan batas source saat ini

| Metadata   | Nilai                                                                                                                       |
| ---------- | --------------------------------------------------------------------------------------------------------------------------- |
| Diperbarui | 2026-11-23                                                                                                                  |
| Status     | Dokumen historis; audit/roadmap tidak menyatakan seluruh redesign aktif                                                     |
| Pemilik    | TBD                                                                                                                         |
| Terkait    | [Custom layout](./panduan-custom-layout.md), [Design system](./design-system.md), [Redesign laporan](./redesign-laporan.md) |

Dokumen ini menyimpan arah dan hasil pekerjaan terdahulu. Klaim implementasi/browser di bawah tidak diverifikasi ulang pada tanggal pembaruan; browser checks **not run**.

## Audit awal, 4 November 2026

- Stack: Laravel, Inertia, Vue 3, Tailwind 4, Reka UI. Gunakan primitive yang sudah tersedia, dengan tampilan khusus SIP-TUNTAS.
- Identitas: Instrument Sans, violet `#7627e8`, latar abu kebiruan. Pertahankan logo, warna merek, route, nama navigasi utama, permission, urutan field dan endpoint.
- Area terlindungi: Dashboard, Reports, Findings, shell/sidebar/header bersama, CSS global lama dan komponen domain yang dipakai ketiganya.
- Admin/Index melayani direktori organisasi, pegawai, diklat, akun, role, berita, dokumen, surat, disposisi, audit dan log. Kustomisasi lokal direktori serta aksi akun sudah ada dan harus dipertahankan.
- Pengaturan akun dan autentikasi masih memakai susunan starter, sebagian teks berbahasa Inggris. Portal memiliki daftar informasi tanpa pengelompokan visual yang kuat.
- Utang visual: radius kecil dan garis berat, hierarki judul berulang, detail generik berupa JSON, pengaturan aplikasi panjang tanpa navigasi bagian, dialog selain akun tidak selalu memiliki tombol tutup.
- Metadata Inertia Head dan URL publik dipertahankan. Tidak ada migrasi SEO atau perubahan slug.

## Arah desain

Redesign overhaul visual dengan data dan kontrak aplikasi tetap. DESIGN_VARIANCE 4, MOTION_INTENSITY 3, VISUAL_DENSITY 5. Tipografi Instrument Sans mempertahankan identitas; violet menjadi aksen tindakan; permukaan tenang dan garis lembut mengurangi beban saat membaca data.

- Judul, tujuan halaman, lalu aksi utama membentuk urutan perhatian.
- Konten, toolbar dan detail dipisah dengan ruang, bukan dekorasi.
- Radius panel 16px, kontrol 10px, badge 6px. Elevasi hanya untuk dialog/menu.
- Form mempertahankan urutan field; navigasi bagian membantu menelusuri konfigurasi panjang.
- Tema terang/gelap memakai token semantik lokal, bukan mengganti token global.
- Gerak terbatas pada feedback hover/focus/active dan transisi state.
- Portal informasi mengutamakan berita dan dokumen nyata; tidak menambahkan foto, angka, testimoni atau ilustrasi rekaan.

## Urutan implementasi dan verifikasi

1. Fondasi visual terbatas pada root `premium-surface`; Page hanya dipakai Admin, Operations dan Platform.
2. Direktori generik dan dialog Admin, tanpa menimpa kustomisasi lokal.
3. Pengaturan aplikasi/akun serta autentikasi.
4. Portal informasi dan detail publik.
5. Build, pemeriksaan tipe, tes fitur yang relevan dan inspeksi browser. Bandingkan area terlindungi serta cek mobile, tema dan keyboard.

Antislop dipilih dalam mode after. Audit hasil disimpan terpisah; perbaikan berdasarkan audit menunggu nomor temuan yang dipilih pengguna.

## Implementasi

- CSS lokal `premium-workspace.css`, aktif melalui `premium-surface`. Tidak mengubah token global.
- Admin: konteks fitur, aksi dengan nama objek, register khusus berita/dokumen/surat/disposisi, detail berstruktur, dialog tersendiri, menu pilihan/aksi, kalender dan validasi custom.
- Pengaturan aplikasi: navigasi ke kelompok konfigurasi, penjelasan kelompok, swatch hex tanpa color picker native dan area penyimpanan dengan konteks audit.
- Pengaturan akun: navigasi berikon dan deskripsi, formulir berhierarki, pilihan tema, teks Indonesia, dialog TOTP yang disesuaikan.
- Autentikasi: susunan desktop dua area, susunan ponsel satu kolom, konteks penggunaan, validasi custom dan navigasi kembali ke portal.
- Portal: header konsisten, berita terbaru dan dokumen pilihan, daftar/detail khusus. Tautan memakai helper route terdaftar `/konten-publik/...`; tidak menambahkan atau mengubah route.
- Pemilih berkas tetap menggunakan dialog sistem operasi setelah tombol custom ditekan. Input, kalender, menu dan dialog aplikasi memiliki tampilan khusus; semantik HTML dan primitive aksesibel tetap digunakan.

## Bukti verifikasi

| Pemeriksaan                                                                         | Hasil                                                                                                                          |
| ----------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| `npm run build:ssr`                                                                 | Lulus, build client dan SSR                                                                                                    |
| `npm run types:check`                                                               | Lulus                                                                                                                          |
| `vp lint` pada file frontend yang diubah                                            | Lulus                                                                                                                          |
| `php artisan test --compact`                                                        | 103 tes: 87 lulus, 16 dilewati, 831 assertion                                                                                  |
| `git diff --check`                                                                  | Lulus                                                                                                                          |
| Diff Dashboard, Reports, Findings, app.css, report-workspace.css, sidebar dan shell | Tidak berubah                                                                                                                  |
| Dashboard setelah mengunjungi halaman redesign                                      | Tidak memiliki elemen `.premium-surface`                                                                                       |
| Browser 390px                                                                       | Pengaturan, akun, portal dan autentikasi yang diperiksa tidak meluber horizontal                                               |
| Browser 1440px                                                                      | Direktori, formulir dialog dan pengaturan diperiksa                                                                            |
| Tema terang/gelap                                                                   | Diperiksa; preferensi pengguna dikembalikan ke Sistem                                                                          |
| Kontras berbasis computed style                                                     | Direktori akun 36 elemen teks per tema, pengaturan tampilan 13 elemen gelap: tidak ditemukan rasio di bawah AA pada sampel ini |
| Kalender                                                                            | Memilih tanggal mengisi model; `2026-02-31` invalid, `2026-02-28` valid                                                        |
| Validasi custom                                                                     | Pilihan pegawai dan nama wajib ditandai, fokus ke kontrol terlihat, pesan tidak terbawa saat dialog dibuka kembali             |
| Keyboard                                                                            | Escape menutup pilihan sebelum dialog, fokus kembali ke trigger                                                                |
| Portal                                                                              | Navigasi daftar berita dan dokumen berhasil setelah tautan lama diperbaiki                                                     |

Tidak ada penyimpanan data bisnis, pengiriman email, perubahan credential, permission atau publikasi dalam pemeriksaan browser. Tes backend menggunakan konfigurasi pengujian repository. Tes yang dilewati tidak dianggap lulus.

Pemeriksaan visual belum mencakup semua kombinasi role/data, halaman konten internal yang tidak tersedia bagi sesi saat ini, halaman keamanan setelah konfirmasi password, serta detail portal karena belum ada publikasi. Lighthouse dan Core Web Vitals belum diukur. Peringatan hydration pada sidebar mobile dicatat dalam audit terpisah.

## Perbaikan popup aksi dan alasan perubahan

- Reproduksi: buka Akun pengguna, Aksi, Ubah data; ketik `Perbaikan identitas` per karakter pada `#change-reason`. Sebelum perbaikan, nilai kembali kosong. Pengisian sekaligus dengan `fill()` tidak memunculkan kegagalan ini.
- Penyebab: pemakai memberikan `value` dan listener `input`, sedangkan FormTextarea mengendalikan elemen melalui model internal. Nilai internal yang tidak terikat menimpa hasil pengetikan pada render berikutnya.
- Perbaikan lokal Admin: gunakan `v-model` untuk textarea dinamis dan alasan perubahan. Komponen FormTextarea bersama tidak diubah, sehingga laporan dan temuan tetap terisolasi.
- Bukti regresi browser: pengetikan per karakter yang sama menghasilkan `Perbaikan identitas`, pemeriksaan nilai DOM lulus. Tidak ada penyimpanan perubahan akun selama pemeriksaan.
- Dialog Admin disusun ulang menjadi header tetap, area konten yang dapat digulir, identitas objek, dampak tindakan, konfigurasi, alasan audit dan footer tindakan. Dialog laporan/temuan tidak memakai komponen ini.
- Permission role memperoleh pencarian berdasarkan kode atau label Indonesia, kelompok yang dapat dibuka/tutup, dan jumlah pilihan. Kode serta ID permission tetap; pencarian tidak mengubah pilihan dan Enter tidak mengirim formulir.
- Browser memverifikasi editor pengguna, penugasan akses, pencarian permission `berita`, hasil kosong, buka/tutup kelompok, serta Batal. Pada viewport 390px, lebar dokumen 390px dan dialog 374px. Preferensi viewport dikembalikan sesudah pemeriksaan.
- Build client/SSR, pemeriksaan tipe, lint file terkait dan diff whitespace lulus. Tes terarah Administration/ProfileUpdate: 10 lulus, 5 dilewati, 88 assertion.
- Tidak ada perubahan credential, role, permission, pengarsipan atau data bisnis yang disimpan melalui browser. Penyimpanan tindakan tetap menggunakan endpoint dan aturan backend sebelumnya.

### Koreksi payload alasan perubahan

Pengujian pengetikan sebelumnya belum membuktikan pengiriman alasan ke server. Setelah laporan validasi `reason` wajib meskipun textarea berisi, reproduksi dengan useForm terpasang menunjukkan `form.reason` terisi tetapi `form.data().reason` tidak ada. Inertia menyusun data dari key defaults; formulir editor dimulai dengan objek kosong dan defaults field dinamis belum memasukkan `reason`.

`reason` sekarang didaftarkan pada initializer dan dikosongkan dalam defaults saat membuka editor. Harness Node mengeksekusi initializer dan fungsi openEditor yang diekstrak dari source aktual, memakai useForm asli, dan menangkap pemanggilan router tanpa jaringan: alasan serta nama ada dalam payload PUT, dan alasan kosong saat berpindah record. Pemeriksaan awal gagal dengan reason undefined; pemeriksaan sesudah perubahan lulus. Build, tipe, lint, dan tes administrasi terarah lulus (6 tes lulus, 5 dilewati, 74 assertion). Penyimpanan pada data operasional tidak dilakukan untuk pengujian ini.

### Konfirmasi password saat mengubah permission role

Diagnosis baca-saja mendapati role Sysadmin masih memiliki 25 permission, lock_version 0 dan tidak ada audit roles.permissions_changed. Jalur PUT dilindungi password.confirm, sedangkan submitAction sebelumnya hanya mengonfirmasi password untuk aksi access. Redirect konfirmasi dapat dianggap sebagai navigasi sukses walaupun controller penyimpanan belum dijalankan.

Popup permission kini memiliki konfirmasi password pengelola. submitAction menunggu konfirmasi untuk access maupun permissions; kegagalan tetap ditampilkan dalam popup dan tidak meneruskan PUT. Perlindungan backend tetap aktif. Harness fungsi submitAction aktual gagal sebelum perubahan dan lulus sesudahnya untuk skenario password ditolak maupun diterima. Tes AdministrationSmokeTest membuktikan sesi kedaluwarsa tidak menyimpan, konfirmasi salah ditolak, dan konfirmasi benar menyimpan mapping serta audit dan mengembalikan permission_ids terbaru; tujuh tes lulus dengan 99 assertion. Build, tipe dan lint lulus. Tidak ada permission role operasional yang diubah dalam diagnosis atau pengujian.

### Redesign detail akun dan konsistensi modal

Detail akun memakai layout khusus: panel identitas/status/tanggal dibuat, rincian identitas masuk, serta penjelasan role dan cakupan data. Styling ditempatkan langsung pada konten detail, sehingga tidak bergantung pada selector scope halaman induk yang sebelumnya membuat detail tampil seperti daftar teks polos. Aksi Ubah akun dan Atur akses hanya muncul sesuai permission dan membuka data akun yang sama.

Kerangka WorkspaceDialog mempertahankan header, area gulir, fokus dan tombol tutup aksesibel, dengan ikon sesuai konteks. Dialog setup authenticator kini memakai kerangka custom yang sama dalam ukuran compact; kalender dan palet pencarian tetap memakai tampilan custom yang sudah tersedia. Modal laporan/temuan serta dashboard tidak diubah.

Browser memeriksa detail pada 1440px dan 390px, tema terang dan gelap, perpindahan ke editor serta alasan yang bersih. Pada ponsel, lebar dokumen 390px dan modal 374px. Build client/SSR dan pemeriksaan tipe lulus; 12 tes AdministrationSmokeTest/SecurityTest lulus dengan 140 assertion. Aktivasi TOTP dan perubahan data/akses tidak dijalankan pada akun operasional selama pengujian visual.

### Inventaris seluruh modal dan penyempurnaan custom

Batas lingkup ditegaskan kembali oleh pengguna: laporan, temuan, dan dashboard tidak diubah.

| Permukaan aktif                                 | Implementasi dan hasil pemeriksaan                                                                                                                                                                           |
| ----------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Editor, aksi, detail administrasi/master/konten | WorkspaceDialog custom yang sudah dipakai bersama; detail umum disusun ulang dengan nama/judul di awal, metadata dua kolom, isi panjang selebar panel, dan footer. Detail akun mempertahankan desain khusus. |
| Detail role                                     | Permission ditampilkan dengan label kewenangan, bukan daftar angka; ID yang tidak tersedia dalam opsi tetap ditampilkan sebagai fallback. Data penyimpanan tidak diubah.                                     |
| Pencarian halaman                               | WorkspacePageSearch memakai kerangka custom, kelompok menu, hasil kosong, jumlah hasil, serta navigasi panah/Enter. Palet lama tetap pada tiga kelompok halaman yang dikecualikan.                           |
| Kalender dalam formulir                         | Preview tanggal, pilihan bulan/tahun melalui dropdown custom, hari, waktu opsional, dan footer. Dropdown berada di dalam dialog kalender agar tetap interaktif pada modal bertingkat.                        |
| Navigasi mobile                                 | Drawer custom dengan judul, petunjuk, tombol tutup, sudut dan margin terukur; menutup setelah memilih tautan. Perubahan aktif hanya di luar halaman yang dikecualikan.                                       |
| Setup authenticator                             | Sudah menggunakan WorkspaceDialog compact custom; tidak menjalankan aktivasi maupun mengganti credential selama tugas ini.                                                                                   |
| Dialog laporan                                  | Reports/Show.vue tetap tanpa perubahan sesuai pengecualian.                                                                                                                                                  |

WorkspaceDialog digunakan untuk dialog native; layout AppHeader alternatif tidak dipakai oleh layout aplikasi aktif. Komponen ui/dialog dan ui/sheet adalah primitive internal, bukan modal fitur tambahan. Tidak ditemukan pemanggilan alert/confirm/prompt browser dalam Vue aplikasi.

Verifikasi browser: role detail pada 1440px/390px, drawer 390px (x=8, lebar=320, tinggi=828 pada viewport 844), pencarian tanpa hasil, filter role, panah dan Enter, kalender dalam editor diklat, penggantian bulan ke Februari, pemilihan 14 Februari 2026 mengisi 2026-02-14. Draf dibatalkan tanpa penyimpanan. Viewport dikembalikan setelah pemeriksaan. Pemeriksaan tema pada tugas ini memakai tema gelap sesi pengguna; pengujian terang pada detail akun tercatat dalam pekerjaan sebelumnya.

Pemeriksaan akhir: build client/SSR, vue-tsc, lint file berubah, dan git diff --check lulus. AdministrationSmokeTest: 7 tes lulus, 99 assertion. Tidak ada perubahan source pada Reports, Findings, atau Dashboard; varian komponen bersama tetap mempertahankan tampilan lama pada halaman yang dikecualikan.

### Redesign tabel audit aktivitas dan format human readable

Tabel audit memakai AuditTrailTable khusus pada resource audit_logs: waktu WIB, nama pelaku dari actor_snapshot historis, aktivitas berbahasa Indonesia, ringkasan field/alasan, objek terkait, hasil, dan tombol detail. Data snapshot dan query akses server tidak diubah. ID objek tetap menjadi referensi jika nama objek tidak disimpan dalam catatan.

AuditValue memformat JSON snapshot menjadi rincian berlabel, daftar permission, nilai status/cakupan, tanggal, dan penanda data yang disamarkan. Detail memisahkan pelaku/waktu, alasan, data yang dicatat, serta informasi teknis dan konteks akses dalam disclosure. Tidak menyatakan field sebagai delta atau mengarang nilai sebelum perubahan: beberapa event menyimpan seluruh nilai input, tanpa before/after. Filter utama dirapikan dan filter lanjutan dapat dibuka; nilai query tetap memakai kode server asli.

Pemeriksaan: 18 assertion formatter dari source TypeScript aktual lulus (snapshot pelaku, fallback, label aktivitas, hasil, redaksi, boolean, permission, kode HTTP, WIB dengan/tanpa offset, JSON bertingkat dan malformed). Build client/SSR, pemeriksaan tipe, lint file terkait, dan diff whitespace lulus. Browser memverifikasi aktivitas users.updated aktual, alasan dan isi data, disclosure kewenangan, pencarian tanpa hasil dan pengembalian hasil. Pada viewport 390px, lebar halaman 390px, area tabel 322px dan tabel 1040px bergulir di dalam area; detail juga diperiksa pada ponsel. Viewport dikembalikan. Tidak ada penyimpanan data bisnis/akses melalui browser; halaman laporan, temuan, dan dashboard tidak diubah.

### Restruktur sidebar dan grup collapsible

Sidebar bersama kini memakai tujuh kelompok berdasarkan tugas: Pengawasan audit; Organisasi & SDM; Publikasi; Persuratan; Akun & kewenangan; Operasional & audit; Konfigurasi aplikasi. Grup kosong disembunyikan setelah penyaringan permission. Pengaturan aplikasi tetap memakai gabungan permission sebelumnya. Tidak menambah route, kewenangan, atau tautan fitur yang tidak tersedia.

Semua grup tertutup saat inisialisasi, termasuk grup halaman aktif; penanda grup aktif tidak memicu auto-expand. Status buka grup tidak disimpan. Drawer mobile mengosongkan grup terbuka setiap dibuka ulang dan menutup setelah memilih tautan. Mode ringkas menampilkan ikon berlabel aksesibel; aktivasi ikon memperluas sidebar dan membuka grup yang dipilih. Desktop memakai lebar 18rem, header identitas, area navigasi bergulir, akses portal dan area akun di footer. Tema sidebar terang/gelap dibatasi ke class workspace-sidebar. Native button dengan aria-expanded/aria-controls, penanda aria-current pada tautan, focus ring, dan reduced-motion dipertahankan.

Permintaan sidebar ini diterapkan pada navigasi bersama di seluruh halaman; isi halaman laporan, temuan, dan dashboard tetap tidak diubah. Sidebar primitive mobile kini menerima class dari pemanggil agar token tampilan konsisten dengan desktop.

Verifikasi: build client/SSR, vue-tsc, lint tiga file berubah dan git diff --check lulus. Harness mengeksekusi deklarasi/fungsi dari source aktual dengan computed/ref Vue dan ikon terpasang: 10 assertion lulus untuk default tertutup, menu pengguna tanpa permission tambahan, hanya users.view, permission pengaturan, toggle grup, serta membuka grup dari mode ringkas. Browser memverifikasi tujuh grup tertutup pada 1440x1000, buka/tutup dan Enter dari rail, menu aktif, tema terang/gelap, drawer 390x844 (lebar halaman 390, drawer 320, expanded 0), dan 390x667 (area navigasi 330px, isi 479px dapat digulir), penutupan setelah memilih menu, dan reset semua grup saat dibuka ulang. Tema dikembalikan ke Sistem, sidebar desktop ke expanded, dan viewport dikembalikan setelah pengujian.
