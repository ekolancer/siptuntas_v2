# Rencana perbaikan alur temuan dan penutupan laporan

> **Jenis dokumen:** Rencana implementasi dan kriteria penerimaan
>
> **Status:** Riwayat rencana alur v2 dengan addendum satu rekomendasi aktif; hasil validasi perubahan terbaru pada dokumen 08
>
> **Pemilik:** [TBD: penanggung jawab implementasi]
>
> **Terakhir diperbarui:** 2 November 2026
>
> **Dokumen terkait:** [Flowchart v3](05-flowchart-temuan-apip.md), [Rencana awal](04-rencana-implementasi-dan-penerimaan.md)

> **Perubahan cakupan 2 November 2026:** satu laporan tetap memiliki banyak temuan, tetapi setiap temuan wajib memiliki tepat satu rekomendasi aktif. Ketentuan banyak rekomendasi per temuan dan agregasi SS/BSS dalam satu temuan pada rencana awal telah digantikan. Dokumen 01–04 dan 07 dipertahankan sebagai riwayat; bagian yang berbeda tentang kardinalitas mengikuti [flowchart v3](05-flowchart-temuan-apip.md) dan [catatan perubahan 08](08-single-recommendation.md).

## 1. Tujuan dan batas pekerjaan

Menerapkan satu peran Verifikator, satu status rekomendasi resmi hasil persetujuan Admin, dua tujuan pengembalian, dan surat Pernyataan Tuntas dari IRTAMA sebagai prasyarat penutupan oleh Sekretariat.

Dokumen ini merupakan perubahan terhadap rancangan awal. Jika terdapat perbedaan pada area tersebut, flowchart v3 dan rencana ini menjadi acuan target. Hasil penerapan dan pengujian aktual dicatat terpisah dalam [laporan validasi](07-validasi-alur-temuan.md). Penerapan pada sumber BPK/BPKP mengikuti mesin workflow bersama yang saat ini digunakan; pengujiannya harus mencakup ketiga sumber.

Tidak mencakup deployment produksi atau pengubahan data produksi. Estimasi tanggal belum ditetapkan karena kapasitas pelaksana belum diketahui.

## 2. Selisih implementasi sebelum penerapan alur v2 (riwayat)

| Area            | Kondisi kode saat diperiksa                                      | Target                                                                                         |
| --------------- | ---------------------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| Peran           | Katalog seed menggunakan kode `auditor`, label Auditor.          | Satu peran berlabel Verifikator, penugasan dan grant lama tetap terjaga.                       |
| Penilaian       | `review_items` menyimpan usulan status, nilai review, deskripsi. | Lengkapi arahan perbaikan BSS dan validasi nilai SS pada tahap Verifikator.                    |
| Keputusan Admin | `finalize()` menerima status final dan nominal BSS terpisah.     | Admin menyetujui penilaian terbaru; server menyalin status/nilai, tanpa input keputusan kedua. |
| Pengembalian    | Belum ada aksi tujuan dan riwayat pengembalian terstruktur.      | Pengembalian ke Verifikator atau ke PIC dengan prasyarat dan alasan wajib.                     |
| Daftar temuan   | Status bisnis berasal dari finalisasi lama.                      | Satu kolom Status Rekomendasi dari persetujuan berlaku; tahap proses terpisah.                 |
| Penutupan       | `changeReport()` mensyaratkan semua temuan final SS.             | Tambahkan surat Pernyataan Tuntas sah dari IRTAMA dan pemeriksaan versi.                       |

## 3. Urutan task

Daftar di bawah mempertahankan rincian rencana awal. Status aktual per tahap tersedia pada laporan validasi; checklist yang belum ditandai bukan bukti bahwa implementasi belum dimulai. Penerapan produksi, UAT organisasi, dan latihan pemulihan belum dilakukan.

### T-01 — Sinkronkan kontrak proses dan dokumentasi

