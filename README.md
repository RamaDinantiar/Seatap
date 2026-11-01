<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/wordmark-light.svg">
  <img src="public/images/brand/wordmark.svg" alt="Seatap" height="56">
</picture>

### Cari, sewa, dan kelola kos dalam satu tempat.

Pencari kos melihat kamar yang **benar-benar tersedia**, mengajukan sewa, dan membayar online.
Pemilik kos mengelola kamar, penghuni, tagihan, keluhan, dan laporan tanpa buku catatan dan bukti transfer.

![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![React 19](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)
![Inertia 3](https://img.shields.io/badge/Inertia-3-9553E9)
![TypeScript](https://img.shields.io/badge/TypeScript-5-3178C6?logo=typescript&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![PostgreSQL 17](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)
![Filament 5](https://img.shields.io/badge/Filament-5-FDAE4B)

<img src="docs/screenshots/01-beranda.jpg" alt="Beranda Seatap" width="900">

</div>

---

## Daftar isi

- [Kenapa Seatap](#kenapa-seatap)
- [Fitur](#fitur)
- [Peta & rute](#peta--rute)
- [Tampilan di HP](#tampilan-di-hp)
- [Arsitektur](#arsitektur)
- [Menjalankan di laptop](#menjalankan-di-laptop)
- [Kualitas](#kualitas)
- [Keamanan & privasi](#keamanan--privasi)
- [Status integrasi](#status-integrasi)
- [Deploy](#deploy)
- [Struktur proyek](#struktur-proyek)
- [Lisensi](#lisensi)

## Kenapa Seatap

| Masalah hari ini                                      | Yang Seatap lakukan                                                                                               |
| ----------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Iklan kos menampilkan kamar yang ternyata sudah penuh | Ketersediaan dihitung dari status kamar yang diperbarui pemilik; kos penuh tidak tampil secara bawaan             |
| Bayar sewa lewat transfer lalu kirim foto bukti       | Link bayar online (QRIS, VA, e-wallet lewat Xendit); tagihan otomatis lunas                                       |
| Pemilik mencatat tagihan dan pengeluaran di buku      | Tagihan terbit otomatis 7 hari sebelum periode, pengingat WhatsApp H-3 sampai H+3, laporan bulanan & ekspor Excel |
| Keluhan kerusakan tidak jelas kapan ditangani         | Tiket keluhan dengan foto, status, dan linimasa yang dilihat penghuni dan pemilik                                 |

## Fitur

### Pencari kos

<img src="docs/screenshots/02-cari.jpg" alt="Pencarian kos dengan peta harga" width="900">

- **Pencarian** per kampus/kawasan, harga, tipe (putra/putri/campur), fasilitas, dan urutan; filter tersimpan di URL sehingga bisa dibagikan.
- **Peta harga** dengan pin per kos, tombol _Cari di area ini_, dan _Dekat saya_ (lokasi perangkat).
- **Halaman area** yang bisa diindeks Google, mis. `/area/sekitar-ui-depok`.
- **Detail kos**: galeri, tipe kamar dan harganya, fasilitas, peraturan, peta lokasi perkiraan dengan **rute dari kampus atau lokasi Anda**.
- **Ajukan sewa** → pemilik menyetujui dan memilih kamar → tagihan pertama terbit dengan batas bayar → kamar ditahan.
- Favorit, riwayat pengajuan, profil.

<img src="docs/screenshots/03-detail.jpg" alt="Detail kos" width="900">

### Penghuni

- **Beranda penghuni**: kamar aktif, tagihan berjalan, status pembayaran 3 bulan, keluhan terbaru.
- **Tagihan** dengan tombol _Bayar Sekarang_ dan link bayar tanpa login (`/bayar/{token}`), riwayat transaksi.
- **Keluhan** dengan kategori, hingga 3 foto (disimpan privat), dan linimasa status.
- **Kamar saya** dengan alamat lengkap, titik lokasi persis, dan petunjuk arah.
- Akun yang dibuat pemilik diaktifkan lewat **link undangan** WhatsApp, tanpa mendaftar ulang.

### Pemilik kos

<img src="docs/screenshots/05-pemilik-dashboard.jpg" alt="Dashboard pemilik" width="900">

- **Dashboard**: kamar terisi, penghuni aktif, tagihan pending/terlambat, grafik pemasukan vs pengeluaran, daftar _Perlu tindakan_, notifikasi.
- **Properti**: data, foto (EXIF/GPS dihapus, varian WebP otomatis), tipe kamar, pengajuan verifikasi ke admin.
- **Kamar**: denah per lantai, ubah status, tambah massal.

<img src="docs/screenshots/06-pemilik-kamar.jpg" alt="Denah kamar" width="900">

- **Pengajuan sewa**: setujui sambil memilih kamar, atau tolak dengan alasan; pengingat bila 24 jam belum ditanggapi.
- **Penghuni**: tambah manual + undangan, **impor dari Excel/CSV** dengan pratinjau per baris, pindah kamar, ubah tarif per periode, akhiri sewa.
- **Tagihan**: terbit otomatis per siklus (1/3/6/12 bulan), tagihan tambahan, tandai lunas manual, kirim ulang link, ekspor Excel.

<img src="docs/screenshots/07-pemilik-tagihan.jpg" alt="Tagihan pemilik" width="900">

- **Keluhan**: papan Menunggu → Diproses → Selesai, tanggapan dengan foto.
- **Pengeluaran** per kategori dan **laporan bulanan**: pemasukan, pengeluaran, laba, rata-rata okupansi + grafik harian, status tagihan, ekspor Excel 5 sheet.

<details>
<summary>Lihat screenshot laporan, keluhan, dan impor penghuni</summary>

<img src="docs/screenshots/08-pemilik-laporan.jpg" alt="Laporan bulanan" width="900">
<img src="docs/screenshots/09-pemilik-keluhan.jpg" alt="Papan keluhan" width="900">
<img src="docs/screenshots/10-pemilik-impor.jpg" alt="Impor penghuni" width="900">

</details>

### Admin platform

Panel Filament di `/admin` dengan **2FA wajib**: verifikasi properti sebelum tayang, blokir pengguna, pembayaran yang nominalnya tidak cocok, log webhook + proses ulang, fasilitas & area, statistik job antrean yang gagal.

## Peta & rute

<img src="docs/screenshots/04-rute.jpg" alt="Rute dari kampus ke kos" width="800">

- Data demo berada di **jalan yang benar-benar ada** di sekitar kampus/kawasan (koordinat dari OpenStreetMap).
- **Rute di dalam peta** dari kampus terdekat atau _Lokasi saya_, untuk jalan kaki atau kendaraan, lengkap dengan jarak dan perkiraan waktu (routing OSRM).
- **Buka di Google Maps** untuk navigasi langkah demi langkah di HP.
- **Privasi lokasi**: publik hanya melihat nama jalan dan titik yang **digeser acak 100–300 m** (lingkaran 300 m). Alamat lengkap dan titik persis hanya untuk penghuni yang pengajuannya disetujui.
- Sumber ubin peta dan server rute bisa diganti lewat `.env` (`VITE_MAP_TILE_URL`, `VITE_ROUTING_URL`) untuk trafik produksi.

## Tampilan di HP

<div align="center">
<img src="docs/screenshots/11-hp-publik.jpg" alt="Tampilan HP: beranda, pencarian, detail" width="900">
<img src="docs/screenshots/12-hp-dashboard.jpg" alt="Tampilan HP: penghuni, tagihan, pemilik" width="900">
</div>

Diuji tanpa scroll horizontal dari **320 px sampai 1920 px** di semua halaman (`e2e/responsif.spec.ts`).

## Arsitektur

```mermaid
flowchart TB
    U["Pengunjung<br/>penyewa · pemilik · admin"] --> CF["Cloudflare<br/>DNS · HTTPS · cache · WAF"]
    CF --> NX["Nginx"]
    subgraph VPS["VPS Ubuntu 24.04"]
        NX --> L["PHP-FPM · Laravel 13<br/>Inertia · Filament"]
        L --> SSR["Server SSR (Node)<br/>halaman publik"]
        L --> DB[("PostgreSQL 17")]
        L --> Q["Worker antrean ×2<br/>notifikasi · webhook bayar"]
        Q --> DB
        C["Cron tiap menit<br/>tagihan · pengingat · cadangan"] --> L
    end
    L --> R2["Cloudflare R2<br/>foto · foto keluhan · cadangan"]
    L --> EXT["Xendit · WhatsApp · SMTP · Sentry"]
```

| Lapisan       | Teknologi                                                                                       |
| ------------- | ----------------------------------------------------------------------------------------------- |
| Backend       | Laravel 13, PHP 8.4, Fortify (autentikasi), Filament 5 (admin), pola _Actions_ di `app/Actions` |
| Frontend      | Inertia 3 + React 19 + TypeScript, Tailwind CSS 4, komponen shadcn/ui (Radix), Vite+            |
| Render        | SSR untuk halaman publik (SEO & LCP), CSR untuk dashboard                                       |
| Peta & grafik | Leaflet + OpenStreetMap, OSRM untuk rute, Chart.js                                              |
| Data          | PostgreSQL 17 (produksi & CI), SQLite (pengembangan cepat)                                      |
| Integrasi     | Xendit Invoice API + xenPlatform, WhatsApp Cloud API (antrean keluar), Cloudflare R2, Sentry    |
| Operasional   | Antrean & penjadwal Laravel, `spatie/laravel-backup`, health check `/up`                        |

## Menjalankan di laptop

Kebutuhan: PHP 8.4 (ekstensi `gd`, `exif`, `intl`, `zip`, `pdo_sqlite`), Composer, Node.js 22.

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed      # skema + data demo
composer run dev                      # server Laravel + Vite + antrean
```

Buka http://127.0.0.1:8000.

| Peran                                                 | Email               | Kata sandi  |
| ----------------------------------------------------- | ------------------- | ----------- |
| Pemilik kos                                           | `sri@seatap.test`   | `password1` |
| Penghuni                                              | `dimas@seatap.test` | `password1` |
| Pencari kos                                           | `rina@seatap.test`  | `password1` |
| Admin (`/admin/login`, pasang 2FA saat pertama masuk) | `admin@seatap.test` | `password1` |

Masuk cepat (hanya `APP_ENV=local`): `/_demo/masuk/sri@seatap.test?ke=/pemilik/kamar`.

> Data kos, penghuni, dan transaksi adalah **data demo**. Nama kos dan orang fiktif; lokasinya ditempatkan di jalan sungguhan agar peta dan rute realistis. Pembayaran berjalan dalam **mode simulasi** sampai kunci Xendit diisi.

<details>
<summary>Perintah lain yang berguna</summary>

| Perintah                                          | Fungsi                                                                        |
| ------------------------------------------------- | ----------------------------------------------------------------------------- |
| `php artisan schedule:list`                       | Daftar tugas terjadwal (tagihan, pengingat, cadangan, pembersihan data, dll.) |
| `php artisan schedule:work`                       | Menjalankan penjadwal di laptop                                               |
| `php artisan queue:work --queue=payments,default` | Worker antrean                                                                |
| `npm run build && npm run build:ssr`              | Build aset + bundle SSR                                                       |
| `php artisan inertia:start-ssr`                   | Server SSR (halaman publik)                                                   |
| `php artisan seatap:image-variants`               | Varian WebP untuk gambar di `public/images`                                   |
| `php artisan backup:run`                          | Cadangan database + unggahan                                                  |

</details>

## Kualitas

| Pemeriksaan                  | Hasil                                                                 | Cara menjalankan              |
| ---------------------------- | --------------------------------------------------------------------- | ----------------------------- |
| Tes PHP (fitur & unit)       | **123 tes**, juga dijalankan di PostgreSQL                            | `php artisan test`            |
| Analisis statis              | PHPStan level 7: **0 temuan**                                         | `composer types:check`        |
| Gaya kode                    | Pint, lint & format frontend, `tsc`                                   | `composer ci:check`           |
| End-to-end                   | Alur utama sewa → bayar → keluhan, di Chrome, Safari, Android, iPhone | `npm run test:e2e`            |
| Aksesibilitas                | **0 pelanggaran WCAG 2.1 AA** (axe-core) di 26 halaman                | `e2e/aksesibilitas.spec.ts`   |
| Responsif                    | 0 halaman meluber, 320–1920 px                                        | `e2e/responsif.spec.ts`       |
| Kinerja 4G (Pixel 7, CPU 4×) | LCP Beranda 1,1 s · Cari 0,8 s · Detail 0,8 s; JS awal < 200 KB gzip  | `e2e/jaringan-lambat.spec.ts` |

CI GitHub (`.github/workflows/tests.yml`) menjalankan semuanya, kecuali e2e, di setiap push dan pull request dengan PostgreSQL 17.

<details>
<summary>Detail kinerja & SEO</summary>

- **SSR** untuk halaman publik; dashboard dirender di browser (`$withoutSsr` di `HandleInertiaRequests`).
- Gambar WebP 320/768/1280/1920 dengan `srcset`; JS berprioritas rendah agar gambar LCP didahulukan; Leaflet, Chart.js, dan GSAP dimuat belakangan; font Inter & Lexend dihosting sendiri.
- Beranda memakai query ringan (≤ 25 query, tidak bertambah seiring jumlah kos).
- SEO: judul & deskripsi per halaman, canonical, Open Graph, JSON-LD (`LodgingBusiness`, `BreadcrumbList`, `WebSite`), `sitemap.xml`, `robots.txt` dinamis (di luar produksi seluruh situs `Disallow`), `noindex` untuk halaman privat dan pencarian berfilter.

</details>

## Keamanan & privasi

- Isolasi data antarpemilik di setiap aksi; CSRF; batas percobaan login (per akun + IP) dan form daftar/lupa/reset kata sandi.
- 2FA wajib untuk admin; header keamanan (CSP, X-Frame-Options, HSTS di produksi); cookie sesi aman.
- Data sensitif (kontak darurat, tanggal lahir) terenkripsi; foto keluhan privat lewat signed URL 10 menit; unggahan di-encode ulang.
- Webhook Xendit diverifikasi token **dan** dicek ulang ke API; ekspor Excel kebal injeksi rumus.
- **UU PDP**: Kebijakan Privasi & Syarat Ketentuan berversi, persetujuan tercatat, _Unduh data saya_ & _Hapus akun_, kontak penghuni tersembunyi dari pemilik 12 bulan setelah sewa berakhir, pembersihan data otomatis mingguan.
- Pustaka tanpa celah diketahui (`composer audit`, `npm audit`, Dependabot).

Daftar wajib server produksi ada di [`deploy/README.md`](deploy/README.md).

## Status integrasi

| Integrasi                                                 | Status                                                                                           | Yang dibutuhkan                                                           |
| --------------------------------------------------------- | ------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------- |
| Pembayaran Xendit (QRIS, VA, e-wallet) + sub-akun pemilik | Kode siap & teruji (`Http::fake`); tanpa kunci berjalan **simulasi** (mati otomatis di produksi) | `XENDIT_SECRET_KEY`, `XENDIT_CALLBACK_TOKEN`, lalu `XENDIT_PLATFORM=true` |
| WhatsApp (tagihan, pengingat, notifikasi pemilik)         | Pesan tercatat di antrean `notification_logs`                                                    | Pengirim WhatsApp Cloud API + template Meta                               |
| Login Google                                              | Tombol tampil, belum aktif                                                                       | Kredensial OAuth Google                                                   |
| Penyimpanan foto Cloudflare R2                            | Siap; bawaan disk lokal                                                                          | `R2_*`, `MEDIA_DISK=r2`, `MEDIA_PRIVATE_DISK=r2_private`                  |
| Email transaksional                                       | Bawaan `log`                                                                                     | Layanan SMTP                                                              |
| Sentry                                                    | Terpasang, tanpa data pribadi                                                                    | `SENTRY_LARAVEL_DSN`                                                      |

## Deploy

Folder [`deploy/`](deploy/README.md) berisi semua yang dibutuhkan untuk satu VPS Ubuntu 24.04 di belakang Cloudflare:

- `provision.sh` menyiapkan server (PHP 8.4, Nginx, PostgreSQL 17, Node 22, Supervisor, firewall).
- `deploy.sh` merilis **tanpa downtime** (release + symlink), memeriksa `/up`, dan **kembali otomatis** ke rilis sebelumnya bila gagal; `rollback.sh` untuk manual.
- Konfigurasi Nginx, PHP-FPM, Supervisor (worker + SSR), cron, dan template `.env` produksi.
- GitHub Actions `deploy.yml`: push ke `main` → staging, tag `v*` → produksi setelah disetujui.

## Struktur proyek

```
app/
├── Actions/           logika bisnis (Billing, Tenancy, Rental, Privacy, Payments, Media, …)
├── Filament/          panel admin
├── Http/Controllers/  Public, Tenant, Owner, Account, Webhooks
├── Models/  Notifications/  Payments/  Queries/  Support/
database/              migrasi + seeder (data demo)
deploy/                skrip & konfigurasi server
docs/screenshots/      gambar README
e2e/                   Playwright: alur utama, aksesibilitas, responsif, 4G
resources/js/
├── pages/             public/, auth/, tenant/, owner/, pay/
├── components/  layouts/  lib/
routes/                web.php, console.php (jadwal)
tests/Feature/         tes PHP
```

## Lisensi

Hak cipta © 2026 Seatap. Seluruh hak dilindungi; lihat [`LICENSE`](LICENSE).
