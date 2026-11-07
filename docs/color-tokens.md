# Token warna aplikasi

Semua nilai warna aplikasi didefinisikan di `resources/css/tokens.css`, yang diimpor oleh `resources/css/app.css`. Palette merek adalah biru `#2563EB` untuk aksi utama, biru terang `#60A5FA` untuk mode gelap, navy `#0F172A` untuk netral, putih `#FFFFFF`, dan oranye BNPB `#F17B18` untuk identitas. Warna sukses, peringatan, dan kesalahan memiliki primitive tambahan agar status tetap dapat dibedakan; seluruh turunannya tetap global.

## Pemakaian

- Tombol utama: `bg-primary text-primary-foreground hover:bg-primary-hover`.
- Tautan: `text-link`; biru untuk teks lebih gelap dalam mode terang agar kontras cukup. Label tombol memakai `primary-foreground`: putih pada mode terang dan navy pada mode gelap.
- Permukaan: `bg-background`, `bg-card`, `bg-muted`, `bg-surface-selected`.
- Teks: `text-foreground`, `text-muted-foreground`.
- Status: `success`, `warning`, `destructive`, `info`, dengan pasangan `-surface`, `-foreground`, dan `-border`.
- Tombol destruktif: `bg-destructive text-on-destructive`.
- CSS biasa: `color: var(--foreground)` dan `background: var(--card)`.
- Shadow dan overlay: gunakan token global `--shadow-soft`, `--shadow-medium`, `--shadow-strong`, dan `--overlay`.

Definisi mode terang berada pada `:root`, sedangkan perubahan mode gelap berada pada `:root.dark`. Jangan mendefinisikan ulang token pada halaman, layout, atau komponen. Jangan menggunakan primitive `--palette-*` secara langsung di komponen. Tambahkan token semantik di file global jika kebutuhan baru belum terwakili.

Chart membaca warna CSS yang sudah dihitung melalui elemen DOM sebelum mengirimkannya ke canvas. Tooltip dan hover chart juga menggunakan token. Alias `--normal-*` dan `--toast-*` di adapter Sonner hanya menjembatani token global ke API pustaka.

Pengaturan `theme.primary_color` lama tidak diterapkan lagi dan endpoint menolak penulisan baru. Data lama tetap disimpan, tetapi tidak mengubah tema. Pengguna tetap dapat memilih mode terang, gelap, atau sistem melalui pengaturan tampilan. Preview mode memakai token global khusus agar kedua tema dapat ditampilkan bersamaan.

## Pemeriksaan

Jalankan `npm run colors:check`. Pemeriksaan ini juga berjalan pada `npm run check` dan `npm run build`. Ia memeriksa source aplikasi dalam `resources/` terhadap literal warna, kelas palette bawaan, campuran warna lokal, penggunaan primitive, dan redefinisi token global. Adapter pustaka harus tetap mengacu ke token global.

Asset raster, favicon, dan logo statis tidak diproses sebagai stylesheet aplikasi; pemeriksaan ini juga tidak mengubah kode pihak ketiga di `node_modules` atau `vendor`.

## Pemetaan token ke penggunaan

| Peran                    | Token                                                               | Penggunaan                                                                        |
| ------------------------ | ------------------------------------------------------------------- | --------------------------------------------------------------------------------- |
| Aksi utama               | `primary`, `primary-foreground`, `primary-hover`                    | Tombol dan checkbox terpilih                                                      |
| Tautan                   | `link`                                                              | Tautan dan teks interaktif                                                        |
| Interaksi netral         | `accent`, `accent-foreground`, `surface-selected`                   | Hover/select tabel, menu, dan kontrol; berbeda dari aksen merek                   |
| Identitas BNPB           | `brand-accent`                                                      | Garis identitas pada panel login                                                  |
| Teks identitas           | `brand-accent-text`                                                 | Teks merek jika dibutuhkan; jangan memakai oranye mentah untuk teks               |
| Navigasi hover/aktif     | `sidebar-accent`, `sidebar-accent-foreground`                       | Latar dan teks submenu                                                            |
| Judul/ikon grup aktif    | `sidebar-primary`                                                   | Penekanan grup navigasi aktif                                                     |
| Penanda navigasi aktif   | `sidebar-indicator`                                                 | Garis oranye di samping submenu aktif                                             |
| Grafik umum              | `chart-1` sampai `chart-5`                                          | Grafik batang menggunakan urutan lima warna data                                  |
| Grafik status SS/BSS/BTL | `chart-status-ss`, `chart-status-bss`, `chart-status-btl`           | Donut dan legend memakai pemetaan yang sama: teal, amber, slate                   |
| Status dan toast         | `success`, `warning`, `destructive`, `info` dan pasangan turunannya | Badge, validasi, pemberitahuan; foreground mengikuti warna status pada tema aktif |

`inverse-accent` tetap digunakan untuk teks pada panel navy login. Aksen merek oranye digunakan pada penanda, bukan menggantikan warna tautan, aksi, atau status. Warna grafik tidak dianggap menjamin aksesibilitas hanya karena hue berbeda: label teks dan legend tetap diperlukan.
