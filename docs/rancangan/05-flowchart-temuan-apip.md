# Flowchart proses bisnis temuan APIP

> **Jenis dokumen:** Flowchart proses bisnis
>
> **Versi:** 4.0
>
> **Status:** Dokumentasi implementasi existing, ditelusuri pada commit `4c8641e`
>
> **Pemilik:** [TBD: penanggung jawab proses bisnis]
>
> **Terakhir diperbarui:** 23 November 2026
>
> **Dokumen terkait:** [Workflow mandiri per saran](11-workflow-per-saran.md), [Riwayat aturan satu rekomendasi](08-single-recommendation.md), [Rencana perbaikan awal](06-rencana-perbaikan-alur-temuan.md), [Spesifikasi awal](01-spesifikasi-kebutuhan.md), [Matriks akses awal](03-matriks-akses-dan-transisi.md)

APIP adalah Aparat Pengawasan Intern Pemerintah. Alur dimulai saat hasil pemeriksaan dicatat di SIP-TUNTAS. **Satu laporan memiliki banyak temuan; setiap temuan wajib memiliki 1 sampai 200 saran aktif.** Saran dan rekomendasi merujuk pada entitas yang sama. Setiap saran memiliki bukti, penilaian, persetujuan, status, dan tahap proses mandiri. Temuan tuntas jika seluruh saran aktifnya SS yang berlaku; penutupan dilakukan pada tingkat laporan.

Versi 4 menggantikan aturan tepat satu rekomendasi aktif pada versi 3 dan dokumen 08. Saran terarsip tetap menjadi riwayat dan tidak dihitung dalam penyelesaian aktif. Sebutan Auditor pada rancangan lama dibakukan menjadi **Verifikator**. Dokumen ini menjelaskan implementasi, bukan usulan perubahan; nama pelaksana merupakan sebutan bisnis, sedangkan otorisasi aktual mengikuti permission dan cakupan akun.

## 1. Struktur laporan dan alur utama

```mermaid
flowchart TD
    LAP[Laporan APIP] --> T1[Temuan 1]
    LAP --> T2[Temuan 2]
    LAP --> TN[Temuan berikutnya]
    T1 --> R11[Saran 1: proses mandiri]
    T1 --> R12[Saran 2 sampai 200: proses mandiri]
    T2 --> R2[1 sampai 200 saran aktif]
    TN --> RN[1 sampai 200 saran aktif]
```

Saran A dapat selesai sementara saran B pada temuan yang sama masih menunggu bukti. Pengajuan atau penilaian saran B tidak membatalkan hasil saran A. Status penyelesaian dan progres temuan dihitung dari seluruh saran aktif, bukan dari satu keputusan untuk seluruh temuan.

```mermaid
flowchart TD
    A([Hasil pemeriksaan APIP tersedia]) --> B[Admin mencatat laporan dan temuan dengan 1 sampai 200 saran aktif]
    B --> C[Validasi saran; jumlahkan acuan saran keuangan menjadi acuan temuan]
    C --> D[Saran awal BTL; laporan terbuka]
    D --> E[PIC melaksanakan tindak lanjut]
    E --> F[PIC mengirim uraian dan bukti untuk saran yang dipilih]
    F --> G{Pengajuan lengkap dan valid?}
    G -->|Tidak| F
    G -->|Ya| H[Verifikator menilai saran: usulan SS atau BSS dan deskripsi verifikasi]
    H --> I[Isi nilai untuk keuangan dan arahan perbaikan untuk BSS]
    I --> J[Admin memvalidasi penilaian terhadap bukti dukung terbaru]
    J --> K{Penilaian sesuai bukti?}
    K -->|Tidak| L[Admin mengembalikan penilaian rekomendasi ke Verifikator dengan alasan]
    L --> H
    K -->|Ya| M[Admin menyetujui; sistem menetapkan status dan nilai resmi dari penilaian Verifikator]
    M --> N{Status rekomendasi yang disetujui SS?}
    N -->|Tidak| O[Setujui BSS sekaligus kembalikan saran ke PIC dengan alasan dan arahan]
    O --> E
    N -->|Ya| P[Saran SS dan selesai; hitung ulang progres temuan]
    P --> Q{Seluruh saran aktif seluruh temuan SS yang berlaku?}
    Q -->|Belum| R[Proses saran lain; laporan tetap terbuka]
    R --> E
    Q -->|Sudah| S[IRTAMA mengunggah surat Pernyataan Tuntas]
    S --> T[Sekretariat memeriksa seluruh SS dan surat yang berlaku]
    T --> U{Syarat penutupan lengkap?}
    U -->|Tidak| V[Laporan tetap terbuka; lengkapi syarat yang kurang]
    V --> T
    U -->|Ya| W[Sekretariat menutup laporan dengan alasan]
    W --> X([Laporan tertutup; perubahan bisnis terkunci])
```

