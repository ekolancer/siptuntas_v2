# Redesign ruang kerja laporan

| Metadata   | Nilai                                                                                                                |
| ---------- | -------------------------------------------------------------------------------------------------------------------- |
| Diperbarui | 2026-11-23                                                                                                           |
| Status     | Source-derived reference; historical implementation notes retained, browser checks not run today                     |
| Pemilik    | TBD                                                                                                                  |
| Terkait    | [Custom layout](./panduan-custom-layout.md), [Design system](./design-system.md), [Dashboard](./dashboard-design.md) |

Catatan implementasi historis bertanggal 2 November 2026. Route dan hierarki entitas pada bagian berikut telah disesuaikan dengan source saat ini; rincian historis lain bukan bukti hasil verifikasi baru.

## Arah dan keputusan desain

Bahasa visual berkas pemeriksaan editorial untuk petugas pengawasan.
ENERGY 2 / RHYTHM 2 / MOTION 1.

- Navy lokal menandai aksi dan identitas berkas; versi terang dan gelap memakai
  pasangan warna teks yang berbeda. Token shell aplikasi tidak berubah.
- Instrument Sans yang sudah tersedia dipertahankan agar tidak memerlukan font
  atau dependensi baru. Judul besar membedakan identitas berkas dari isinya.
- Garis pada header, nomor urut, dan garis atas panel identitas mengulang motif
  register pemeriksaan. Pemisah menggantikan bayangan besar.
- Register mempertahankan tabel untuk perbandingan lintas laporan. Ringkasan
  hanya menghitung daftar pada halaman saat ini, dengan label cakupan eksplisit.
- Temuan dan rekomendasi menjadi daftar berstruktur agar uraian panjang tidak
  bersaing dengan lima kolom tabel. Acuan, keputusan final, dan sisa tetap terpisah.
- Panel konteks mengikuti ruang kerja utama pada layar kecil. Transisi hanya
  memberikan feedback kontrol; reduced motion mematikannya.

## Penambahan dan koreksi (21 November 2026)

Tambah/koreksi menggunakan halaman tersendiri. Route terdaftar di `routes/web.php`: `/laporan/tambah` dan POST `/laporan`; koreksi laporan `/laporan/{report}/correct`; tambah temuan `/laporan/{report}/temuan/tambah` dan POST `/laporan/{report}/temuan`; koreksi temuan `/temuan/{finding}/correct`; tambah saran `/temuan/{finding}/saran/tambah` dan POST `/temuan/{finding}/saran`; koreksi saran `/temuan/{finding}/saran/{recommendation}/correct` (GET/POST). Bentuk jumlah minimum/maksimum item harus diperiksa pada validasi controller saat perubahan implementasi; jangan mengasumsikan satu rekomendasi per temuan. Koreksi saran menargetkan saran individual, bukan satu-satunya saran temuan.

Halaman memakai komponen dan token SIP-TUNTAS yang sama: pengelompokan identitas sebelum isian turunan memperjelas hierarki; pemisah dan ruang antarbagian membedakan temuan dari saran; tipografi mengikuti register pemeriksaan. ENERGY 2 / RHYTHM 2 / MOTION 1 tetap berlaku. Tahapan dan pemberitahuan pengembalian kini ditampilkan per saran, bukan satu proses bersama pada temuan.

## Titik implementasi

- `resources/js/components/shared/ReportPage.vue`: judul browser, header,
  navigasi kembali, aksi, status request, dan ringkasan error.
- `resources/css/report-workspace.css`: gaya khusus kelompok laporan/temuan.
- `resources/js/pages/Reports/Index.vue`: ringkasan dalam cakupan halaman,
  register, filter, pencatatan, dan hasil ekspor.
- `resources/js/pages/Reports/Show.vue`: daftar temuan, koreksi, panel konteks,
  surat pernyataan, rekap keuangan, dan dialog lifecycle.
- `resources/js/pages/Findings/Show.vue`: daftar rekomendasi, keputusan aktif,
  navigasi bagian, konteks, dan tahapan tindak lanjut.

Endpoint frontend yang sebelumnya tidak sesuai route aktual diselaraskan:
`/ekspor`, `/laporan/{id}/surat-pernyataan`, unduhan surat pada route tersebut,
`/temuan/{id}/bukti`, `/bukti/{id}/unduh`, dan
`/temuan/{id}/kembalikan-verifikator`. Controller, permission, payload form,
lock version, serta aturan kelayakan tidak diubah.

## Bukti verifikasi

