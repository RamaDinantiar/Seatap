# 06 · Implementation Plan Seatap

|                 |                                                                                                                                                              |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Versi           | 1.0                                                                                                                                                          |
| Tanggal         | 30 Oktober 2026                                                                                                                                              |
| Dokumen terkait | [PRD](./01-PRD.md) · [TRD](./02-TRD.md) · [App Flow](./03-App-Flow.md) · [UI/UX Brief](./04-UIUX-Design-Brief.md) · [Backend Schema](./05-Backend-Schema.md) |

---

## 1. Strategi

**Bangun sisi pemilik lebih dulu, baru marketplace.**

Alasannya:

1. Pemilik kos langsung mendapat manfaat dari fitur manajemen dan pembayaran, walaupun pencari kos belum banyak.
2. Setiap pemilik yang memakai Seatap membawa data kamar yang akurat. Data inilah yang membuat pencarian Seatap layak dipakai saat marketplace dibuka.
3. Alur uang (tagihan dan pembayaran) adalah bagian paling berisiko, sehingga perlu diuji dengan pengguna nyata paling awal.

Karena itu pengembangan dibagi menjadi dua rilis:

| Rilis                           | Isi                                                                                                        | Pengguna                                         |
| ------------------------------- | ---------------------------------------------------------------------------------------------------------- | ------------------------------------------------ |
| **Rilis 1 · Pilot Pemilik**     | Akun, properti & kamar, penghuni, tagihan, pembayaran online, portal penghuni, keluhan, dashboard dasar    | 3–5 pemilik kos pilot dan penghuninya (undangan) |
| **Rilis 2 · Peluncuran Publik** | Landing page, pencarian & peta, detail kos, pengajuan sewa, pengeluaran, laporan, admin platform, SEO, PWA | Publik di area peluncuran                        |

## 2. Asumsi tim dan waktu

| Peran                                  | Jumlah                           | Catatan                                                      |
| -------------------------------------- | -------------------------------- | ------------------------------------------------------------ |
| Full-stack developer (Laravel + React) | 2                                | Salah satu memegang integrasi pembayaran                     |
| UI/UX designer                         | 1 (paruh waktu setelah sprint 3) | Menyelesaikan layar dashboard sebelum sprint terkait dimulai |
| Product owner / QA                     | 1 (Anda)                         | Menerima fitur, uji penerimaan, menghubungi pemilik pilot    |

- Sprint **2 minggu**. Total **9 sprint + sprint 0** ≈ **19 minggu** (sekitar 4,5 bulan).
- Jika hanya ada **1 developer**, perkirakan sekitar **1,7×** lebih lama (±8 bulan). Kurangi cakupan Rilis 2 (lihat bagian 9) jika ingin lebih cepat.
- Estimasi memakai _story point_ relatif (1, 2, 3, 5, 8). Kapasitas awal: ±30 poin per sprint untuk 2 developer. Sesuaikan setelah sprint 2.

## 3. Gambaran jadwal

```mermaid
gantt
  title Rencana pengembangan Seatap
  dateFormat  YYYY-MM-DD
  axisFormat  %d %b
  section Persiapan
  Sprint 0 · Persiapan & akun layanan     :s0, 2026-11-09, 7d
  section Rilis 1 · Pilot Pemilik
  Sprint 1 · Fondasi & autentikasi        :s1, after s0, 14d
  Sprint 2 · Properti & kamar             :s2, after s1, 14d
  Sprint 3 · Penghuni & tagihan           :s3, after s2, 14d
  Sprint 4 · Pembayaran Xendit            :s4, after s3, 14d
  Sprint 5 · Portal penghuni & keluhan    :s5, after s4, 14d
  Pilot pemilik berjalan                  :milestone, m1, after s5, 0d
  section Rilis 2 · Publik
  Sprint 6 · Publik, pencarian, peta      :s6, after s5, 14d
  Sprint 7 · Pengajuan sewa & dashboard   :s7, after s6, 14d
  Sprint 8 · Pengeluaran, laporan, admin  :s8, after s7, 14d
  Sprint 9 · Hardening & peluncuran       :s9, after s8, 14d
  Peluncuran publik                       :milestone, m2, after s9, 0d
```

