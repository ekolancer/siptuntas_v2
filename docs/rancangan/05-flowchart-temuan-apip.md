# Flowchart proses bisnis temuan APIP

> **Jenis dokumen:** Flowchart proses bisnis
>
> **Versi:** 3.0
>
> **Status:** Aturan satu rekomendasi aktif disepakati; penerapan dan validasi perubahan dicatat pada dokumen 08
>
> **Pemilik:** [TBD: penanggung jawab proses bisnis]
>
> **Terakhir diperbarui:** 2 November 2026
>
> **Dokumen terkait:** [Perubahan satu rekomendasi](08-single-recommendation.md), [Rencana perbaikan](06-rencana-perbaikan-alur-temuan.md), [Spesifikasi awal](01-spesifikasi-kebutuhan.md), [Matriks akses awal](03-matriks-akses-dan-transisi.md)

APIP adalah Aparat Pengawasan Intern Pemerintah. Alur dimulai saat hasil pemeriksaan dicatat di SIP-TUNTAS. **Satu laporan memiliki banyak temuan; setiap temuan wajib memiliki tepat satu rekomendasi aktif.** Penyelesaian setiap temuan berjalan sendiri; penutupan dilakukan pada tingkat laporan.

Dokumen versi 3 ini menggantikan ketentuan banyak rekomendasi per temuan pada flowchart versi 1 dan 2. Rekomendasi yang telah diarsipkan tetap menjadi riwayat, bukan rekomendasi aktif tambahan dalam proses bisnis. Sebutan **Auditor dibakukan menjadi Verifikator**, yaitu satu peran yang sama. Dokumen rancangan awal dipertahankan sebagai riwayat; perubahan dan hasil implementasi dicatat dalam rencana perbaikan serta laporan validasi.

## 1. Struktur laporan dan alur utama

```mermaid
flowchart TD
    LAP[Laporan APIP] --> T1[Temuan 1]
    LAP --> T2[Temuan 2]
    LAP --> TN[Temuan berikutnya]
    T1 --> R1[Tepat satu rekomendasi aktif untuk Temuan 1]
    T2 --> R2[Tepat satu rekomendasi aktif untuk Temuan 2]
    TN --> RN[Tepat satu rekomendasi aktif untuk setiap temuan berikutnya]
```

Temuan tidak mempunyai agregasi status antar-rekomendasi. Status pada baris temuan mengikuti satu rekomendasi aktifnya yang sudah disetujui Admin. Laporan tetap memeriksa penyelesaian seluruh temuan.

