# Workflow mandiri per saran

## Tujuan dan aturan bisnis

Satu laporan memiliki banyak temuan. Setiap temuan memiliki minimal satu saran aktif, dengan batas teknis 200. Setiap saran menjalani pengajuan bukti, verifikasi, pengembalian, dan persetujuan sendiri. Dokumen ini menggantikan aturan kardinalitas satu saran pada dokumen 05 dan 08; hasil validasi historis di dokumen tersebut bukan bukti validasi perubahan ini.

| Tingkat | Status | Aturan |
| --- | --- | --- |
| Saran | BTL, BSS, SS | Mengikuti penilaian yang berlaku pada versi saran tersebut. |
| Temuan | Belum tuntas, Tuntas | Tuntas hanya jika seluruh saran aktif memiliki SS yang berlaku. |
| Progres temuan | Belum ada saran SS, Parsial, Seluruh saran SS | Parsial berarti sebagian, bukan seluruh, saran aktif SS. BSS bukan sinonim Parsial. |
| Laporan | Terbuka, Ditutup | Penutupan mensyaratkan seluruh temuan tuntas dan Pernyataan Tuntas yang berlaku. |

Persentase, bila ditampilkan, merupakan persentase jumlah saran SS, bukan persentase penyelesaian substansi atau nominal. Total nilai temuan merupakan jumlah nilai acuan saran keuangan aktif; saran nonkeuangan tidak memakai nominal.

## Alur per saran

```mermaid
flowchart TD
    A[Saran aktif BTL] --> B[PIC mengajukan bukti untuk saran ini]
    B --> C[Verifikator menilai SS atau BSS]
    C --> D[Admin memeriksa penilaian]
    D --> E[Persetujuan SS]
    D --> F[Persetujuan BSS dan pengembalian ke PIC]
    D --> G[Pengembalian ke Verifikator]
    F --> B
    G --> C
    E --> H[Saran selesai]
```

Lampiran atau tautan dalam satu pengajuan hanya terkait satu saran. Pengajuan saran B tidak membatalkan pengajuan, review, atau persetujuan saran A. Nilai pengajuan dan review tidak otomatis mengurangi sisa; nilai diakui mengikuti persetujuan yang masih berlaku.

## Koreksi dan riwayat

- Koreksi isi, jenis, atau nilai acuan membuka ulang saran yang berubah dan membatalkan penilaian aktifnya. Riwayat tetap ada.
- Mengubah urutan tidak mengubah versi substansi dan tidak membatalkan persetujuan.
- Menambah saran memulai saran baru dari BTL. Hasil saran lain tetap berlaku.
- Koreksi substansi bersama temuan harus mengidentifikasi saran terdampak.
- Mengarsipkan saran memerlukan alasan dan audit; minimal satu saran aktif tetap wajib.
- Perubahan yang memengaruhi kelayakan penutupan membatalkan Pernyataan Tuntas terkait.
- Laporan ditutup menolak perubahan. Petugas berwenang wajib membuka kembali lebih dahulu; pembukaan laporan sendiri tidak otomatis menghapus persetujuan tiap saran.

## Data development dan penerapan

Tidak ada penghapusan otomatis saat migration. Konversi lengkap riwayat development bukan syarat penerimaan. Pembersihan data dilakukan eksplisit melalui CLI berdasarkan scope yang diperiksa operator. Jangan menjalankan migration atau penghapusan pada data yang tidak diizinkan.

Status implementasi dan hasil pemeriksaan harus mengikuti hasil tes aktual, bukan sekadar aturan dalam dokumen ini.

## Kriteria penerimaan

1. Pencatatan 1 sampai 200 saran berhasil; 0 dan 201 ditolak tanpa penyimpanan sebagian.
2. Saran A dapat SS sementara B belum diajukan; proses B tidak membatalkan A.
3. Bukti tidak dapat dibagikan dalam satu pengajuan ke beberapa saran.
4. Pengembalian dan koreksi setelah SS hanya memengaruhi saran target.
5. ID lintas temuan, versi usang, dan aksi tanpa izin ditolak.
6. Sebagian SS menghasilkan Parsial dan Belum tuntas; seluruh SS menghasilkan Tuntas.
7. Penutupan laporan ditolak sampai seluruh saran aktif SS dan surat berlaku.
8. Nominal dashboard, ekspor, dan detail berasal dari hasil masing-masing saran yang berlaku.
9. CLI menghapus hanya scope eksplisit, dengan pratinjau, konfirmasi, audit, dan perlindungan berkas yang masih dipakai.

## Arah antarmuka

Tampilan mengikuti desain SIP-TUNTAS yang sudah ada: ENERGY 1 / RHYTHM 1 / MOTION 1. Warna, tipografi, dan komponen dipertahankan agar perubahan workflow tidak mengubah kebiasaan pengguna. Pengelompokan per saran membedakan target tindakan; label progres memisahkan penilaian substansi dari penyelesaian temuan. Tidak ada aset visual baru.