Tanggal di atas adalah contoh jika mulai 9 November 2026 (pilot ±akhir Januari 2027, peluncuran publik ±pertengahan Maret 2027). Libur akhir tahun belum diperhitungkan.

## 4. Rincian sprint

Format setiap task: **kode · deskripsi · estimasi poin**. Kode mengacu ke user story di PRD.

### Sprint 0 · Persiapan (1 minggu)

Tujuan: semua akun layanan dan fondasi teknis siap, sehingga sprint berikutnya tidak terhambat urusan administrasi.

| Task                                                                                                                        | Poin |
| --------------------------------------------------------------------------------------------------------------------------- | ---- |
| Buat repositori, branch protection, template PR, konvensi commit                                                            | 1    |
| Daftar domain `seatap.id`, Cloudflare, email domain (SPF, DKIM, DMARC)                                                      | 1    |
| **Xendit:** akun sandbox, ajukan aktivasi **xenPlatform**, konsultasikan jenis sub-akun dan KYC pemilik perorangan (PRD Q2) | 2    |
| **WhatsApp:** pilih BSP, verifikasi Meta Business, daftarkan nomor, **ajukan 12 template** di TRD 10.2                      | 3    |
| Siapkan bucket R2 (publik & privat), Sentry, server staging                                                                 | 2    |
| Designer: finalkan revisi teks landing/masuk/daftar, desain app shell + dashboard pemilik + beranda penghuni                | —    |

**Keluar sprint:** kunci sandbox tersedia, template WA sudah diajukan, staging bisa diakses.

### Sprint 1 · Fondasi dan autentikasi

| Task                                                                                                                                                 | Poin |
| ---------------------------------------------------------------------------------------------------------------------------------------------------- | ---- |
| Inisialisasi Laravel 13 + Inertia + React + TS + SSR, Pest, Larastan, Pint, ESLint, Vitest                                                           | 3    |
| CI GitHub Actions (lint, type check, test dengan PostgreSQL + PostGIS) dan deploy otomatis ke staging                                                | 3    |
| Token desain Tailwind v4 (warna, tipografi, radius) + komponen dasar shadcn/ui (Button, Input, Select, Dialog, Sheet, Badge, Table, Toast, Skeleton) | 5    |
| Layout: publik, autentikasi (split foto sesuai desain), app shell (sidebar + topbar + bottom nav)                                                    | 3    |
| Migrasi akun: `users`, `owner_profiles`, `tenant_profiles`, `otp_codes`, `trusted_devices` + enum                                                    | 2    |
| AUTH-01 Daftar (pilihan peran, email/WA, kata sandi) + verifikasi email                                                                              | 3    |
| AUTH-01/02 Kanal WhatsApp + OTP (kirim, verifikasi, rate limit)                                                                                      | 5    |
| AUTH-02 Masuk + Ingat saya + pengalihan per role + OTP perangkat baru untuk pemilik                                                                  | 3    |
| AUTH-01/02 Google (Socialite)                                                                                                                        | 2    |
| AUTH-03 Lupa kata sandi                                                                                                                              | 2    |
| Middleware `account:*`, kerangka Policy, `audit_logs` + helper pencatatan                                                                            | 2    |

**Demo:** pengguna bisa daftar sebagai penyewa atau pemilik, verifikasi WA, lalu masuk ke dashboard kosong sesuai peran.

### Sprint 2 · Properti dan kamar

| Task                                                                                                  | Poin |
| ----------------------------------------------------------------------------------------------------- | ---- |
| Migrasi `areas`, `facilities`, `properties`, foto, pivot, `room_types`, `rooms` + seeder fasilitas    | 3    |
| Pipeline unggah foto: presigned URL R2, verifikasi, job WebP multi-ukuran, hapus EXIF                 | 5    |
| OWN-PROP-01 Stepper buat properti + edit dalam tab (termasuk pin peta Leaflet + geocoding alamat)     | 8    |
| OWN-ROOM-01 Tipe kamar (CRUD dalam sheet)                                                             | 3    |
| OWN-ROOM-01 Kamar: tabel, **grid denah**, panel samping, tambah massal, Maintenance ↔ Tersedia, arsip | 5    |
| `RoomObserver` + cache `available_count`                                                              | 2    |
| Checklist onboarding pemilik di dashboard                                                             | 2    |
| Test isolasi data antarpemilik (kerangka umum untuk semua route `/pemilik`)                           | 2    |