Admin tidak menginput status atau nominal keputusan kedua. Persetujuan Admin mengambil usulan status dan nilai dari versi penilaian Verifikator yang divalidasi. Jika penilaian keliru, perbaikannya dilakukan Verifikator melalui pengembalian.

**Pengecualian data historis:** kode menerima penyelesaian saran dari hasil impor historis SS yang sah tanpa rangkaian bukti, review, dan persetujuan baru. Jika seluruh temuan laporan memenuhi `isHistoricallyComplete`, penutupan tidak mensyaratkan unggahan Pernyataan Tuntas baru. Untuk laporan lainnya, surat yang berlaku tetap wajib. Diagram utama menggambarkan alur operasional biasa, bukan jalur impor historis.

## 2. Status dan input wajib

| Elemen                          | Aturan existing                                                                                                                                                                       |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Kardinalitas                    | Setiap temuan wajib memiliki 1 sampai 200 saran aktif; saran dapat berupa keuangan maupun nonkeuangan.                                                                                |
| Status resmi saran              | BTL, BSS, atau SS. SS/BSS berasal dari penilaian Verifikator yang disetujui Admin, bukan sekadar pengajuan bukti atau usulan penilaian.                                               |
| Penyelesaian temuan             | Tuntas hanya jika seluruh saran aktif SS yang berlaku. Selain itu belum tuntas.                                                                                                       |
| Progres temuan                  | Belum ada saran SS, Parsial jika sebagian saran SS, dan Tuntas jika seluruhnya SS pada detail temuan. Persentase menghitung jumlah saran SS, bukan nominal atau bobot substansi.      |
| Agregat internal temuan         | `business_status` tetap SS jika semua saran SS; BSS jika ada BSS atau sebagian SS; selain itu BTL. Ini ringkasan teknis, bukan penilaian setiap saran. BSS tidak sama dengan Parsial. |
| Tahap proses per saran          | Menunggu bukti PIC, Menunggu Verifikator, Menunggu validasi Admin, Perbaikan PIC, Perbaikan Verifikator, atau Selesai. Terpisah dari status resmi.                                    |
| Usulan dan deskripsi verifikasi | Verifikator wajib memilih SS/BSS serta mengisi dasar penilaian untuk setiap saran target.                                                                                             |
| Nilai keuangan                  | Nilai pengajuan dan penilaian wajib diisi untuk saran keuangan; nominal dilarang pada nonkeuangan. Nilai penilaian SS sama dengan acuan saran; BSS antara nol dan acuan.              |
| Nilai temuan                    | Acuan temuan berasal dari jumlah acuan saran keuangan aktif. Nilai diakui mengikuti persetujuan yang masih berlaku, bukan nilai pengajuan. Sisa nol tidak otomatis berarti SS.        |
| Arahan perbaikan                | Wajib ketika BSS; terpisah dari teks saran pemeriksaan asli.                                                                                                                          |
| Pengembalian                    | Tujuan, alasan, saran terdampak, pelaksana, dan waktu dicatat.                                                                                                                        |

**BTL** berarti belum ditindaklanjuti sebagai status awal. Dalam aplikasi, BTL juga digunakan ketika penilaian resmi tidak lagi berlaku, sehingga tidak selalu berarti belum pernah ada pengajuan. **BSS** berarti belum sesuai dan **SS** berarti sesuai. Nilai sisa nol tidak otomatis berarti SS.