- [ ] Sinkronkan spesifikasi kebutuhan, matriks akses/transisi, ERD/kamus data, kriteria penerimaan awal, dan dokumen gabungan dengan flowchart v3.
- [ ] Tetapkan transisi backend: pengajuan, verifikasi, menunggu validasi, perbaikan Verifikator, perbaikan PIC, selesai, serta laporan menunggu surat/siap ditutup/tertutup.
- [ ] Batasi pengajuan, verifikasi, dan persetujuan pada tepat satu rekomendasi aktif per temuan. Pengembalian menunjuk rekomendasi yang sama.
- [ ] Bedakan teks rekomendasi asli, deskripsi verifikasi, arahan perbaikan, alasan pengembalian, status resmi, dan tahap proses dalam kontrak request/response.

**Selesai jika:** tabel transisi menjelaskan aktor, prasyarat, perubahan status, invalidasi, dan audit untuk setiap aksi, tanpa status Admin kedua.

### T-02 — Siapkan schema tambahan dan migrasi data

Dependensi: T-01.

- [ ] Buat migration tambahan; jangan mengubah migration awal yang mungkin telah dipakai instalasi berjalan.
- [ ] Tambahkan penyimpanan arahan BSS, keputusan validasi Admin, tujuan pengembalian, alasan, rekomendasi terdampak, aktor, waktu, dan referensi versi bukti/penilaian.
- [ ] Gunakan kembali tabel finalisasi sebagai riwayat persetujuan jika kontraknya memadai; bedakan data finalisasi lama dan persetujuan baru agar asal nominal/status dapat ditelusuri.
- [ ] Tambahkan rekaman surat pada tingkat laporan: aset privat, pengunggah, waktu, versi/snapshot kondisi penyelesaian, keberlakuan, dan riwayat penggantian.
- [ ] Tambahkan constraint dan foreign key untuk konsistensi referensi dan nominal.
- [ ] Tentukan pemetaan data lama: jangan mengarang arahan BSS atau surat; jangan menimpa nominal final historis dengan nilai review lama yang berbeda.
- [ ] Pertahankan laporan tertutup lama sebagai riwayat tanpa menciptakan surat fiktif. Setelah reopen, wajib memenuhi alur baru termasuk surat baru.
- [ ] Buat prosedur migrasi teruji, pencadangan, dan pemulihan jika migrasi gagal.

**Selesai jika:** migrasi pada salinan data sintetis mempertahankan ID, penugasan, keputusan historis, dan riwayat; data lama yang perlu penanganan ditandai eksplisit.

### T-03 — Bakukan peran dan permission

Dependensi: T-02.

- [ ] Ubah label Auditor menjadi Verifikator pada seed, UI, bantuan, dan dokumentasi.
- [ ] Pertahankan kode internal `auditor` sebagai kompatibilitas bila tidak perlu diganti; penggantian kode harus melalui migrasi referensi, bukan membuat role kedua.
- [ ] Tambahkan permission validasi Admin, pengembalian sesuai tujuan, dan unggah/baca surat. Periksa permission baca prasyarat dan scope masing-masing aksi.
- [ ] Migrasikan role yang sudah ada tanpa menimpa grant yang pernah disesuaikan organisasi. Seed ulang tidak boleh memulihkan hak yang sudah dicabut.
- [ ] Tambahkan hak unggah surat pada peran IRTAMA dan hak penutupan pada Sekretariat melalui permission; hindari pemeriksaan nama role di kode.

**Selesai jika:** akun lama tetap berfungsi sesuai penugasan, label bisnis seragam, dan setiap endpoint menolak pengguna di luar hak/cakupannya.

### T-04 — Ubah verifikasi dan persetujuan Admin

Dependensi: T-02, T-03.