**Demo:** pemilik membuat properti lengkap dengan foto, tipe kamar, dan 20 kamar, lalu mengubah status kamar.

### Sprint 3 · Penghuni dan tagihan

| Task                                                                                                                       | Poin |
| -------------------------------------------------------------------------------------------------------------------------- | ---- |
| Migrasi `tenancies` (+ constraint anti-tumpang-tindih), `tenancy_rate_changes`, `invitations`, `invoices`, `invoice_items` | 3    |
| OWN-TEN-01 Tambah penghuni manual + pemilihan periode tagihan pertama                                                      | 5    |
| AUTH-04 Undangan penghuni (link, OTP, aktivasi, tautkan akun yang sudah ada)                                               | 5    |
| OWN-TEN-02 Daftar & detail penghuni (tab Ringkasan, Tagihan, Histori, Data pribadi)                                        | 3    |
| OWN-TEN-02 Akhiri sewa, pindah kamar, perpanjang, ubah tarif                                                               | 5    |
| OWN-INV-01 `GenerateUpcomingInvoices` (siklus 1/3/6/12, tanggal 29–31, idempoten) + unit test kalender                     | 5    |
| OWN-INV-02 Tagihan manual, ubah, batalkan, **tandai lunas manual**                                                         | 3    |
| OWN-INV-03 Daftar tagihan + ringkasan + filter + panel detail                                                              | 3    |
| Notifikasi `tagihan_terbit` (WA + email) + token link bayar                                                                | 2    |

**Demo:** pemilik menambahkan 5 penghuni lama, penghuni menerima undangan WA, tagihan bulan depan terbit otomatis.

### Sprint 4 · Pembayaran Xendit

| Task                                                                                                                          | Poin |
| ----------------------------------------------------------------------------------------------------------------------------- | ---- |
| Migrasi `payments`, `payment_webhook_events`                                                                                  | 1    |
| PAY-03 Onboarding sub-akun xenPlatform + halaman `/pemilik/pembayaran` + `SyncSubAccountStatus`                               | 5    |
| PAY-01 Action `StartInvoicePayment` (kunci baris, pakai ulang pending, `for-user-id`)                                         | 5    |
| PAY-02 Halaman link bayar `/bayar/{token}` + halaman selesai dengan polling                                                   | 3    |
| Webhook endpoint (verifikasi token, idempoten) + `ProcessXenditInvoiceEvent` (verifikasi ulang ke API, transisi status)       | 5    |
| `ReconcilePendingPayments` + `DailyPaymentReconciliation`                                                                     | 3    |
| Bukti bayar (halaman siap cetak + unduh) + notifikasi `pembayaran_berhasil`                                                   | 2    |
| OWN-INV-04 `SendInvoiceReminders` (H-3, H-1, H0, H+1, H+3)                                                                    | 2    |
| Test end-to-end dengan simulasi pembayaran sandbox (QRIS, VA, e-wallet, kedaluwarsa, gagal, webhook ganda, webhook terlambat) | 5    |

**Demo:** penghuni membuka link dari WA, membayar dengan QRIS sandbox, status berubah Lunas dalam hitungan detik, pemilik melihat pembayaran masuk.

### Sprint 5 · Portal penghuni dan keluhan → **Rilis 1**

| Task                                                                                             | Poin |
| ------------------------------------------------------------------------------------------------ | ---- |
| TEN-01 Beranda penghuni                                                                          | 3    |
| TEN-02 Kamar saya                                                                                | 2    |
| TEN-03 Tagihan, detail tagihan, riwayat transaksi                                                | 3    |
| Migrasi keluhan + unggah foto ke bucket privat (signed URL)                                      | 2    |
| CMP-01 Buat & lacak keluhan (penghuni)                                                           | 3    |
| CMP-02 Papan keluhan + detail + tanggapan + linimasa (pemilik)                                   | 5    |
| OWN-DASH-01 Dashboard pemilik versi awal (kartu statistik + perlu tindakan)                      | 3    |
| Notifikasi di dalam aplikasi (lonceng) + `notification_logs` + webhook status BSP                | 3    |
| Persiapan produksi: server, backup, monitoring, Kebijakan Privasi & Syarat Ketentuan versi pilot | 3    |
| **Rilis 1 ke produksi** + onboarding 3–5 pemilik pilot                                           | —    |