- `npm run types:check`: exit 0.
- `npm run build`: exit 0.
- `npx vp lint` pada enam file Vue yang berubah: exit 0.
- `git diff --check`: exit 0.
- Browser menggunakan akun sintetis pada SQLite terisolasi di `/tmp`, bukan
  database aplikasi utama.
- Tema terang: ketiga halaman pada 375, 768, 1024, dan 1440 piksel. Lebar
  dokumen sama dengan viewport pada seluruh 12 kombinasi.
- Tema gelap: ketiga halaman pada 375 dan 1440 piksel. Lebar dokumen sama
  dengan viewport pada seluruh enam kombinasi.
- Interaksi yang diperiksa: pencarian dengan hasil kosong dan pemulihan daftar,
  buka/tutup pencatatan, tambah/hapus field temuan, buka koreksi laporan dan
  temuan, tambah temuan, pengalihan inspektorat, seluruh bagian detail temuan,
  submit verifikasi, dan persetujuan Admin. Verifikasi mengubah tahap menjadi
  menunggu validasi; persetujuan menghasilkan status SS dan tahap selesai.
- Daftar ekspor berhasil dimuat setelah URL diselaraskan. Unduhan, unggahan
  baru, penutupan/pembukaan kembali, pagination banyak halaman, variasi role,
  dan data sangat panjang belum diuji ulang end-to-end.

Perintah tes backend terfokus pada `WorkflowSmokeTest`,
`CompletionStatementTest`, dan `VerificationApprovalTest` menghasilkan 20
kegagalan 404. Suite yang sudah ada masih memanggil URL lama seperti `/reports`
dan `/findings`, sedangkan route aktual menggunakan `/laporan` dan `/temuan`.
File route dan suite tersebut tidak diubah dalam pekerjaan ini. Hasil ini
tidak dianggap sebagai kelulusan regresi backend.

## Pemeriksaan desain

- PASS struktur visual: tidak ada overflow halaman pada breakpoint yang diuji;
  angka ringkasan bersumber dari props; empty/loading/error state dipertahankan.
- PASS tujuan visual: alasan tipografi, warna, penomoran, pembagian kolom,
  pemisah, dan gerak tercatat di atas; tidak ada aset atau klaim fiktif.
- PASS karakter: motif register berulang pada header, berkas, dan rekomendasi;
  judul menjadi fokus, sedangkan konteks dan aksi memiliki hierarki terpisah.
- PASS pemeriksaan frontend: tipe, build, lint, navigasi bagian, dan submit
  verifikasi/validasi yang diuji berhasil. Batas verifikasi end-to-end dan
  kegagalan suite backend dicatat secara terpisah di atas.

## Penyesuaian register laporan

Baris konteks di atas separator dan garis separator pada daftar laporan
disembunyikan. Judul dan subjudul halaman tetap ditampilkan. Aksi
pencatatan dan ekspor dipindahkan ke register. Panel hasil ekspor dihapus.
Ringkasan kini berisi Total Laporan, Total Temuan, Total Saran, dan Total Laporan
Terbuka, dihitung di server dari seluruh hasil filter dalam cakupan akses,
melintasi pagination.

Ekspor memakai antrean yang sama. POST `/ekspor` menerima request JSON dan
mengembalikan ID job; GET `/ekspor/{id}` memberikan status hanya kepada pemilik
dengan assignment yang sesuai. Ketika selesai, browser memulai unduhan dari
endpoint unduh yang tetap melakukan pemeriksaan izin. Tombol dinonaktifkan
selama proses, kegagalan ditampilkan, dan polling dibersihkan saat meninggalkan
halaman. Halaman harus tetap terbuka untuk unduhan otomatis.

Verifikasi penyesuaian: dua tes `ReportWorkspaceTest` lulus dengan 37 assertions,
meliputi total lintas pagination, filter, scope, antrean JSON, dan privasi status.
Type check, build, lint terfokus, dan diff check lulus. Pada browser uji terisolasi,
worker memproses ekspor dan browser menerima `sip-tuntas-laporan.csv`; isi unduhan
diperiksa berisi header serta satu temuan sintetis. Pemeriksaan ini menggantikan
batas verifikasi ekspor pada catatan implementasi awal di atas.

## Detail satu kolom dan timeline

Detail laporan dan detail temuan kini menggunakan satu kolom penuh, menggantikan
komposisi panel samping pada implementasi awal. Surat Pernyataan Tuntas berada
paling atas pada detail laporan, menggantikan kartu pemberitahuan laporan terbuka.
Izin surat, kelayakan unggah, progress, unduhan, dan aturan penutupan dipertahankan.

