# Flowchart proses bisnis temuan APIP

> **Jenis dokumen:** Flowchart proses bisnis
>
> **Versi:** 2.0
>
> **Status:** Diterapkan pada kode; hasil dan batas validasi tercatat pada dokumen 07
>
> **Pemilik:** [TBD: penanggung jawab proses bisnis]
>
> **Terakhir diperbarui:** 1 November 2026
>
> **Dokumen terkait:** [Rencana perbaikan](06-rencana-perbaikan-alur-temuan.md), [Spesifikasi awal](01-spesifikasi-kebutuhan.md), [Matriks akses awal](03-matriks-akses-dan-transisi.md)

APIP adalah Aparat Pengawasan Intern Pemerintah. Alur dimulai saat hasil pemeriksaan dicatat di SIP-TUNTAS. Satu laporan memiliki banyak temuan dan satu temuan memiliki banyak rekomendasi. Penyelesaian setiap temuan berjalan sendiri; penutupan dilakukan pada tingkat laporan.

Dokumen ini menggantikan flowchart versi 1 untuk alur target. Sebutan **Auditor dibakukan menjadi Verifikator**, yaitu satu peran yang sama. Dokumen rancangan awal dipertahankan sebagai riwayat; perubahan dan hasil implementasi dicatat dalam rencana perbaikan serta laporan validasi.

## 1. Alur utama

```mermaid
flowchart TD
    A([Hasil pemeriksaan APIP tersedia]) --> B[Admin mencatat laporan, temuan, unit, inspektorat, dan rekomendasi]
    B --> C[Validasi nilai acuan dan alokasi rekomendasi keuangan]
    C --> D[Temuan awal BTL; laporan terbuka]
    D --> E[PIC melaksanakan tindak lanjut]
    E --> F[PIC mengirim uraian dan bukti untuk seluruh rekomendasi aktif]
    F --> G{Pengajuan lengkap dan valid?}
    G -->|Tidak| F
    G -->|Ya| H[Verifikator mengisi usulan SS atau BSS dan deskripsi untuk setiap rekomendasi]
    H --> I[Isi nilai untuk keuangan dan arahan perbaikan untuk BSS]
    I --> J[Admin memvalidasi penilaian terhadap bukti dukung terbaru]
    J --> K{Penilaian sesuai bukti?}
    K -->|Tidak| L[Admin mengembalikan ke Verifikator dengan alasan dan rekomendasi terdampak]
    L --> H
    K -->|Ya| M[Admin menyetujui; sistem menetapkan status dan nilai resmi dari penilaian Verifikator]
    M --> N{Seluruh rekomendasi temuan SS?}
    N -->|Tidak| O[Temuan BSS; Admin mengembalikan ke PIC dengan arahan perbaikan]
    O --> E
    N -->|Ya| P[Temuan SS dan selesai]
    P --> Q{Seluruh temuan dalam laporan SS yang berlaku?}
    Q -->|Belum| R[Proses temuan lain; laporan tetap terbuka]
    R --> Q
    Q -->|Sudah| S[IRTAMA mengunggah surat Pernyataan Tuntas]
    S --> T[Sekretariat memeriksa seluruh SS dan surat yang berlaku]
    T --> U{Syarat penutupan lengkap?}
    U -->|Tidak| V[Laporan tetap terbuka; lengkapi syarat yang kurang]
    V --> T
    U -->|Ya| W[Sekretariat menutup laporan dengan alasan]
    W --> X([Laporan tertutup; perubahan bisnis terkunci])
```

Admin tidak menginput status atau nominal keputusan kedua. Persetujuan Admin mengambil usulan status dan nilai dari versi penilaian Verifikator yang divalidasi. Jika penilaian keliru, perbaikannya dilakukan Verifikator melalui pengembalian.

## 2. Status dan input wajib