**Kriteria lulus pilot (dievaluasi 4 minggu setelah rilis):**

- Minimal 70% tagihan pilot dibayar lewat Seatap.
- Tidak ada selisih status pembayaran.
- Pemilik pilot bersedia melanjutkan dan merekomendasikan.

### Sprint 6 · Publik, pencarian, dan peta

| Task                                                                                   | Poin |
| -------------------------------------------------------------------------------------- | ---- |
| Landing page sesuai desain (dengan revisi teks di UI/UX Brief bagian 10), SSR          | 5    |
| PUB-01 Query pencarian PostGIS + filter + urutan + paginasi + filter di URL            | 5    |
| PUB-01 Peta hasil pencarian (bbox, klaster, sinkron dengan daftar, "Cari di area ini") | 5    |
| Saran lokasi (`areas` + geocoding + cache)                                             | 3    |
| PUB-03 Detail kos (galeri, tipe kamar, peta perkiraan, panel harga sticky, WA)         | 5    |
| PUB-04 Halaman area + seeder area kota peluncuran                                      | 2    |
| PUB-02 Favorit                                                                         | 2    |
| SEO: meta, Open Graph, JSON-LD, sitemap, robots                                        | 2    |

### Sprint 7 · Pengajuan sewa dan dashboard

| Task                                                                                                  | Poin |
| ----------------------------------------------------------------------------------------------------- | ---- |
| Migrasi `rental_applications`                                                                         | 1    |
| SEWA-01 Sheet Ajukan Sewa + lengkapi profil + validasi aturan                                         | 5    |
| SEWA-02 Halaman pengajuan pemilik + dialog Setujui (pilih kamar, tagihan pertama) / Tolak             | 5    |
| SEWA-03 Tagihan pertama → aktivasi penghunian, `ExpireUnpaidFirstInvoices`, `ExpireStaleApplications` | 5    |
| `ActivateUpcomingTenancies`, `EndExpiredTenancies`, `NotifyEndingTenancies`                           | 2    |
| Beranda pencari, halaman pengajuan penyewa                                                            | 3    |
| OWN-DASH-01 Grafik pemasukan vs pengeluaran (Chart.js) + filter properti/bulan                        | 3    |
| Test end-to-end alur lengkap: cari → ajukan → setujui → bayar → menjadi penghuni                      | 3    |

### Sprint 8 · Pengeluaran, laporan, admin platform

| Task                                                                                                                 | Poin |
| -------------------------------------------------------------------------------------------------------------------- | ---- |
| OWN-EXP-01 Pengeluaran (CRUD, nota, salin dari bulan lalu)                                                           | 3    |
| `SnapshotOccupancy` + migrasi `occupancy_snapshots`                                                                  | 2    |
| OWN-REP-01 Halaman laporan bulanan                                                                                   | 5    |
| OWN-REP-01 Ekspor Excel (antrean `exports`)                                                                          | 3    |
| Filament Admin: verifikasi properti, pemilik & status sub-akun, master data, log webhook + proses ulang, blokir akun | 5    |
| Alur verifikasi properti (ajukan → tinjau → aktif/ditolak) + notifikasi                                              | 3    |
| PWA (manifest, ikon, service worker, halaman offline)                                                                | 2    |
| Halaman Bantuan/FAQ, Untuk Pemilik, Cara Kerja                                                                       | 2    |

### Sprint 9 · Hardening dan peluncuran → **Rilis 2**

| Task                                                                                                   | Poin |
| ------------------------------------------------------------------------------------------------------ | ---- |
| Uji keamanan: isolasi data, link bayar, unggah file, rate limit, header keamanan, `composer/npm audit` | 5    |
| Uji performa: seeder 10.000 properti, pencarian p95 ≤ 1 detik, Core Web Vitals                         | 3    |
| Audit aksesibilitas (keyboard, kontras, pembaca layar) di layar P0                                     | 3    |
| `PurgePersonalData`, fitur unduh data & hapus akun                                                     | 3    |
| Uji pemulihan backup ke staging                                                                        | 1    |
| Perbaikan dari umpan balik pilot                                                                       | 8    |
| UAT akhir dengan checklist bagian 7                                                                    | —    |
| Peluncuran publik + pemantauan intensif 2 minggu                                                       | —    |