- [ ] Pada Verifikator, wajibkan SS/BSS dan deskripsi untuk rekomendasi aktif setiap temuan; nominal hanya untuk keuangan; arahan wajib saat BSS.
- [ ] Validasi SS keuangan sama dengan acuan dan BSS pada rentang nol sampai acuan; gunakan perhitungan desimal eksak.
- [ ] Ganti kontrak `finalize()` menjadi persetujuan versi penilaian terbaru. Ambil status, nilai, dan referensi item di server; tolak payload yang mencoba mengganti keputusan Admin secara terpisah.
- [ ] Simpan snapshot persetujuan dan asal penilaian; hitung status resmi dan nilai diakui hanya dari persetujuan berlaku.
- [ ] Tetapkan status temuan dari persetujuan satu rekomendasi aktif sesuai flowchart; revisi bukti/penilaian/koreksi membatalkan persetujuan terdampak dan mempertahankan riwayat.
- [ ] Pertahankan row lock, pemeriksaan versi, audit, dan transaksi agar persetujuan atas data lama ditolak.

**Selesai jika:** Admin tidak bisa mengganti SS/BSS atau nominal Verifikator melalui UI maupun request langsung.

### T-05 — Terapkan dua jalur pengembalian

Dependensi: T-04.

- [ ] Tambahkan aksi kembali ke Verifikator untuk penilaian yang belum disetujui, dengan alasan dan rekomendasi terdampak wajib.
- [ ] Tambahkan aksi setujui BSS dan kembali ke PIC sebagai satu transaksi yang mencatat persetujuan serta pengembalian; cegah pengembalian BSS tanpa keputusan sah.
- [ ] Arahkan pekerjaan berikutnya kepada penerima yang benar dan tampilkan alasan/arah perbaikan pada detail.
- [ ] Saat Verifikator mengajukan ulang, buat versi penilaian baru; saat PIC mengirim bukti baru, batalkan penilaian/persetujuan lama lalu mulai verifikasi ulang.
- [ ] Tolak aksi yang tidak sesuai tahap, target rekomendasi di luar temuan, request lama, dan pengiriman ganda.

**Selesai jika:** pengembalian ke Verifikator tidak memaksa PIC mengirim bukti baru, sedangkan bukti baru dari PIC selalu melewati Verifikator dan Admin.

### T-06 — Tambahkan Pernyataan Tuntas dan gerbang close

Dependensi: T-04, T-05.

- [ ] Tambahkan unggah surat privat oleh IRTAMA berizin dan bercakupan seluruh laporan, hanya setelah seluruh temuan SS berlaku.
- [ ] Usulan teknis awal: surat PDF maksimal 10 MiB, mengikuti batas berkas proyek. Dokumentasikan dan uji validasi format/ukuran sebelum implementasi selesai.
- [ ] Kaitkan surat pada snapshot penyelesaian laporan; batalkan keberlakuannya saat penyelesaian berubah, temuan ditambah, identitas laporan dikoreksi, atau laporan dibuka kembali.
- [ ] Pertahankan surat lama sebagai riwayat dan kendalikan akses unduh melalui permission/scope.
- [ ] Perbarui eligibility dan `changeReport()` agar close memerlukan semua SS dan surat berlaku; pemeriksaan server harus berlangsung dalam transaksi yang konsisten dengan lock laporan.
- [ ] Setelah reopen, pertahankan penilaian temuan tidak terdampak dan wajibkan surat baru setelah semua temuan kembali SS.

**Selesai jika:** unggah surat dan close tidak dapat berlomba dengan revisi hingga menghasilkan laporan tertutup atas kondisi yang sudah berubah.

### T-07 — Sesuaikan antarmuka, dashboard, dan ekspor

Dependensi: T-04 sampai T-06.

- [ ] Ubah `ReviewForm.vue` menjadi formulir Verifikator dengan input wajib dan arahan BSS.
- [ ] Ubah `FinalizationForm.vue` menjadi tampilan validasi Admin yang menampilkan bukti, status, nilai, dan deskripsi Verifikator beserta aksi persetujuan/pengembalian.
- [ ] Pada daftar temuan, gunakan satu kolom **Status Rekomendasi**; pada detail tampilkan status per rekomendasi. Tampilkan tahap/penerima pekerjaan tanpa kolom keputusan tambahan.
- [ ] Tambahkan formulir pengembalian, riwayat, unggah/unduh surat, dan penjelasan syarat close yang belum lengkap.
- [ ] Perbarui `Findings/Show.vue`, `Reports/Show.vue`, ringkasan dashboard, dan ekspor agar memakai sumber status/nilai resmi yang sama.
- [ ] Periksa tampilan kosong, validasi gagal, loading, fokus keyboard, dan layar ponsel pada alur yang berubah.