| Elemen                     | Aturan target                                                                                                                                                                                                      |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Status Rekomendasi resmi   | Berasal dari penilaian Verifikator yang disetujui Admin. Usulan belum disetujui tidak menjadi status resmi.                                                                                                        |
| Kolom status daftar temuan | Hanya satu kolom bernama **Status Rekomendasi**. Pada baris temuan, tampilkan agregasi seluruh rekomendasi aktif.                                                                                                  |
| Agregasi temuan            | SS jika seluruh rekomendasi memiliki persetujuan SS berlaku; BSS jika penilaian lengkap yang disetujui memuat BSS; BTL jika belum ada penilaian lengkap yang disetujui dan berlaku.                                |
| Tahap proses               | Terpisah dari status resmi, misalnya Menunggu Verifikator, Menunggu Validasi Admin, Perbaikan Verifikator, Perbaikan PIC, atau Selesai. Tampilkan sebagai informasi proses, bukan kolom status keputusan tambahan. |
| Usulan status              | Verifikator wajib memilih SS atau BSS untuk setiap rekomendasi.                                                                                                                                                    |
| Nilai                      | Wajib pada rekomendasi keuangan; dilarang pada nonkeuangan. Nilai SS harus sama dengan acuan; nilai BSS antara nol dan acuan. Nilai yang disetujui menjadi nilai diakui resmi.                                     |
| Deskripsi verifikasi       | Wajib pada seluruh rekomendasi; menjelaskan dasar penilaian terhadap bukti.                                                                                                                                        |
| Saran/arah perbaikan       | Wajib ketika BSS. Disimpan terpisah dari teks rekomendasi pemeriksaan asli.                                                                                                                                        |
| Pengembalian               | Tujuan, alasan, rekomendasi terdampak, pelaksana, dan waktu wajib tercatat.                                                                                                                                        |

**BTL** berarti belum ditindaklanjuti sebagai status awal. Dalam aplikasi, BTL juga digunakan ketika penilaian resmi tidak lagi berlaku, sehingga tidak selalu berarti belum pernah ada pengajuan. **BSS** berarti belum sesuai dan **SS** berarti sesuai. Nilai sisa nol tidak otomatis berarti SS.

Pengajuan mengisi seluruh rekomendasi aktif tepat satu kali dan menghubungkan setiap rekomendasi dengan bukti berkas atau tautan. Jumlah alokasi rekomendasi keuangan harus sama dengan nilai acuan temuan; nonkeuangan tidak memakai nominal.

## 3. Dua jalur pengembalian

| Kondisi                                                 | Tindakan Admin                                                                  | Hasil                                                                                                                       |
| ------------------------------------------------------- | ------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| Usulan status, nilai, atau deskripsi tidak sesuai bukti | Kembalikan ke Verifikator dengan alasan wajib dan daftar rekomendasi terdampak. | Tidak menerbitkan persetujuan baru. Verifikator memperbaiki penilaian atas bukti yang sama, lalu mengajukan ulang ke Admin. |
| Penilaian BSS sudah sesuai dengan bukti                 | Setujui BSS, lalu kembalikan ke PIC dengan arahan perbaikan.                    | BSS menjadi status resmi; PIC memperbaiki tindak lanjut dan mengirim bukti versi baru.                                      |

Pengembalian ke PIC tidak melewati Verifikator: bukti baru selalu melalui verifikasi dan validasi Admin kembali. Untuk temuan campuran SS/BSS, arahan menunjuk rekomendasi yang perlu diperbaiki. Cakupan pengajuan tetap satu kumpulan lengkap seluruh rekomendasi per temuan, mengikuti mekanisme proyek saat ini.

## 4. Revisi, koreksi, dan pembukaan kembali

