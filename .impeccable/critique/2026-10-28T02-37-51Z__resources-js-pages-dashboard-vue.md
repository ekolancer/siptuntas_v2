---
target: Design system dashboard admin SIP-TUNTAS
total_score: 22
max_score: 40
na_heuristics:
p0_count: 0
p1_count: 2
timestamp: 2026-10-28T02-37-51Z
slug: resources-js-pages-dashboard-vue
---

Method: dual-agent (A: /root/design_review · B: /root/design_evidence).

# Penilaian design system dashboard admin SIP-TUNTAS

Penilaian sementara dari source: **22/40 (5,5/10)**. Tab pemeriksaan baru diarahkan ke login; layout sesudah login, kontras aktual, mobile, dan navigasi keyboard belum diverifikasi.

## Penggunaan komponen

Belum seluruh kontrol admin memakai komponen Vue reusable. AppLayout, AppSidebar, NavMain, Page dan Pagination sudah bersama. Form domain FindingFields, EvidenceForm, ReviewForm, FinalizationForm juga reusable. Dashboard masih menulis kartu statistik dan tabel langsung. Admin/Index memakai button, input, select, table dan dialog native dengan kelas CSS bersama, berdampingan dengan primitive Reka UI pada components/ui. CSS reuse ada; kontrak komponen belum terpadu. Tidak setiap elemen HTML perlu dibungkus: ekstraksi diprioritaskan untuk kontrol dengan state dan aturan aksesibilitas yang berulang.

## Heuristik Nielsen (0–4)

| Aspek                |     Nilai | Bukti/kekurangan                                                         |
| -------------------- | --------: | ------------------------------------------------------------------------ |
| Status sistem        |         3 | Loading, aria-busy dan pesan hasil tersedia; konteks scope belum jelas.  |
| Bahasa pengguna      |         2 | Istilah audit sesuai domain; SS/BSS dan permission perlu penjelasan.     |
| Kontrol pengguna     |         3 | Batal/tutup tersedia; reset filter belum jelas.                          |
| Konsistensi          |         2 | CSS bersama, tetapi kontrol custom dan primitive UI berbeda kontrak.     |
| Pencegahan kesalahan |         3 | Konfirmasi password/alasan tersedia; label Konfirmasi terlalu umum.      |
| Pengenalan informasi |         2 | Menu berlabel; daftar menu datar dan scope tidak disebut spesifik.       |
| Efisiensi            |         2 | Pencarian/filter/ekspor tersedia; dashboard admin minim pintasan tugas.  |
| Kesederhanaan        |         2 | Panel teratur; banyak pilihan menu dan aksi baris setara.                |
| Pemulihan kesalahan  |         2 | Data form dipertahankan; error belum terhubung programatis ke field.     |
| Bantuan              |         1 | Catatan keuangan tersedia; panduan status dan bantuan kontekstual minim. |
| **Total**            | **22/40** | Fondasi memadai, belum matang.                                           |

## Karakter dan kekuatan

Bahasa pengawasan, pemisahan nilai pengajuan/review/final, dan permission sesuai produk. Komposisi statistik-panel-tabel masih generik; dashboard admin belum menjawab pekerjaan yang perlu dilakukan berikutnya. Kontrol CSS memiliki tinggi minimum 44px, focus-visible, reduced motion, grid responsif dan pembungkus tabel horizontal; perilaku aktualnya belum diuji di halaman terautentikasi.

## Prioritas

1. **P1 — Tujuan dashboard admin.** Tampilkan pintasan tugas akun/akses/organisasi sesuai izin. Ringkasan audit tetap dibatasi. Perbaikan saat ini memisahkan landing dashboard dari monitoring; belum membangun ulang dashboard. `/impeccable shape`.
2. **P1 — Beban pilihan.** Hingga 14 menu utama berada dalam satu grup; baris akun dapat memiliki enam aksi. Kelompokkan navigasi menurut pekerjaan dan pisahkan aksi tambahan. `/impeccable distill`.
3. **P2 — Bahasa status dan cakupan.** Jelaskan SS/BSS, tampilkan scope penugasan, gunakan istilah izin. `/impeccable clarify`.
4. **P2 — Kontrak kontrol bersama.** Satukan Button, FormField, Dialog, StatusBadge dan pola tabel; gunakan aria-labelledby untuk dialog serta aria-describedby/aria-invalid untuk field. Native dialog tidak otomatis buruk; duplikasi aturanlah masalahnya. `/impeccable harden`.
5. **P2 — Empty state.** Bedakan tidak ada data, tidak ada hasil pencarian dan keterbatasan akses; berikan tindakan lanjut sesuai izin. `/impeccable onboard`.

Beban kognitif dashboard sedang; admin berakses luas tinggi. Empat kegagalan checklist yang tampak dari source: fokus tunggal, pemecahan pilihan, jumlah pilihan, dan progressive disclosure. Empat angka ringkasan dashboard justru sudah dikelompokkan dengan baik. Pembukaan terasa tenang; titik lemahnya ketidakjelasan tugas berikutnya. Catatan finalisasi memberikan kepastian yang tepat; label konfirmasi generik dan empty state tanpa tindakan melemahkan akhir alur.

## Persona dan catatan kecil

Admin rutin harus memindai menu lintas domain dan banyak aksi baris. Pengguna keyboard/pembaca layar membutuhkan nama dialog dan hubungan error-field yang eksplisit; perilaku fokus belum diverifikasi. Pegawai baru memerlukan penjelasan SS/BSS dan scope. Label Platform berulang pada grup pengaturan; beberapa istilah masih berbahasa Inggris; detail objek kadang tampil sebagai JSON.

## Bukti independen

Assessment A menilai desain tanpa membaca detector. Assessment B menjalankan detector pada Dashboard, Admin/Index, AppSidebar, NavMain dan components/sip-tuntas: **0 temuan**, exit 0. Detector tidak membuktikan UX baik atau aksesibilitas runtime. Kedua tab browser baru diarahkan ke login. Tidak ada overlay atau injeksi; API browser hanya menyediakan evaluate read-only. Tidak ada server baru atau perubahan sesi pengguna.

## Perbaikan sidebar dan verifikasi

Akar masalah: /dashboard mengalihkan akun tanpa dashboards.view ke /operations jika mempunyai monitoring.view. Sysadmin bawaan memiliki monitoring.view tetapi tidak dashboards.view. Menu sebelumnya berlabel Pemantauan dan selalu terlihat.

Menu sekarang Dashboard menuju /dashboard; akun dengan assignment aktif tanpa dashboards.view mendapat Dashboard tanpa summary, sources, recentFindings. Monitoring tetap /operations. Pengguna tanpa assignment/revoked tetap diarahkan ke profil. Permission audit tetap sama. Judul dashboard mengikuti jenis ringkasan.

Regression test semula gagal 302 vs 200 pada sysadmin, lalu lulus. Total suite: 54 lulus, 16 dilewati, 263 assertion. TypeScript, lint/format, build, Pint terarah dan PHPStan lulus. Klik langsung setelah login belum diverifikasi.

## Arah lanjutan yang perlu dipilih

Prioritas: konsistensi komponen / navigasi dan alur / keduanya.
Lingkup: dashboard saja / dashboard dan sidebar / seluruh area admin bertahap.