Antarmuka menampilkan formulir dan riwayat per saran. Setiap saran yang diajukan wajib memiliki uraian tindak lanjut dan sedikitnya satu berkas atau tautan bukti. Backend juga menerima beberapa saran aktif dalam satu pengajuan, masing-masing tepat satu kali; tetapi setiap lampiran hanya boleh dikaitkan ke satu saran, bukan dibagikan ke beberapa saran dalam pengajuan tersebut. Proses hanya mengganti keadaan aktif saran target. Saran lain dalam temuan tetap mempertahankan pengajuan, penilaian, dan persetujuannya.

## 3. Dua jalur pengembalian

| Kondisi                                                 | Tindakan Admin                                                                | Hasil                                                                                                                       |
| ------------------------------------------------------- | ----------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| Usulan status, nilai, atau deskripsi tidak sesuai bukti | Kembalikan ke Verifikator dengan alasan wajib untuk rekomendasi aktif temuan. | Tidak menerbitkan persetujuan baru. Verifikator memperbaiki penilaian atas bukti yang sama, lalu mengajukan ulang ke Admin. |
| Penilaian BSS sudah sesuai dengan bukti                 | Setujui BSS, lalu kembalikan ke PIC dengan arahan perbaikan.                  | BSS menjadi status resmi; PIC memperbaiki tindak lanjut dan mengirim bukti versi baru.                                      |

Pengembalian ke PIC tidak melewati Verifikator: bukti perbaikan selalu melalui verifikasi dan validasi Admin kembali. Persetujuan BSS dan pengembalian ke PIC merupakan satu tindakan (`return_pic`); BSS tidak dapat disetujui tanpa jalur perbaikan tersebut. Selama menunggu bukti perbaikan, BSS tetap resmi. Setelah bukti baru dikirim, penilaian dan persetujuan lama saran target dibatalkan, status kembali BTL sampai persetujuan berikutnya.

Pengembalian ke Verifikator hanya tersedia untuk penilaian terbaru yang menunggu validasi. Tindakan ini tidak menerbitkan persetujuan; Verifikator menilai ulang bukti yang sama. Pengembalian tidak membatalkan hasil saran lain. Contoh: Saran A SS dan Saran B BSS pada satu temuan menghasilkan progres Parsial dan temuan belum tuntas.

## 4. Revisi, koreksi, dan pembukaan kembali

```mermaid
flowchart TD
    A([Perubahan diperlukan]) --> B{Laporan tertutup?}
    B -->|Ya| C[IRTAMA membuka kembali dengan alasan dan pilihan temuan terdampak]
    C --> D[Surat lama tidak berlaku untuk penutupan berikutnya]
    D --> E[Persetujuan saran tetap berlaku; catat temuan terdampak dan naikkan versi penguncian]
    E --> G{Jenis perubahan berikutnya}
    B -->|Tidak| G
    G -->|Bukti baru| H[Batalkan penilaian dan persetujuan saran target; status BTL]
    H --> F[Verifikator menilai bukti terbaru; Admin memvalidasi]
    G -->|Penilaian baru| I[Batalkan persetujuan saran target; status BTL; tunggu validasi Admin]
    I --> O[Admin memvalidasi penilaian terbaru]
    G -->|Koreksi substansi saran atau temuan| J[Tentukan saran terdampak; batalkan pengajuan, penilaian, dan persetujuannya]
    J --> K[PIC mengirim bukti baru untuk saran terdampak]
    K --> F
    G -->|Tambah saran| RS[Saran baru BTL; saran lain tetap berlaku]
    RS --> K
    G -->|Koreksi identitas laporan| L[Perbarui identitas; batalkan surat, bukan persetujuan saran]
    G -->|Pengalihan inspektorat| M[Catat alasan dan riwayat; penilaian dan surat tetap berlaku]
    M --> N([Akses mengikuti penanggung jawab baru])
    F --> O
    O --> P{Seluruh saran aktif kembali SS yang berlaku?}
    L --> P
    P -->|Belum| K
    P -->|Sudah| ST[IRTAMA unggah Pernyataan Tuntas baru jika surat tidak berlaku]
    ST --> Q[Sekretariat dapat menutup kembali]
```