Bagan ringkas riwayat menampilkan history yang disediakan halaman temuan.
Implementasi komponen FindingTimeline terdahulu tidak memiliki pemakai aktif dan
sudah dihapus; dokumentasi perilaku komponen tersebut bukan kontrak UI saat ini.
Data rinci riwayat tetap tersedia pada bagian Riwayat halaman temuan.

Verifikasi detail satu kolom: type check, build, lint terfokus, dan diff check
lulus. Browser uji menampilkan seluruh 15 peristiwa saat diperluas, delapan saat
diringkas; filter Bukti menampilkan dua pengajuan. Rincian kartu dapat dibuka
melalui Enter. Lebar dokumen sama dengan viewport pada 375 dan 1440 piksel;
timeline berubah dari satu menjadi empat kolom kartu. Detail laporan pada ponsel
menampilkan Surat Pernyataan Tuntas sebagai kartu pertama dan tidak memiliki
panel samping. Tidak ada perubahan backend atau submit form pada revisi ini.

## Bagan ringkas dengan nama akun

Alur tindak lanjut kini hanya menampilkan bagan kronologis dengan kartu statis.
Panel status, filter, pembalikan urutan, pembatasan delapan peristiwa, dan kontrol
rincian dihapus. Setiap kartu menampilkan nama akun pengguna pelaku, tanggal,
status penilaian jika tersedia, dan penanda batch aktif. Rincian lengkap tetap
tersedia melalui bagian Riwayat pada halaman temuan.

Controller mengumpulkan ID pelaku hanya dari history yang sudah lolos pembatasan
izin, lalu mengambil nama akun dalam satu query. Props hanya menambahkan
`actor_name`, tanpa email atau data profil lainnya. Pelaku yang tidak tersedia
menghasilkan null dan ditampilkan sebagai Akun tidak tersedia. Tes terfokus nama
pelaku dan referensi akun kosong lulus dengan 18 assertions; type check, lint,
formatting, dan build juga lulus.

## Penyempurnaan tiga kartu detail laporan

Identitas pemeriksaan memakai heading dan status yang terpisah dari baris
metadata, dengan penanda sumber dan grid metadata yang menyesuaikan layar.
Rekap keuangan memakai tiga bidang nilai dengan tipografi angka lebih besar;
bidang nilai diakui diberi tint tipis untuk menandai hasil final yang berlaku.
Daftar tindak lanjut memakai kartu berbingkai, nomor urut, area tautan judul
minimal 44 piksel, dan pemisah metadata. Ketiganya tetap satu kolom penuh.
Gaya tambahan berada pada style scoped Reports/Show.vue agar tidak mengubah
halaman detail temuan. Nilai, permission, dan submit form tidak berubah.

Type check, lint, formatting, dan build lulus. Browser diperiksa pada ponsel dan
desktop tanpa overflow halaman; buka/tutup formulir tambah temuan tetap bekerja.

## Penyempurnaan kartu detail temuan

Kartu identitas memakai heading dan status rekomendasi di atas, dua bidang
penanggung jawab, lalu ringkasan nilai awal, acuan berlaku, dan tahap penilaian.
Acuan berlaku diberi tint tipis agar terpisah dari nilai historis. Bagian keputusan
memakai uraian beraksen tepi, rekomendasi berbingkai, serta tiga bidang nilai
yang tetap membedakan acuan, pengakuan final, dan sisa. Navigasi bagian diberi
pembungkus yang menyatukan pilihan dan state aktif. Semua tambahan gaya dibatasi
style scoped Findings/Show.vue; timeline, permission, dan submit tidak berubah.

Type check, lint, format, build, dan diff check lulus. Browser diperiksa pada
375 dan 1440 piksel tanpa overflow dokumen. Perpindahan ke Bukti dan pengajuan
serta kembali ke Saran dan penilaian berhasil.

## Penyelarasan register laporan

Empat total disajikan sebagai kartu terpisah dengan angka besar. Judul register
dan aksi pencatatan/ekspor disatukan dalam satu toolbar, filter dipisahkan dalam
bidang berbingkai, dan daftar memakai hierarki judul, nomor laporan, penanda
sumber, serta jumlah temuan yang lebih jelas. Jumlah baris tampil dibandingkan
dengan total hasil filter disertai keterangan cakupan. Judul/subjudul halaman,
filter, pagination, empat total, dan ekspor otomatis dipertahankan.

Tambahan gaya dibatasi style scoped Reports/Index.vue. Type check, lint, format,
build, dan diff check lulus. Browser: pencarian tanpa hasil dan pemulihannya,
buka/tutup pencatatan, serta lebar 375 dan 1440 piksel diperiksa. Lebar dokumen
tetap sama dengan viewport; ringkasan berubah dari dua ke empat kolom.