## 5. Definisi selesai (Definition of Done)

Sebuah task dianggap selesai jika:

1. Semua kriteria penerimaan di PRD terpenuhi.
2. Ada test: unit untuk logika bisnis, feature test untuk setiap route (termasuk test akses pemilik lain → ditolak).
3. CI hijau: lint, type check, Larastan, seluruh test.
4. Tampilan sesuai desain di HP (390 px) dan desktop (1440 px), termasuk state kosong, memuat, dan galat.
5. Teks sesuai pedoman penulisan di UI/UX Brief.
6. Tidak ada query N+1 (dicek dengan `preventLazyLoading`).
7. Perubahan skema memiliki migrasi yang bisa di-_rollback_ dan sudah diperbarui di Backend Schema bila ada perubahan.
8. Sudah dicoba di staging oleh product owner.

## 6. Strategi pengujian

| Lapisan    | Alat                     | Fokus                                                                         |
| ---------- | ------------------------ | ----------------------------------------------------------------------------- |
| Unit       | Pest                     | Kalkulasi periode tagihan, transisi status, nominal tagihan, aturan pengajuan |
| Feature    | Pest + PostgreSQL        | Setiap route, validasi, Policy, isolasi data, webhook                         |
| Frontend   | Vitest + Testing Library | Komponen input uang, OTP, tabel, form kompleks                                |
| End-to-end | Playwright               | Alur kritis di HP dan desktop                                                 |
| Manual     | Checklist UAT            | Bahasa, tampilan, pengalaman pengguna nyata                                   |

### 6.1 Skenario kritis yang wajib diuji otomatis

**Tagihan**

- Penghunian mulai 31 Januari, siklus 1 bulan → periode berikutnya 28/29 Februari, lalu 31 Maret.
- Siklus 3 bulan, 6 bulan, dan 12 bulan dengan harga tahunan.
- Job pembuatan tagihan dijalankan dua kali → tetap satu tagihan.
- Penghunian berakhir di tengah periode → tagihan sesudahnya dibatalkan.
- Perubahan tarif berlaku mulai periode yang dipilih.

**Pembayaran**

- Webhook `PAID` datang dua kali → diproses sekali.
- Webhook `EXPIRED` datang setelah `PAID` → status tetap Lunas.
- Webhook dengan token salah → `401`, tidak tersimpan.
- Nominal webhook berbeda → _Perlu ditinjau_.
- Webhook tidak pernah datang → rekonsiliasi memperbaiki status.
- Bayar Sekarang ditekan dua kali bersamaan → hanya satu invoice Xendit.
- Link bayar tagihan yang sudah lunas → tidak menampilkan data pribadi.

**Pengajuan dan kamar**

- Dua pengajuan untuk kamar terakhir → hanya satu yang bisa disetujui.
- Tagihan pertama kedaluwarsa → kamar kembali Tersedia, `available_count` bertambah.
- Penyewa laki-laki mengajukan ke kos putri → ditolak dengan pesan.
- Penghunian tumpang tindih di satu kamar → ditolak database.

**Keamanan**

- Untuk semua route `/pemilik/*` dan `/akun/*`: pengguna lain mendapat `403/404`.
- Signed URL foto keluhan tidak bisa dibuka setelah kedaluwarsa.

## 7. Checklist sebelum peluncuran

**Produk**

- [ ] Semua P0 di PRD selesai dan lolos UAT.
- [ ] Teks landing, masuk, dan daftar sudah direvisi (UI/UX Brief bagian 10).
- [ ] Tidak ada angka statistik atau testimoni buatan di halaman publik.
- [ ] Syarat & Ketentuan dan Kebijakan Privasi final (ditinjau ahli hukum), termasuk kebijakan UU PDP.
- [ ] FAQ pembayaran sesuai alur dana dan status izin mitra pembayaran.

**Pembayaran**

- [ ] xenPlatform live aktif, kunci produksi terpasang, webhook URL produksi terdaftar dan teruji.
- [ ] Transaksi nyata nominal kecil sudah dicoba untuk QRIS, minimal 2 bank VA, dan minimal 2 e-wallet.
- [ ] Rekonsiliasi harian berjalan dan alarm selisih aktif.