Riwayat bukti, penilaian, persetujuan, pengembalian, surat, dan penutupan tetap disimpan. **Pembukaan kembali tidak otomatis membatalkan penilaian atau persetujuan saran**, termasuk pada temuan yang dipilih. Pilihan temuan terdampak wajib dicatat untuk audit dan pembaruan versi penguncian; pembatalan hasil terjadi melalui tindakan koreksi atau revisi sesudahnya.

Koreksi substansi bersama temuan harus mengidentifikasi saran terdampak. Koreksi isi, jenis, atau acuan saran membatalkan hasil aktif saran tersebut dan menaikkan versi substansinya; saran lain dipertahankan. Pengubahan urutan saja pada koreksi temuan tidak membatalkan persetujuan atau menaikkan versi substansi saran, tetapi jalur koreksi tersebut tetap membatalkan surat laporan. Pengarsipan memerlukan alasan dan menyisakan minimal satu saran aktif. Penambahan saran memulai proses baru dari BTL.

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

Penelusuran memakai graph Graphify pada commit `4c8641e` sebagai peta hubungan, lalu memeriksa kode sumber untuk memastikan kardinalitas, transisi, dan syarat penutupan. Graph bukan bukti mandiri atas seluruh aturan bisnis.

Perubahan database yang relevan:

- [Migration banyak saran aktif](../../database/migrations/2026_11_21_000001_allow_multiple_active_recommendations.php) melepas pembatas tepat satu saran aktif per temuan dari migration lama.
- [Migration keadaan workflow per saran](../../database/migrations/2026_11_21_000002_add_recommendation_workflow_state.php) menambahkan keadaan proses pada rekomendasi.

Dokumen ini tidak menyatakan migration telah diterapkan pada suatu database. Status penerapan harus diperiksa pada lingkungan tujuan; tidak ada migration atau penghapusan data yang dijalankan untuk pembaruan dokumentasi ini. [Laporan validasi lama](07-validasi-alur-temuan.md) dan [dokumen 08](08-single-recommendation.md) merupakan riwayat, bukan validasi aturan banyak saran saat ini.

Dasar pemeriksaan implementasi:

| Sumber                                                                                                                                                                                                                                           | Aturan yang ditelusuri                                                                                                           |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------- |
| [FindingWorkflow](../../app/Services/FindingWorkflow.php)                                                                                                                                                                                        | Batas 1 sampai 200 saran, transisi per saran, agregat temuan, koreksi, pembukaan dan penutupan laporan.                          |
| [EvidenceController](../../app/Http/Controllers/EvidenceController.php)                                                                                                                                                                          | Validasi pengajuan, saran target, dan bukti.                                                                                     |
| [FindingController](../../app/Http/Controllers/FindingController.php)                                                                                                                                                                            | Tindakan koreksi, verifikasi, validasi, dan pengembalian.                                                                        |
| [ReportController](../../app/Http/Controllers/ReportController.php)                                                                                                                                                                              | Tindakan laporan dan penyajian data.                                                                                             |
| [CompletionStatementService](../../app/Services/CompletionStatementService.php)                                                                                                                                                                  | Surat terikat pada keadaan penyelesaian; validasi berkas dan pembatalan surat.                                                   |
| [RecommendationWorkflow](../../resources/js/components/findings/RecommendationWorkflow.vue)                                                                                                                                                      | Formulir, tahap proses, dan riwayat ditampilkan per saran.                                                                       |
| [Detail temuan](../../resources/js/pages/Findings/Show.vue)                                                                                                                                                                                      | Progres berdasarkan jumlah saran SS.                                                                                             |
| [RecommendationLifecycleTest](../../tests/Feature/RecommendationLifecycleTest.php), [RecommendationCapacityTest](../../tests/Feature/RecommendationCapacityTest.php), [CompletionStatementTest](../../tests/Feature/CompletionStatementTest.php) | Pengujian terkait kemandirian proses, kapasitas saran, dan syarat surat/penutupan; keberadaan tes bukan klaim hasil eksekusinya. |