```mermaid
flowchart TD
    A([Perubahan diperlukan]) --> B{Laporan tertutup?}
    B -->|Ya| C[IRTAMA membuka kembali dengan alasan dan pilihan temuan terdampak]
    C --> D[Surat lama tidak berlaku untuk penutupan berikutnya]
    D --> E[Batalkan penilaian dan persetujuan aktif temuan terpilih; status BTL]
    E --> F[Verifikasi ulang bukti berlaku atau kirim bukti baru]
    B -->|Tidak| G{Jenis perubahan}
    G -->|Bukti baru| H[Batalkan penilaian dan persetujuan temuan terkait; status BTL]
    H --> F
    G -->|Penilaian Verifikator baru| I[Batalkan persetujuan lama; status BTL; ajukan validasi Admin]
    G -->|Koreksi substansi temuan| J[Alasan dan versi baru; lepas pengajuan aktif; batalkan penilaian dan persetujuan]
    J --> K[PIC mengirim bukti baru; verifikasi dan validasi ulang]
    G -->|Koreksi identitas laporan| L[Terapkan koreksi dan pembatalan pada seluruh temuan laporan]
    L --> K
    G -->|Pengalihan inspektorat| M[Catat alasan dan riwayat; penilaian tetap berlaku]
    M --> N([Akses mengikuti penanggung jawab baru])
    F --> O[Verifikator menilai; Admin memvalidasi]
    I --> O
    K --> O
    O --> P[Setelah semua temuan SS berlaku, IRTAMA unggah Pernyataan Tuntas baru]
    P --> Q[Sekretariat dapat menutup kembali]
```

Riwayat bukti, penilaian, persetujuan, pengembalian, surat, dan penutupan tetap disimpan. Pembukaan kembali hanya membatalkan penilaian temuan yang dipilih; temuan lain dipertahankan.

Surat Pernyataan Tuntas terikat pada versi kondisi penyelesaian laporan, bukan sekadar keberadaan berkas. Perubahan yang membatalkan penyelesaian, penambahan temuan, koreksi identitas laporan, atau pembukaan kembali membatalkan keberlakuan surat untuk penutupan berikutnya. Sesudah seluruh temuan kembali SS, IRTAMA harus mengunggah surat baru. Pengalihan inspektorat saja tidak membatalkan penilaian atau surat.

## 5. Pelaksana

| Peran                               | Tanggung jawab                                                                                                            |
| ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Admin                               | Mencatat laporan/temuan, koreksi, pengalihan, memvalidasi penilaian, dan mengembalikan ke Verifikator atau PIC.           |
| PIC, penanggung jawab tindak lanjut | Melaksanakan tindak lanjut, mengajukan bukti, dan memperbaiki bukti.                                                      |
| Verifikator                         | Menilai bukti; mengisi usulan SS/BSS, nilai keuangan, deskripsi, dan arahan BSS; memperbaiki penilaian yang dikembalikan. |
| IRTAMA                              | Mengunggah Pernyataan Tuntas dan membuka kembali laporan sesuai kewenangan.                                               |
| Sekretariat                         | Memeriksa syarat dan menutup laporan.                                                                                     |

Permission dan cakupan penugasan tetap diperiksa di backend pada setiap tindakan. Pembakuan nama Auditor menjadi Verifikator tidak menciptakan peran tambahan.

## 6. Implementasi dan validasi

Per 1 November 2026, persetujuan Admin mengambil status/nilai penilaian Verifikator; kedua tujuan pengembalian tersedia dan penutupan mensyaratkan surat yang berlaku. Nama tampilan peran dibakukan menjadi Verifikator; kode internal `auditor` dipertahankan agar penugasan lama tetap kompatibel.

Tiga migration tambahan diperlukan pada instalasi yang sudah berjalan. Penerapan ke database utama belum dilakukan dalam pekerjaan ini. Bukti pengujian dan batas validasi tersedia pada [laporan validasi implementasi](07-validasi-alur-temuan.md).

Dasar pemeriksaan implementasi lama: [FindingWorkflow](../../app/Services/FindingWorkflow.php), [FindingController](../../app/Http/Controllers/FindingController.php), [ReportController](../../app/Http/Controllers/ReportController.php), [EvidenceController](../../app/Http/Controllers/EvidenceController.php), [katalog permission](../../config/sip-tuntas/permissions.json), dan [schema](../../database/migrations/2026_10_27_000001_create_sidilan_schema.php).
