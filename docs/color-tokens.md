# Token warna aplikasi

| Metadata   | Nilai                                                                                    |
| ---------- | ---------------------------------------------------------------------------------------- |
| Diperbarui | 2026-11-23                                                                               |
| Status     | Referensi turunan source; nilai/fitur dicocokkan dengan implementasi lokal               |
| Pemilik    | TBD                                                                                      |
| Terkait    | [Design system](./design-system.md), [Panduan custom layout](./panduan-custom-layout.md) |

Semua nilai warna aplikasi didefinisikan di `resources/css/tokens.css`, yang diimpor oleh `resources/css/app.css`. Palette merek adalah biru `#2563EB` untuk aksi utama, biru terang `#60A5FA` untuk aksen pada permukaan navy, navy `#0F172A` untuk netral, putih `#FFFFFF`, dan oranye BNPB `#F17B18` untuk identitas. Warna sukses, peringatan, dan kesalahan memiliki primitive tambahan agar status tetap dapat dibedakan; seluruh turunannya tetap global.

## Pemakaian

- Tombol utama: `bg-primary text-primary-foreground hover:bg-primary-hover`.
- Tautan: `text-link`; biru untuk teks lebih gelap dalam mode terang agar kontras cukup. Label tombol memakai `primary-foreground`: putih pada mode terang dan navy pada mode gelap.
- Permukaan: `bg-background`, `bg-card`, `bg-muted`, `bg-surface-selected`.
- Teks: `text-foreground`, `text-muted-foreground`.
- Status: `success`, `warning`, `destructive`, `info`, dengan pasangan `-surface`, `-foreground`, dan `-border`.
- Tombol destruktif: `bg-destructive text-on-destructive`.
- CSS biasa: `color: var(--foreground)` dan `background: var(--card)`.
- Shadow dan overlay: gunakan token global `--shadow-soft`, `--shadow-medium`, `--shadow-strong`, dan `--overlay`.

Aplikasi hanya menggunakan mode terang. Preferensi gelap/sistem lama diabaikan dan dibersihkan saat aplikasi dimuat. Semua definisi semantik berada pada `:root`. Jangan mendefinisikan ulang token pada halaman, layout, atau komponen.

Pengelola dengan permission `settings.theme.manage` dapat mengubah seluruh primitive `--palette-*` pada **Pengaturan aplikasi → Palette global**. Daftar field dan nilai bawaan dibaca dari `tokens.css`, sehingga tidak ada salinan palette terpisah. Nilai tersimpan pada kunci `theme.palette_*` di database. Server memvalidasi HEX enam digit dan hanya menerapkan token yang terdaftar melalui satu blok `:root` pada dokumen. Semua token semantik mengikuti perubahan tersebut.

Form menyediakan pemilih warna dan input HEX. Hanya warna yang diubah yang dikirim; alias seperti warna data pertama tetap mengikuti primary sampai diberi nilai tersendiri. Setelah menyimpan palette, satu adapter tema global memperbarui primitive pada root dokumen sehingga warna langsung diterapkan tanpa memuat ulang halaman atau membuang draft tab lain. Perangkat pengguna lain menerima perubahan pada pemuatan halaman berikutnya. Perubahan dicatat melalui audit pengaturan yang sudah ada. Kombinasi warna pilihan admin tetap perlu diperiksa kontrasnya.

Chart membaca warna CSS yang sudah dihitung melalui elemen DOM sebelum mengirimkannya ke canvas. Tooltip dan hover chart juga menggunakan token. Alias `--normal-*` dan `--toast-*` di adapter Sonner hanya menjembatani token global ke API pustaka.

Pengaturan `theme.primary_color` lama tetap diabaikan; gunakan field palette global yang terdaftar. Nilai lama tidak dihapus.

## Pemeriksaan

Jalankan `npm run colors:check`. Pemeriksaan ini juga berjalan pada `npm run check` dan `npm run build`. Ia memeriksa source aplikasi dalam `resources/` terhadap literal warna, kelas palette bawaan, campuran warna lokal, penggunaan primitive, dan redefinisi token global. Adapter pustaka harus tetap mengacu ke token global.

Asset raster, favicon, dan logo statis tidak diproses sebagai stylesheet aplikasi; pemeriksaan ini juga tidak mengubah kode pihak ketiga di `node_modules` atau `vendor`.

## Pemetaan token ke penggunaan

| Peran                    | Token                                                               | Penggunaan                                                               |
| ------------------------ | ------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Aksi utama               | `primary`, `primary-foreground`, `primary-hover`                    | Tombol dan checkbox terpilih                                             |
| Tautan                   | `link`                                                              | Tautan dan teks interaktif                                               |
| Interaksi netral         | `accent`, `accent-foreground`, `surface-selected`                   | Hover/select tabel, menu, dan kontrol; berbeda dari aksen merek          |
| Identitas BNPB           | `brand-accent`                                                      | Garis identitas pada panel login                                         |
| Teks identitas           | `brand-accent-text`                                                 | Teks merek jika dibutuhkan; jangan memakai oranye mentah untuk teks      |
| Navigasi hover/aktif     | `sidebar-accent`, `sidebar-accent-foreground`                       | Latar dan teks submenu                                                   |
| Judul/ikon grup aktif    | `sidebar-primary`                                                   | Penekanan grup navigasi aktif                                            |
| Penanda navigasi aktif   | `sidebar-indicator`                                                 | Garis oranye di samping submenu aktif                                    |
| Grafik umum              | `chart-1` sampai `chart-5`                                          | Grafik batang menggunakan urutan lima warna data                         |
| Grafik status SS/BSS/BTL | `chart-status-ss`, `chart-status-bss`, `chart-status-btl`           | Donut dan legend memakai pemetaan yang sama: teal, amber, slate          |
| Status dan toast         | `success`, `warning`, `destructive`, `info` dan pasangan turunannya | Badge, validasi, pemberitahuan; foreground mengikuti warna status global |

`inverse-accent` tetap digunakan untuk teks pada panel navy login. Aksen merek oranye digunakan pada penanda, bukan menggantikan warna tautan, aksi, atau status. Warna grafik tidak dianggap menjamin aksesibilitas hanya karena hue berbeda: label teks dan legend tetap diperlukan.

## Penyimpanan per bagian

Pengaturan aplikasi dibagi menjadi tab Identitas situs, Palette global, SMTP, Keamanan akun, Retensi log, dan Monitoring. Tiap tab memiliki form, status perubahan, pesan validasi, dan tombol simpan tersendiri. Menyimpan satu tab tidak mengirim nilai tab lain. Draft tetap berada di memori saat berpindah tab; memuat ulang atau meninggalkan halaman dapat membuang draft yang belum disimpan.

Sebelum menyimpan atau mengirim email uji, aplikasi memeriksa status konfirmasi password. Jika konfirmasi kedaluwarsa, dialog di halaman yang sama meminta password lalu melanjutkan tindakan semula setelah berhasil. Middleware `password.confirm` tetap aktif di server. Password tidak disimpan pada draft atau browser storage.
