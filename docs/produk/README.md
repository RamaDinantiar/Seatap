# Dokumentasi Pengembangan Seatap

Seatap adalah platform untuk **mencari, menyewa, dan mengelola kos dalam satu tempat**. Pencari kos menemukan kamar yang benar-benar tersedia, penghuni membayar sewa secara online, dan pemilik kos mengelola kamar, tagihan, serta pemasukan dari satu dashboard.

Versi dokumen: **1.0** · Tanggal: **30 Oktober 2026** · Status: **Draf untuk pengembangan MVP**

## Daftar dokumen

| No  | Dokumen                                            | Isi                                                                                         | Pembaca utama                |
| --- | -------------------------------------------------- | ------------------------------------------------------------------------------------------- | ---------------------------- |
| 01  | [PRD](./01-PRD.md)                                 | Tujuan produk, persona, cakupan MVP, user story, kriteria penerimaan, aturan bisnis, metrik | Semua tim                    |
| 02  | [TRD](./02-TRD.md)                                 | Arsitektur, stack, integrasi pembayaran & WhatsApp, keamanan, infrastruktur                 | Developer                    |
| 03  | [App Flow](./03-App-Flow.md)                       | Peta situs, alur pengguna per role, diagram status                                          | Developer, desainer          |
| 04  | [UI/UX Design Brief](./04-UIUX-Design-Brief.md)    | Identitas visual, token desain, komponen, spesifikasi layar dashboard, revisi teks          | Desainer, developer frontend |
| 05  | [Backend Schema](./05-Backend-Schema.md)           | ERD, tabel, enum, index, constraint, query laporan                                          | Developer backend            |
| 06  | [Implementation Plan](./06-Implementation-Plan.md) | Fase, sprint, task, definisi selesai, pengujian, peluncuran                                 | Semua tim                    |
| 07  | [Panduan UAT](./07-UAT-Panduan.md)                 | Kartu tugas uji penerimaan untuk pemilik pilot & penyewa, lembar temuan, kriteria lulus     | Product, QA, pemilik pilot   |

## Keputusan utama yang sudah disepakati

| Topik        | Keputusan                                                                                                                                               |
| ------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Nama produk  | **Seatap** (ditulis "Seatap" dalam kalimat; logotype bertuliskan "SeaTap")                                                                              |
| Model produk | Marketplace pencarian kos + aplikasi manajemen kos                                                                                                      |
| Role         | Pengunjung, **Penyewa** (pencari kos → penghuni), **Pemilik Kos**, Admin Platform (internal)                                                            |
| Alur dana    | Pembayaran masuk **langsung ke sub-akun Xendit milik pemilik kos** (xenPlatform). Seatap tidak menampung dana.                                          |
| Monetisasi   | **Gratis untuk MVP**. Paket langganan disiapkan untuk fase berikutnya.                                                                                  |
| Alur sewa    | Ajukan sewa → disetujui pemilik → bayar tagihan pertama → menjadi penghuni                                                                              |
| Login        | Kata sandi atau Google. OTP WhatsApp untuk verifikasi nomor dan reset kata sandi. Tagihan bisa dibayar lewat link tanpa login.                          |
| Stack        | Laravel 13 + Inertia + React (TypeScript), Tailwind CSS v4 + shadcn/ui, PostgreSQL + PostGIS, Redis, Xendit, WhatsApp Business API resmi, Cloudflare R2 |
| Visual       | Palet monokrom (Charcoal, Cool Gray, Ice Gray, White Smoke), font Lexend dan Inter                                                                      |

## Istilah yang dipakai di semua dokumen

| Istilah            | Arti                                                                                                  |
| ------------------ | ----------------------------------------------------------------------------------------------------- |
| **Properti**       | Satu bangunan kos (contoh: "Kos Melati Depok"). Satu pemilik bisa memiliki beberapa properti.         |
| **Tipe kamar**     | Kelompok kamar dengan harga dan fasilitas yang sama di satu properti (contoh: "Kamar AC + KM Dalam"). |
| **Kamar**          | Satu unit kamar dengan nomor (contoh: "Kamar 12").                                                    |
| **Penyewa**        | Akun pengguna yang mencari kos. Disebut **penghuni** saat memiliki masa sewa yang aktif.              |
| **Penghunian**     | Catatan masa sewa satu penghuni di satu kamar (tanggal mulai, tanggal berakhir, tarif).               |
| **Pengajuan sewa** | Permintaan sewa dari pencari kos kepada pemilik.                                                      |
| **Tagihan**        | Kewajiban bayar untuk satu periode (contoh: sewa November 2026).                                      |
| **Pembayaran**     | Satu percobaan pembayaran atas tagihan melalui payment gateway.                                       |
| **Link bayar**     | Tautan unik ke halaman pembayaran satu tagihan, bisa dibuka tanpa login.                              |

## Hal yang masih perlu dikonfirmasi

Daftar lengkap ada di bagian _Pertanyaan Terbuka_ pada PRD. Tiga yang paling mendesak:

1. Siapa yang menanggung biaya transaksi payment gateway: pemilik (default) atau penghuni.
2. Persyaratan verifikasi (KYC) sub-akun Xendit untuk pemilik kos perorangan.
3. Mitra penyedia WhatsApp Business API (BSP) yang dipilih, karena template pesan perlu disetujui Meta sebelum peluncuran.