```mermaid
flowchart TD
    A([Hasil pemeriksaan APIP tersedia]) --> B[Admin mencatat laporan dan banyak temuan; setiap temuan tepat satu rekomendasi aktif]
    B --> C[Validasi satu rekomendasi per temuan dan kesamaan nilai acuan keuangan]
    C --> D[Temuan awal BTL; laporan terbuka]
    D --> E[PIC melaksanakan tindak lanjut]
    E --> F[PIC mengirim uraian dan bukti untuk satu rekomendasi aktif temuan]
    F --> G{Pengajuan lengkap dan valid?}
    G -->|Tidak| F
    G -->|Ya| H[Verifikator mengisi usulan SS atau BSS dan deskripsi rekomendasi temuan]
    H --> I[Isi nilai untuk keuangan dan arahan perbaikan untuk BSS]
    I --> J[Admin memvalidasi penilaian terhadap bukti dukung terbaru]
    J --> K{Penilaian sesuai bukti?}
    K -->|Tidak| L[Admin mengembalikan penilaian rekomendasi ke Verifikator dengan alasan]
    L --> H
    K -->|Ya| M[Admin menyetujui; sistem menetapkan status dan nilai resmi dari penilaian Verifikator]
    M --> N{Status rekomendasi yang disetujui SS?}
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
| Kolom status daftar temuan | Hanya satu kolom bernama **Status Rekomendasi**. Pada baris temuan, tampilkan status satu rekomendasi aktif yang disetujui Admin.                                                                                  |
| Status temuan              | SS atau BSS mengikuti persetujuan berlaku atas satu rekomendasi aktif; BTL jika belum ada persetujuan yang berlaku.                                                                                                |
| Tahap proses               | Terpisah dari status resmi, misalnya Menunggu Verifikator, Menunggu Validasi Admin, Perbaikan Verifikator, Perbaikan PIC, atau Selesai. Tampilkan sebagai informasi proses, bukan kolom status keputusan tambahan. |
| Usulan status              | Verifikator wajib memilih SS atau BSS untuk satu rekomendasi aktif temuan.                                                                                                                                         |
| Nilai                      | Wajib pada rekomendasi keuangan; dilarang pada nonkeuangan. Nilai SS harus sama dengan acuan; nilai BSS antara nol dan acuan. Nilai yang disetujui menjadi nilai diakui resmi.                                     |
| Deskripsi verifikasi       | Wajib pada satu rekomendasi aktif; menjelaskan dasar penilaian terhadap bukti.                                                                                                                                     |
| Saran/arah perbaikan       | Wajib ketika BSS. Disimpan terpisah dari teks rekomendasi pemeriksaan asli.                                                                                                                                        |
| Pengembalian               | Tujuan, alasan, rekomendasi terdampak, pelaksana, dan waktu wajib tercatat.                                                                                                                                        |

**BTL** berarti belum ditindaklanjuti sebagai status awal. Dalam aplikasi, BTL juga digunakan ketika penilaian resmi tidak lagi berlaku, sehingga tidak selalu berarti belum pernah ada pengajuan. **BSS** berarti belum sesuai dan **SS** berarti sesuai. Nilai sisa nol tidak otomatis berarti SS.

Pengajuan mengisi satu rekomendasi aktif tepat satu kali dan menghubungkannya dengan satu atau lebih bukti berkas atau tautan. Nilai acuan rekomendasi keuangan harus sama dengan nilai acuan temuan; rekomendasi nonkeuangan tidak memakai nominal. Temuan tanpa rekomendasi aktif atau dengan lebih dari satu rekomendasi aktif tidak sah untuk proses bisnis.

## 3. Dua jalur pengembalian

| Kondisi                                                 | Tindakan Admin                                                                | Hasil                                                                                                                       |
| ------------------------------------------------------- | ----------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| Usulan status, nilai, atau deskripsi tidak sesuai bukti | Kembalikan ke Verifikator dengan alasan wajib untuk rekomendasi aktif temuan. | Tidak menerbitkan persetujuan baru. Verifikator memperbaiki penilaian atas bukti yang sama, lalu mengajukan ulang ke Admin. |
| Penilaian BSS sudah sesuai dengan bukti                 | Setujui BSS, lalu kembalikan ke PIC dengan arahan perbaikan.                  | BSS menjadi status resmi; PIC memperbaiki tindak lanjut dan mengirim bukti versi baru.                                      |

Pengembalian ke PIC tidak melewati Verifikator: bukti baru selalu melalui verifikasi dan validasi Admin kembali. Arahan perbaikan menunjuk satu rekomendasi aktif pada temuan tersebut. Laporan dapat memuat beberapa temuan dengan status berbeda, misalnya Temuan 1 SS dan Temuan 2 BSS; ini tidak menciptakan dua rekomendasi dalam satu temuan.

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

Tiga migration alur v2 dan migration `2026_11_02_000001_enforce_single_active_recommendation` diperlukan sesuai status instalasi. Migration terbaru menambahkan indeks `recommendations_one_active_per_finding` dan berhenti dengan aman jika data lama memiliki rekomendasi aktif ganda; tidak menghapus atau memilih data secara otomatis. Riwayat rekomendasi terarsip tetap diperbolehkan. Migration terbaru sudah diterapkan pada database pengembangan lokal pada 2 November 2026. Bukti validasi v2 tersedia pada [laporan sebelumnya](07-validasi-alur-temuan.md); status perubahan kardinalitas terbaru dicatat pada [dokumen 08](08-single-recommendation.md).

Dasar pemeriksaan implementasi lama: [FindingWorkflow](../../app/Services/FindingWorkflow.php), [FindingController](../../app/Http/Controllers/FindingController.php), [ReportController](../../app/Http/Controllers/ReportController.php), [EvidenceController](../../app/Http/Controllers/EvidenceController.php), [katalog permission](../../config/sip-tuntas/permissions.json), dan [schema](../../database/migrations/2026_10_27_000001_create_sidilan_schema.php).