**Selesai jika:** pengguna bisa menyelesaikan alur tanpa input status kedua oleh Admin dan angka daftar/detail/dashboard/ekspor konsisten.

### T-08 — Pengujian, penerimaan, dan panduan migrasi

Dependensi: T-01 sampai T-07.

- [ ] Jalankan skenario penerimaan di bawah dengan fixture sintetis, termasuk APIP/BPK/BPKP serta satu laporan dengan beberapa temuan berstatus berbeda.
- [ ] Jalankan suite fitur terkait, pemeriksaan TypeScript, dan build frontend. Gunakan PostgreSQL untuk constraint dan concurrency; catat hasil aktual.
- [ ] Lakukan uji alur UI PIC → Verifikator → Admin → IRTAMA → Sekretariat, termasuk kedua pengembalian dan reopen.
- [ ] Perbarui petunjuk pengguna, catatan perubahan, langkah migrasi, serta batas kompatibilitas data lama.

**Selesai jika:** seluruh kriteria wajib terbukti lulus, bukti pengujian tersimpan, dan dokumen mencerminkan implementasi akhir.

## 4. Kriteria penerimaan

| ID    | Skenario                                                                            | Hasil yang wajib dibuktikan                                                                                           |
| ----- | ----------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| AP-01 | Instalasi lama dan seed ulang                                                       | Label Verifikator tampil; assignment tidak hilang, role tidak terduplikasi, grant khusus tidak ditimpa.               |
| AP-02 | Verifikasi dengan status/deskripsi kosong atau BSS tanpa arahan                     | Ditolak tanpa penyimpanan sebagian.                                                                                   |
| AP-03 | SS keuangan di bawah acuan; BSS nol/melebihi acuan; nonkeuangan berisi nominal      | SS kurang dan BSS melebihi acuan ditolak; BSS nol sah; nominal nonkeuangan ditolak.                                   |
| AP-04 | Admin menyetujui penilaian; manipulasi status/nominal pada request                  | Status/nilai resmi identik dengan versi Verifikator yang disetujui; perubahan keputusan melalui request ditolak.      |
| AP-05 | Admin mengembalikan penilaian salah ke Verifikator                                  | Alasan/target tercatat, tidak ada persetujuan baru, bukti tetap; penilaian ulang masuk validasi Admin.                |
| AP-06 | Admin menyetujui BSS dan mengembalikan ke PIC                                       | BSS resmi tersimpan bersama pengembalian; bukti revisi membatalkan penilaian aktif dan wajib diverifikasi ulang.      |
| AP-07 | Laporan memiliki Temuan A SS dan Temuan B BSS; masing-masing satu rekomendasi aktif | Status setiap temuan mengikuti rekomendasi tunggalnya; laporan belum dapat ditutup sampai kedua temuan SS.            |
| AP-08 | Pengajuan/penilaian direvisi saat Admin membuka halaman lama                        | Persetujuan versi lama ditolak; riwayat tetap; status temuan tidak memakai keputusan yang dibatalkan.                 |
| AP-09 | Upload surat sebelum semua SS, oleh PIC, atau dengan scope parsial                  | Ditolak backend; unggah sah oleh IRTAMA tercatat dan berkas hanya dapat diakses pengguna berizin.                     |
| AP-10 | Semua SS tetapi surat kosong, tidak valid, atau sudah kedaluwarsa secara versi      | Close ditolak dengan syarat kurang yang jelas; semua SS dan surat berlaku memungkinkan close manual oleh Sekretariat. |
| AP-11 | Surat telah diunggah lalu bukti/koreksi/temuan baru mengubah kondisi                | Surat lama tersimpan tetapi tidak memenuhi gerbang close; surat baru wajib setelah penyelesaian pulih.                |
| AP-12 | Reopen memilih temuan B dari A/B/C                                                  | Hanya penilaian B dibatalkan; surat lama tidak berlaku; close ulang wajib menunggu B SS dan surat baru.               |
| AP-13 | Dua koneksi berlomba persetujuan, revisi, unggah surat, atau close                  | Tidak ada persetujuan stale, pengembalian ganda, atau laporan tertutup atas snapshot yang tidak berlaku.              |
| AP-14 | Akses melalui endpoint langsung dan unduh surat                                     | Permission/scope diperiksa server; penolakan tidak menyimpan perubahan sebagian.                                      |
| AP-15 | Data finalisasi lama memiliki nominal BSS berbeda dari review                       | Nilai historis tidak diubah diam-diam; asal keputusan lama tetap dapat ditelusuri.                                    |
| AP-16 | Daftar, detail, dashboard, ekspor; sumber APIP/BPK/BPKP                             | Status/nilai konsisten, satu kolom status resmi, sumber berbeda tidak menghasilkan aturan penyelesaian berbeda.       |