**WhatsApp & email**

- [ ] Semua template disetujui Meta dan diuji di nomor produksi.
- [ ] Email terkirim tanpa masuk spam (SPF, DKIM, DMARC lulus).

**Teknis**

- [ ] Backup otomatis berjalan dan uji pemulihan berhasil.
- [ ] Sentry, uptime monitor, dan alarm antrean aktif.
- [ ] Rate limit dan WAF aktif.
- [ ] Core Web Vitals memenuhi target di halaman landing, pencarian, dan detail.
- [ ] Seeder demo **tidak** dijalankan di produksi.

**Operasional**

- [ ] Data area/kampus kota peluncuran sudah lengkap.
- [ ] Minimal 20 properti aktif di area peluncuran sebelum marketplace diumumkan.
- [ ] Kanal dukungan (WhatsApp bisnis Seatap + email) dan SOP penanganan masalah pembayaran.
- [ ] Panduan singkat untuk pemilik (video/PDF): menambah kamar, menambah penghuni, membaca laporan.

## 8. Risiko pelaksanaan

| Risiko                                                    | Kemungkinan | Dampak | Mitigasi                                                                                       |
| --------------------------------------------------------- | ----------- | ------ | ---------------------------------------------------------------------------------------------- |
| Aktivasi xenPlatform atau KYC sub-akun memakan waktu lama | Sedang      | Tinggi | Ajukan di sprint 0; sprint 1–3 tidak bergantung pada pembayaran; lunas manual tersedia         |
| Template WhatsApp ditolak                                 | Sedang      | Sedang | Ajukan lebih awal, siapkan variasi kalimat, email sebagai cadangan                             |
| Logika tanggal tagihan salah                              | Sedang      | Tinggi | Unit test kalender menyeluruh, uji dengan data pilot sebelum publik                            |
| Cakupan melebar di tengah jalan                           | Tinggi      | Sedang | Permintaan baru masuk backlog fase berikutnya kecuali menghambat P0                            |
| Desain dashboard terlambat                                | Sedang      | Sedang | Developer memakai komponen shadcn/ui + token desain sebagai dasar; desainer memoles setelahnya |
| Pemilik pilot sulit didapat                               | Sedang      | Tinggi | Mulai rekrut pilot sejak sprint 2, tawarkan pendampingan input data                            |

## 9. Opsi memangkas cakupan

Jika waktu atau tenaga terbatas, urutan fitur yang bisa ditunda tanpa merusak inti produk:

1. Grid denah kamar (cukup tabel).
2. Peta di hasil pencarian (cukup daftar + jarak).
3. Papan keluhan (cukup daftar).
4. Ekspor Excel (cukup halaman laporan).
5. PWA.
6. Login Google.
7. Siklus tagihan 3/6/12 bulan (cukup bulanan).

Jangan menunda: webhook idempoten, rekonsiliasi, isolasi data antarpemilik, dan test kalender tagihan.

## 10. Setelah peluncuran (backlog fase berikutnya)

| Prioritas  | Fitur                                                                                                                                |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| Tinggi     | Paket langganan pemilik, laporan PDF, denda keterlambatan otomatis, akun staf/penjaga kos, impor penghuni dari Excel                 |
| Sedang     | Ulasan & rating, chat di dalam aplikasi, push notification, pengembalian deposit lewat sistem, kamar dengan lebih dari satu penghuni |
| Eksplorasi | Aplikasi native, integrasi token listrik, rekomendasi harga kamar, verifikasi identitas penyewa                                      |

## 11. Ritme kerja

| Agenda                  | Waktu                           | Hasil                                     |
| ----------------------- | ------------------------------- | ----------------------------------------- |
| Sprint planning         | Senin awal sprint, 1 jam        | Daftar task sprint dengan poin            |
| Standup                 | Setiap hari, 15 menit           | Kemajuan dan hambatan                     |
| Demo & review           | Jumat akhir sprint, 45 menit    | Fitur diterima/ditolak oleh product owner |
| Retrospektif            | Setelah demo, 30 menit          | 1–2 perbaikan proses                      |
| Wawancara pemilik pilot | Setiap 2 minggu setelah Rilis 1 | Masukan untuk backlog                     |