## 5. Titik perubahan utama

- Backend: `app/Services/FindingWorkflow.php`, `app/Services/AccessService.php`, controller temuan/laporan/bukti, routes, dan layanan audit.
- Data/akses: migration baru, `config/sip-tuntas/permissions.json`, serta seed/migrasi role yang sudah ada.
- UI: formulir penilaian/validasi, detail temuan/laporan, daftar temuan, dan komponen unggah surat.
- Pelaporan: `DashboardController`, `ReportController`, dan `app/Jobs/BuildReportExport.php`.
- Verifikasi: suite workflow fitur/PostgreSQL dan pengujian migrasi/akses/unggah yang relevan.

Nama tabel/permission baru merupakan keputusan desain T-01/T-02/T-03; daftar ini tidak menyatakan schema tambahan sudah tersedia.

## 6. Addendum task satu rekomendasi aktif per temuan

Task berikut melengkapi T-01 sampai T-08, tanpa mengulang keputusan Verifikator/Admin atau gerbang surat.

- [x] **SR-01 — Kontrak dan antarmuka:** formulir pencatatan/koreksi hanya menyediakan satu rekomendasi aktif; kontrak pengajuan/verifikasi/persetujuan wajib memuat tepat satu item yang sesuai temuan. Satu laporan tetap mendukung banyak temuan.
- [x] **SR-02 — Validasi backend:** tolak nol atau lebih dari satu rekomendasi aktif, termasuk request langsung; untuk keuangan samakan nilai acuan rekomendasi dengan nilai temuan. Status resmi mengikuti persetujuan rekomendasi tunggal tanpa agregasi antar-rekomendasi dalam temuan.
- [x] **SR-03 — Integritas database:** migration `2026_11_02_000001_enforce_single_active_recommendation` membuat indeks unik parsial `recommendations_one_active_per_finding` pada `finding_id` untuk baris `archived_at IS NULL`. Validasi bisnis tetap memastikan keberadaan tepat satu rekomendasi; indeks hanya menjamin tidak ada dua rekomendasi aktif.
- [x] **SR-04 — Data lama:** lakukan pemeriksaan baca jumlah rekomendasi aktif per temuan sebelum migrasi. Jika ditemukan aktif ganda, hentikan migration tanpa penghapusan otomatis dan siapkan koreksi data yang dapat direview pemilik proses. Rekomendasi terarsip beserta riwayatnya tetap dipertahankan.
- [x] **SR-05 — Pengujian:** buktikan satu laporan banyak temuan dapat diproses terpisah, kardinalitas nol/ganda ditolak, indeks mencegah duplikasi termasuk dua koneksi bersamaan, riwayat terarsip tetap boleh ada, dan close tetap memerlukan seluruh temuan SS serta surat yang berlaku.
- [x] **SR-06 — Validasi dan penerapan:** catat perintah/hasil aktual dan keterbatasan pada dokumen 08. Pemeriksaan baca database utama bukan bukti migration sudah diterapkan; penerapan database utama dicatat terpisah.

Checklist addendum merupakan daftar cakupan, bukan klaim hasil pengujian. Status pelaksanaan terbaru berada pada dokumen 08.
