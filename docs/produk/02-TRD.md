# 02 · Technical Requirements Document (TRD) Seatap

|                 |                                                                                                                                                   |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| Versi           | 1.0                                                                                                                                               |
| Tanggal         | 30 Oktober 2026                                                                                                                                   |
| Dokumen terkait | [PRD](./01-PRD.md) · [App Flow](./03-App-Flow.md) · [Backend Schema](./05-Backend-Schema.md) · [Implementation Plan](./06-Implementation-Plan.md) |

---

## 1. Ringkasan arsitektur

Seatap dibangun sebagai **monolit modular** Laravel dengan frontend React yang dirender lewat Inertia. Satu basis kode melayani halaman publik (dengan SSR untuk SEO), dashboard penyewa, dashboard pemilik, dan panel admin internal. Pekerjaan berat (notifikasi, pembuatan tagihan, pemrosesan webhook, ekspor) dijalankan di antrean.

Pendekatan ini dipilih karena:

- Tim kecil lebih cepat bergerak dengan satu basis kode dan satu proses deploy.
- Laravel menyediakan antrean, penjadwal, notifikasi, otorisasi, dan penyimpanan file secara bawaan.
- Modul bisa dipisah menjadi layanan tersendiri di kemudian hari jika diperlukan.

```mermaid
flowchart LR
  subgraph Klien
    B[Browser / PWA]
  end
  subgraph Edge
    CF[Cloudflare<br/>DNS, CDN, WAF]
  end
  subgraph Server["VPS (Jakarta/Singapura)"]
    NX[Nginx / Caddy]
    APP[Laravel 13<br/>Inertia + React SSR]
    SSR[Node SSR server]
    Q[Queue worker<br/>Horizon]
    S[Scheduler]
  end
  subgraph Data
    PG[(PostgreSQL + PostGIS)]
    RD[(Redis / Valkey)]
    R2[(Cloudflare R2)]
  end
  subgraph Eksternal
    X[Xendit<br/>xenPlatform]
    WA[WhatsApp Business API<br/>via BSP]
    EM[Email<br/>Resend/Brevo]
    GEO[Geocoding / Peta]
    SEN[Sentry]
  end
  B --> CF --> NX --> APP
  APP <--> SSR
  APP --> PG
  APP --> RD
  Q --> PG
  Q --> RD
  S --> Q
  APP --> R2
  APP -- buat invoice --> X
  X -- webhook --> CF
  Q --> WA
  Q --> EM
  APP --> GEO
  APP --> SEN
```

## 2. Stack teknologi

| Lapisan               | Teknologi                                                                                            | Catatan                                                  |
| --------------------- | ---------------------------------------------------------------------------------------------------- | -------------------------------------------------------- |
| Bahasa backend        | PHP 8.4                                                                                              | Laravel 13 membutuhkan PHP 8.3+                          |
| Framework             | **Laravel 13**                                                                                       | Dukungan keamanan hingga 2028                            |
| Jembatan frontend     | **Inertia.js** (versi stabil terbaru) + SSR                                                          | Tidak perlu API terpisah untuk halaman internal          |
| Frontend              | **React 19 + TypeScript**                                                                            | Build dengan Vite                                        |
| Styling               | **Tailwind CSS v4** + **shadcn/ui** (Radix)                                                          | Token mengikuti [UI/UX Brief](./04-UIUX-Design-Brief.md) |
| Form & validasi klien | Inertia `useForm` + Zod (opsional)                                                                   | Validasi utama tetap di server (Form Request)            |
| Tabel data            | TanStack Table                                                                                       | Untuk daftar tagihan, penghuni, pengeluaran              |
| Grafik                | **Chart.js** (react-chartjs-2)                                                                       | Sesuai kebutuhan dashboard                               |
| Peta                  | **Leaflet** + OpenStreetMap tiles (penyedia tile berbayar ringan saat trafik naik)                   | Google Maps dapat dipertimbangkan nanti                  |
| Geocoding             | Nominatim mandiri atau penyedia berbayar (LocationIQ/Mapbox), dengan cache                           | Tidak memanggil Nominatim publik untuk produksi          |
| Database              | **PostgreSQL 17** + **PostGIS 3.5**                                                                  | Pencarian radius dengan `geography`                      |
| Cache, antrean, sesi  | **Redis 7** atau **Valkey 8**                                                                        |                                                          |
| Antrean               | Laravel Queue + **Horizon**                                                                          |                                                          |
| Penjadwal             | Laravel Scheduler (`schedule:work` via supervisor)                                                   |                                                          |
| Penyimpanan file      | **Cloudflare R2** (S3-compatible)                                                                    | Bucket publik dan privat terpisah                        |
| Pemrosesan gambar     | Intervention Image v3 (libvips)                                                                      | Konversi ke WebP, beberapa ukuran                        |
| Pembayaran            | **Xendit** Invoice API + **xenPlatform** sub-akun                                                    | QRIS, VA, e-wallet                                       |
| WhatsApp              | **WhatsApp Business Platform (Cloud API)** melalui BSP resmi                                         | Template pesan wajib disetujui Meta                      |
| Email                 | Resend atau Brevo                                                                                    | Transaksional                                            |
| Autentikasi           | Laravel Fortify + Socialite (Google)                                                                 | Sesi berbasis cookie                                     |
| Panel admin internal  | **Filament 4**                                                                                       | Hanya untuk Admin Platform, di `/admin`                  |
| Ekspor                | Laravel Excel (maatwebsite/excel)                                                                    | PDF fase berikutnya (Browsershot/dompdf)                 |
| Pengujian             | **Pest 4**, Vitest, **Playwright**                                                                   |                                                          |
| Kualitas kode         | Laravel Pint, Larastan (level 6+), ESLint, Prettier, TypeScript strict                               |                                                          |
| Observabilitas        | Sentry, Laravel Pulse, log terstruktur JSON                                                          |                                                          |
| Analitik              | Umami atau PostHog (self-host/EU)                                                                    | Tanpa data pribadi                                       |
| CI/CD                 | GitHub Actions                                                                                       |                                                          |
| Infrastruktur         | VPS (Biznet Gio / IDCloudHost / DigitalOcean SGP) dikelola dengan **Laravel Forge** atau **Coolify** |                                                          |

> Versi minor library dikunci di `composer.lock` dan `package-lock.json`. Selalu gunakan rilis patch keamanan terbaru.

## 3. Struktur proyek

```
seatap/
├── app/
│   ├── Domain/                    # Logika bisnis per modul
│   │   ├── Account/               # User, profil, undangan, OTP
│   │   ├── Property/              # Properti, tipe kamar, kamar, fasilitas, foto
│   │   ├── Search/                # Query pencarian, area
│   │   ├── Rental/                # Pengajuan sewa, penghunian
│   │   ├── Billing/               # Tagihan, item, generator, link bayar
│   │   ├── Payment/               # Integrasi Xendit, pembayaran, webhook
│   │   ├── Expense/               # Pengeluaran
│   │   ├── Complaint/             # Keluhan
│   │   ├── Report/                # Laporan dan snapshot okupansi
│   │   └── Notification/          # Kanal WhatsApp, template
│   │       (tiap modul berisi: Models/, Actions/, Enums/, Events/,
│   │        Listeners/, Jobs/, Policies/, Data/ (DTO), Queries/)
│   ├── Http/
│   │   ├── Controllers/{Public,Tenant,Owner,Webhook,Auth}/
│   │   ├── Requests/              # Form Request (validasi)
│   │   ├── Middleware/
│   │   └── Resources/             # Transformasi data ke props Inertia
│   ├── Filament/                  # Panel Admin Platform
│   └── Providers/
├── database/{migrations,seeders,factories}/
├── resources/js/
│   ├── pages/{public,auth,tenant,owner,pay}/
│   ├── components/{ui,layout,domain}/
│   ├── hooks/  lib/  types/
│   ├── app.tsx  ssr.tsx
├── routes/{web.php,public.php,tenant.php,owner.php,webhook.php,console.php}
├── tests/{Feature,Unit,Browser}/
└── docs/                          # Dokumen ini
```

Aturan:

- **Controller tipis.** Controller hanya memvalidasi (Form Request), memanggil **Action**, lalu mengembalikan respons Inertia.
- **Action** adalah kelas satu tugas (contoh: `ApproveRentalApplication`, `GenerateMonthlyInvoices`, `MarkInvoicePaid`). Action yang mengubah lebih dari satu tabel wajib dibungkus `DB::transaction()`.
- **Enum PHP** untuk semua status, disinkronkan dengan enum PostgreSQL (lihat [Backend Schema](./05-Backend-Schema.md)).
- Tipe TypeScript untuk props Inertia dihasilkan otomatis dari Data/Resource menggunakan `spatie/laravel-typescript-transformer`.

## 4. Routing dan halaman

### 4.1 Prefix per area

| Prefix                                                                      | Area                                                          | Middleware                                  |
| --------------------------------------------------------------------------- | ------------------------------------------------------------- | ------------------------------------------- |
| `/`                                                                         | Publik (landing, pencarian, detail, area, untuk pemilik, FAQ) | `web`, SSR                                  |
| `/masuk`, `/daftar`, `/lupa-kata-sandi`, `/verifikasi`, `/undangan/{token}` | Autentikasi                                                   | `guest` (kecuali verifikasi)                |
| `/akun/...`                                                                 | Dashboard penyewa (pencari & penghuni)                        | `auth`, `account:penyewa`                   |
| `/pemilik/...`                                                              | Dashboard pemilik                                             | `auth`, `account:pemilik`, `verified.phone` |
| `/bayar/{token}`                                                            | Link bayar tanpa login                                        | `throttle:pay-link`, `noindex`              |
| `/admin`                                                                    | Filament Admin Platform                                       | `auth`, `account:admin`, 2FA                |
| `/webhooks/xendit`                                                          | Webhook pembayaran                                            | tanpa CSRF, verifikasi token                |

### 4.2 Pengalihan berdasarkan role

- `GET /` untuk pengguna yang sudah masuk:
    - **penghuni** (memiliki penghunian aktif/akan datang) → `/akun` (Beranda Penghuni).
    - **pencari** → tetap di landing page, dengan navigasi menampilkan menu akun.
    - **pemilik** → tetap di landing page, dengan tombol "Buka Dashboard".
- Tombol **Masuk** setelah berhasil: pemilik → `/pemilik`, penyewa → `/akun`, admin → `/admin`, kecuali ada `intended` URL.
- Manifest PWA memakai `start_url: /akun` sehingga ikon di layar utama langsung membuka beranda penyewa.

### 4.3 Daftar route utama

| Method & path                                                                                                                          | Fungsi                                                                                                                                          |
| -------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| `GET /cari`                                                                                                                            | Hasil pencarian (query string: `lokasi`, `lat`, `lng`, `radius`, `tipe`, `harga_min`, `harga_maks`, `fasilitas[]`, `durasi`, `urut`, `halaman`) |
| `GET /api/cari/peta`                                                                                                                   | JSON penanda peta berdasarkan bounding box (`bbox`) dan filter yang sama                                                                        |
| `GET /api/lokasi/saran?q=`                                                                                                             | Saran lokasi (area Seatap + geocoding, di-cache)                                                                                                |
| `GET /kos/{slug}`                                                                                                                      | Detail properti                                                                                                                                 |
| `GET /area/{slug}`                                                                                                                     | Halaman area/kampus                                                                                                                             |
| `POST /akun/favorit/{property}` · `DELETE ...`                                                                                         | Simpan/hapus favorit                                                                                                                            |
| `POST /akun/pengajuan`                                                                                                                 | Ajukan sewa                                                                                                                                     |
| `POST /akun/pengajuan/{id}/batal`                                                                                                      | Batalkan pengajuan                                                                                                                              |
| `GET /akun`                                                                                                                            | Beranda penyewa                                                                                                                                 |
| `GET /akun/kamar` · `/akun/tagihan` · `/akun/tagihan/{id}` · `/akun/riwayat` · `/akun/keluhan` · `/akun/keluhan/{id}` · `/akun/profil` | Halaman penghuni                                                                                                                                |
| `POST /akun/tagihan/{id}/bayar`                                                                                                        | Buat/ambil pembayaran aktif, redirect ke checkout Xendit                                                                                        |
| `GET /bayar/{token}` · `POST /bayar/{token}`                                                                                           | Link bayar tanpa login                                                                                                                          |
| `GET /bayar/{token}/selesai`                                                                                                           | Halaman setelah redirect dari Xendit (menunggu konfirmasi, polling status)                                                                      |
| `GET /pemilik`                                                                                                                         | Dashboard                                                                                                                                       |
| `/pemilik/properti` (resource) · `/pemilik/properti/{id}/tipe-kamar` · `/pemilik/kamar`                                                | Properti dan kamar                                                                                                                              |
| `/pemilik/pengajuan` · `POST .../{id}/setujui` · `POST .../{id}/tolak`                                                                 | Pengajuan sewa                                                                                                                                  |
| `/pemilik/penghuni` (resource) · `POST .../{id}/akhiri` · `POST .../{id}/pindah` · `POST .../{id}/undangan`                            | Penghuni                                                                                                                                        |
| `/pemilik/tagihan` (resource) · `POST .../{id}/batal` · `POST .../{id}/lunas-manual` · `POST .../{id}/kirim-ulang`                     | Tagihan                                                                                                                                         |
| `/pemilik/pengeluaran` (resource)                                                                                                      | Pengeluaran                                                                                                                                     |
| `/pemilik/keluhan` · `POST .../{id}/status`                                                                                            | Keluhan                                                                                                                                         |
| `/pemilik/laporan?bulan=2026-10&properti=` · `GET .../ekspor`                                                                          | Laporan                                                                                                                                         |
| `/pemilik/pengaturan` · `/pemilik/pembayaran` (onboarding sub-akun)                                                                    | Pengaturan                                                                                                                                      |
| `POST /webhooks/xendit/invoice`                                                                                                        | Webhook status invoice                                                                                                                          |
| `POST /webhooks/xendit/account`                                                                                                        | Webhook status sub-akun (opsional)                                                                                                              |
| `POST /webhooks/whatsapp`                                                                                                              | Status pengiriman pesan dari BSP                                                                                                                |

## 5. Autentikasi dan otorisasi

### 5.1 Autentikasi

- **Fortify** untuk daftar, masuk, reset kata sandi, dan verifikasi email. Kolom login menerima **email atau nomor WhatsApp**; nomor dinormalisasi ke format E.164 (`+62...`) dengan `libphonenumber-for-php`.
- **Socialite Google** untuk daftar/masuk. Akun Google ditautkan berdasarkan email yang terverifikasi.
- **OTP WhatsApp**: kode 6 digit, disimpan sebagai hash (bukan teks biasa), berlaku 5 menit, maksimal 5 percobaan, kirim ulang setelah 60 detik, maksimal 5 OTP per nomor per jam.
- Kata sandi di-hash dengan Argon2id. Validasi: minimal 8 karakter (maksimal 72), wajib huruf besar, huruf kecil, angka, dan simbol, serta tidak termasuk daftar kata sandi bocor (`Password::uncompromised()`, hanya di produksi).
- Sesi berbasis cookie (`HttpOnly`, `Secure`, `SameSite=Lax`), disimpan di Redis. "Ingat saya" = 90 hari.
- **Pemilik**: OTP WhatsApp wajib saat masuk dari perangkat baru (perangkat dikenali lewat cookie perangkat yang ditandatangani).
- **Admin Platform**: wajib 2FA TOTP.

### 5.2 Otorisasi

- Kolom `users.account_type` (`penyewa`, `pemilik`, `admin`) dicek middleware `account:{type}`.
- **Laravel Policy** untuk setiap model. Aturan dasar:
    - Pemilik hanya mengakses data dengan `owner_id = auth()->id()`.
    - Penghuni hanya mengakses tagihan, keluhan, dan penghunian dengan `tenant_id = auth()->id()`.
- **Global scope** `OwnedByOwner` dipasang pada model sisi pemilik saat request berada di area `/pemilik` sebagai pengaman lapis kedua.
- **Larangan:** query model sisi pemilik tanpa scope. Ini diuji otomatis (lihat bagian 13).
- ID publik memakai **ULID** sehingga tidak bisa ditebak secara berurutan.

## 6. Pencarian

### 6.1 Query

Pencarian memakai PostgreSQL + PostGIS:

```sql
SELECT p.id, p.slug, p.name, p.gender_type,
       ST_Distance(p.location, :point) AS distance_m,
       MIN(rt.monthly_price) AS price_from,
       SUM(rt.available_count) AS available_rooms
FROM properties p
JOIN room_types rt ON rt.property_id = p.id AND rt.deleted_at IS NULL
WHERE p.status = 'aktif'
  AND ST_DWithin(p.location, :point, :radius_m)
  AND (:tipe IS NULL OR p.gender_type = :tipe)
GROUP BY p.id
HAVING SUM(rt.available_count) > 0
   AND MIN(rt.monthly_price) BETWEEN :min AND :max
ORDER BY distance_m
LIMIT 20 OFFSET :offset;
```

- `room_types.available_count` adalah **kolom cache** yang diperbarui oleh `RoomObserver` setiap kali status kamar berubah, dan dicek ulang setiap malam oleh job `RecalculateAvailability`.
- Filter fasilitas memakai `EXISTS` ke tabel pivot.
- Index: `GIST(location)`, `(status)`, `(gender_type)`, dan `room_types(property_id, monthly_price)`.
- Hasil peta (`/api/cari/peta`) memakai `ST_MakeEnvelope` untuk bounding box dan dibatasi 300 penanda. Jika lebih, server mengirim data klaster.
- Pencarian teks nama kos memakai `pg_trgm` (`similarity`). Meilisearch/Typesense baru ditambahkan jika listing melebihi ~20.000 properti atau kebutuhan relevansi meningkat.

### 6.2 Lokasi

- Tabel `areas` menyimpan kampus, kawasan kantor, dan area populer beserta titik koordinat. Saran lokasi memprioritaskan tabel ini, lalu hasil geocoding.
- Hasil geocoding di-cache di Redis selama 30 hari per query yang dinormalisasi.
- Alamat lengkap properti tidak pernah dikirim ke klien publik. Klien publik hanya menerima koordinat yang **digeser acak 100–300 m** (disimpan di kolom `public_location`) dan nama jalan/kelurahan. Alamat lengkap tampil setelah pengajuan disetujui.

## 7. Pembayaran (Xendit)

### 7.1 Model dana

- Seatap adalah **akun master xenPlatform**. Setiap pemilik memiliki **sub-akun**.
- Semua permintaan pembuatan invoice untuk tagihan memakai header `for-user-id: {xendit_sub_account_id}` sehingga dana masuk ke saldo sub-akun pemilik.
- Pemilik menarik dana ke rekeningnya melalui dashboard Xendit sub-akun atau fitur pencairan otomatis yang disediakan Xendit.
- Di masa depan, biaya platform Seatap dapat dipotong dengan **split rule** (header `with-split-rule`) tanpa mengubah alur.
- **Wajib dikonfirmasi dengan Xendit sebelum produksi:** jenis sub-akun yang sesuai untuk pemilik perorangan, persyaratan KYC, dan siapa yang secara hukum memiliki dana di sub-akun. Kebutuhan bisnisnya: dana adalah milik pemilik kos dan Seatap tidak menampung dana.

### 7.2 Onboarding sub-akun pemilik

1. Pemilik membuka `/pemilik/pembayaran` dan menekan **Aktifkan Pembayaran Online**.
2. Server memanggil API Xendit untuk membuat sub-akun dengan email pemilik dan menyimpan `xendit_sub_account_id`.
3. Pemilik menyelesaikan verifikasi melalui undangan/alur yang disediakan Xendit.
4. Status verifikasi diperbarui melalui webhook akun atau pengecekan berkala (job `SyncSubAccountStatus` setiap 1 jam untuk akun yang belum aktif).
5. Selama sub-akun belum aktif: properti tidak bisa dipublikasikan, tetapi pemilik tetap dapat memakai fitur manajemen dan menandai tagihan lunas manual.

### 7.3 Alur pembayaran

```mermaid
sequenceDiagram
  autonumber
  actor P as Penghuni
  participant S as Seatap (Laravel)
  participant X as Xendit
  participant W as Worker antrean
  P->>S: Bayar Sekarang (tagihan #INV)
  S->>S: Kunci baris tagihan (SELECT ... FOR UPDATE)
  alt Ada pembayaran pending yang belum kedaluwarsa
    S-->>P: Redirect ke checkout_url yang sama
  else Belum ada
    S->>X: POST /v2/invoices (for-user-id, external_id = payment.id, amount, durasi)
    X-->>S: invoice_id, invoice_url, expiry_date
    S->>S: Simpan payment (pending), tagihan → pending
    S-->>P: Redirect ke invoice_url
  end
  P->>X: Pilih QRIS / VA / e-wallet, bayar
  X-->>P: Redirect ke /bayar/{token}/selesai
  P->>S: Halaman menunggu konfirmasi (polling 3 detik, maks 2 menit)
  X->>S: Webhook invoice PAID (x-callback-token)
  S->>S: Verifikasi token, simpan event (idempoten)
  S->>W: Dispatch ProcessXenditInvoiceEvent
  W->>X: GET /v2/invoices/{id} (verifikasi status & nominal)
  W->>W: Transaksi DB: payment → berhasil, tagihan → lunas
  W->>W: Event InvoicePaid → aktivasi penghunian (jika tagihan pertama), notifikasi
  W-->>P: WhatsApp + email bukti bayar
```

### 7.4 Pengaturan invoice

- `external_id` = ULID tabel `payments` (unik per percobaan).
- `amount` = total tagihan; pembayaran sebagian dimatikan.
- `invoice_duration`: tagihan rutin 24 jam per percobaan; tagihan pertama pengajuan = sisa waktu hingga batas bayar.
- `payment_methods`: QRIS, VA (BCA, BNI, BRI, Mandiri, Permata, BSI), e-wallet (OVO, DANA, ShopeePay, LinkAja), sesuai yang aktif di sub-akun.
- `success_redirect_url` dan `failure_redirect_url` ke `/bayar/{token}/selesai`.
- `customer` diisi nama dan nomor WhatsApp penghuni. `items` diisi dari `invoice_items`.
- `description`: "Sewa Kamar 12 · Kos Melati · Nov 2026".

### 7.5 Webhook

- Endpoint `POST /webhooks/xendit/invoice` memverifikasi header `x-callback-token` terhadap token webhook di konfigurasi (perbandingan _constant-time_).
- Setiap event disimpan di `payment_webhook_events` dengan constraint unik `(provider, event_key)`. Event duplikat dibalas `200` tanpa diproses ulang.
- Endpoint membalas `200` secepat mungkin dan memproses event di antrean `payments` (prioritas tinggi).
- Worker **selalu memverifikasi ulang** status dan nominal dengan memanggil API Xendit sebelum mengubah data.
- Transisi status hanya boleh maju sesuai diagram di [App Flow](./03-App-Flow.md). Contoh: event `EXPIRED` yang datang setelah `PAID` diabaikan.
- Jika nominal tidak cocok, pembayaran ditandai `perlu_ditinjau` dan Admin Platform diberi tahu.

### 7.6 Rekonsiliasi

- Job `ReconcilePendingPayments` setiap 15 menit: memeriksa pembayaran `pending` yang lebih tua dari 30 menit ke API Xendit dan memperbaiki status jika webhook terlewat.
- Job `DailyPaymentReconciliation` setiap 02.00 WIB: membandingkan semua pembayaran H-1 dengan data Xendit dan mencatat selisih ke log + Sentry.

### 7.7 Lingkungan

- Sandbox Xendit untuk development dan staging; kunci API produksi hanya di server produksi.
- Simulasi pembayaran sandbox dipakai di pengujian end-to-end.

## 8. Tugas terjadwal

Semua jadwal memakai zona waktu `Asia/Jakarta`; logika per properti memakai zona waktu properti.

| Job                          | Jadwal            | Fungsi                                                                               |
| ---------------------------- | ----------------- | ------------------------------------------------------------------------------------ |
| `GenerateUpcomingInvoices`   | Setiap hari 00.30 | Membuat tagihan untuk periode yang dimulai 7 hari lagi. Idempoten (constraint unik). |
| `SendInvoiceReminders`       | Setiap hari 09.00 | Pengingat H-3, H-1, H0, H+1, H+3.                                                    |
| `ExpireUnpaidFirstInvoices`  | Setiap 5 menit    | Menutup tagihan pertama yang lewat batas bayar, mengembalikan kamar ke Tersedia.     |
| `ExpireStaleApplications`    | Setiap 15 menit   | Pengajuan tanpa tanggapan > 72 jam → kedaluwarsa.                                    |
| `ActivateUpcomingTenancies`  | Setiap hari 00.05 | Penghunian _akan datang_ dengan tanggal mulai hari ini → _aktif_.                    |
| `EndExpiredTenancies`        | Setiap hari 00.10 | Penghunian dengan tanggal berakhir kemarin → _berakhir_, kamar → Tersedia.           |
| `NotifyEndingTenancies`      | Setiap hari 08.00 | Pemberitahuan masa sewa berakhir 30 dan 7 hari lagi.                                 |
| `SnapshotOccupancy`          | Setiap hari 23.55 | Simpan jumlah kamar per status per properti untuk laporan okupansi.                  |
| `ReconcilePendingPayments`   | Setiap 15 menit   | Lihat 7.6.                                                                           |
| `DailyPaymentReconciliation` | Setiap hari 02.00 | Lihat 7.6.                                                                           |
| `RecalculateAvailability`    | Setiap hari 03.00 | Hitung ulang `available_count`.                                                      |
| `SyncSubAccountStatus`       | Setiap jam        | Status verifikasi sub-akun pemilik yang belum aktif.                                 |
| `PruneExpiredTokens`         | Setiap hari 04.00 | Hapus OTP, undangan, dan token kedaluwarsa.                                          |
| `PurgePersonalData`          | Setiap minggu     | Anonimkan data pribadi penghuni yang sudah berakhir > 12 bulan.                      |
| `BackupDatabase`             | Setiap hari 01.00 | Lihat bagian 12.                                                                     |

Setiap job yang menulis data wajib aman dijalankan ulang (idempoten) dan memakai `withoutOverlapping()` serta `onOneServer()`.

## 9. Antrean

| Antrean         | Isi                                    | Worker                            |
| --------------- | -------------------------------------- | --------------------------------- |
| `payments`      | Pemrosesan webhook, rekonsiliasi       | 2 proses, prioritas tertinggi     |
| `notifications` | WhatsApp, email                        | 2 proses, _rate limit_ sesuai BSP |
| `default`       | Pembuatan tagihan, aktivasi penghunian | 2 proses                          |
| `media`         | Pemrosesan foto                        | 1 proses                          |
| `exports`       | Ekspor Excel                           | 1 proses                          |

- Retry: 5 kali dengan _exponential backoff_ (10 detik, 1 menit, 5 menit, 30 menit, 2 jam).
- Job gagal tercatat di `failed_jobs`, dilaporkan ke Sentry, dan terlihat di Horizon.

## 10. Notifikasi

### 10.1 Kanal

- Notification class Laravel dengan kanal `whatsapp` (custom), `mail`, dan `database`.
- Kanal WhatsApp memanggil API BSP dengan **template yang sudah disetujui Meta**. Setiap pengiriman dicatat di `notification_logs` (status: antre, terkirim, diterima, dibaca, gagal) berdasarkan webhook BSP.
- Jika WhatsApp gagal secara permanen, sistem mengirim email (jika ada) dan menampilkan notifikasi di dalam aplikasi.

### 10.2 Template WhatsApp yang perlu diajukan ke Meta

| Kode                  | Kategori Meta  | Isi (contoh)                                                                                                      |
| --------------------- | -------------- | ----------------------------------------------------------------------------------------------------------------- |
| `otp_verifikasi`      | Authentication | "{{1}} adalah kode verifikasi Seatap Anda. Jangan berikan kode ini kepada siapa pun."                             |
| `undangan_penghuni`   | Utility        | "Halo {{1}}, {{2}} telah menambahkan Anda sebagai penghuni Kamar {{3}}. Aktifkan akun Seatap Anda di: {{4}}"      |
| `pengajuan_baru`      | Utility        | "Ada pengajuan sewa baru untuk {{1}} dari {{2}}, mulai {{3}}. Tinjau di: {{4}}"                                   |
| `pengajuan_disetujui` | Utility        | "Pengajuan sewa Anda di {{1}} disetujui. Kamar {{2}} kami pesankan hingga {{3}}. Selesaikan pembayaran di: {{4}}" |
| `pengajuan_ditolak`   | Utility        | "Mohon maaf, pengajuan sewa Anda di {{1}} belum dapat disetujui. Cari kos lain di: {{2}}"                         |
| `tagihan_terbit`      | Utility        | "Tagihan {{1}} untuk Kamar {{2}} sebesar {{3}} jatuh tempo {{4}}. Bayar di: {{5}}"                                |
| `pengingat_tagihan`   | Utility        | "Pengingat: tagihan {{1}} sebesar {{2}} jatuh tempo {{3}}. Bayar di: {{4}}"                                       |
| `tagihan_terlambat`   | Utility        | "Tagihan {{1}} sebesar {{2}} telah melewati jatuh tempo {{3}}. Bayar di: {{4}}"                                   |
| `pembayaran_berhasil` | Utility        | "Pembayaran {{1}} sebesar {{2}} telah kami terima pada {{3}}. Lihat bukti bayar: {{4}}"                           |
| `keluhan_baru`        | Utility        | "Keluhan baru dari Kamar {{1}} ({{2}}): {{3}}. Tinjau di: {{4}}"                                                  |
| `keluhan_diperbarui`  | Utility        | "Keluhan \"{{1}}\" Anda kini berstatus {{2}}. Lihat detail: {{3}}"                                                |
| `sewa_akan_berakhir`  | Utility        | "Masa sewa Kamar {{1}} di {{2}} berakhir pada {{3}}."                                                             |

- Ajukan template sejak sprint pertama, karena persetujuan bisa memakan waktu dan template bisa ditolak.
- Biaya mengikuti tarif per pesan Meta (berlaku per pesan sejak 1 Oktober 2026). Perkiraan untuk Indonesia sekitar Rp357 per pesan _authentication_/_utility_ termasuk PPN. Pantau di `notification_logs`.

## 11. Penyimpanan file dan media

| Bucket           | Isi                                            | Akses                                                            |
| ---------------- | ---------------------------------------------- | ---------------------------------------------------------------- |
| `seatap-public`  | Foto properti dan tipe kamar                   | Publik lewat CDN (`media.seatap.id`)                             |
| `seatap-private` | Foto keluhan, nota pengeluaran, ekspor laporan | Privat, diakses lewat **signed URL** 10 menit setelah cek Policy |

- Unggahan langsung dari browser ke R2 memakai **presigned PUT URL** (maksimal 5 MB, tipe MIME dibatasi), lalu server memverifikasi file dan menjalankan job pemrosesan.
- Pemrosesan foto: hapus metadata EXIF (termasuk lokasi GPS), konversi ke WebP, ukuran 320, 768, 1280, dan 1920 px.
- Nama file memakai ULID, bukan nama asli dari pengguna.

## 12. Infrastruktur dan operasional

### 12.1 Lingkungan

| Lingkungan | Domain                                      | Data                 | Pembayaran |
| ---------- | ------------------------------------------- | -------------------- | ---------- |
| Lokal      | `seatap.test`                               | Seeder               | Sandbox    |
| Staging    | `staging.seatap.id` (dilindungi kata sandi) | Seeder + data anonim | Sandbox    |
| Produksi   | `seatap.id`                                 | Nyata                | Live       |

### 12.2 Server produksi awal

- 1 VPS aplikasi: 4 vCPU, 8 GB RAM (Nginx, PHP-FPM, Node SSR, Horizon, Scheduler).
- PostgreSQL terkelola (managed) atau VPS terpisah 2 vCPU / 4 GB dengan backup otomatis.
- Redis di server aplikasi (memori 1 GB) atau layanan terkelola.
- Region: Jakarta lebih disarankan; Singapura sebagai alternatif.
- Cloudflare di depan: DNS, TLS, cache aset statis, WAF dasar, rate limit untuk `/masuk`, `/daftar`, `/bayar/*`.

### 12.3 CI/CD

1. Setiap _pull request_: Pint, Larastan, ESLint, `tsc --noEmit`, Pest (unit + feature, database PostgreSQL di container), Vitest.
2. Merge ke `main` → deploy otomatis ke staging → Playwright smoke test.
3. Deploy produksi lewat tag rilis (`v1.2.0`) dengan persetujuan manual. Deploy tanpa downtime (Forge/Envoyer atau pola _release symlink_).
4. Migrasi database harus kompatibel mundur (_expand → migrate → contract_).

### 12.4 Backup dan pemulihan

- Backup PostgreSQL harian penuh + WAL archiving (point-in-time recovery 7 hari), disimpan di lokasi berbeda (bucket R2 terpisah, terenkripsi).
- Retensi: harian 14 hari, mingguan 8 minggu, bulanan 12 bulan.
- Uji pemulihan setiap bulan ke server staging.
- Target: RPO ≤ 15 menit, RTO ≤ 4 jam.

### 12.5 Observabilitas

- Sentry untuk galat backend dan frontend (data pribadi disaring).
- Laravel Pulse untuk performa endpoint dan job.
- Uptime monitor untuk `/`, `/up`, dan webhook.
- Alarm: antrean `payments` tertunda > 5 menit, job gagal > 10 per jam, rekonsiliasi menemukan selisih, disk > 80%.

## 13. Keamanan dan privasi

1. **OWASP Top 10**: CSRF bawaan Laravel, validasi server di semua input, _mass assignment_ dibatasi `$fillable`, query terparameter, escaping output React.
2. **Isolasi data antarpemilik** (risiko terbesar):
    - Policy + global scope.
    - Test otomatis: untuk setiap route `/pemilik/*`, pemilik B yang mengakses resource pemilik A harus mendapat `403`/`404`.
3. **Header keamanan**: HSTS, CSP ketat (hanya domain sendiri, Xendit, peta, Sentry), `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`.
4. **Rate limit**: masuk (5/menit/IP), OTP (lihat 5.1), link bayar (30/menit/IP), pencarian (60/menit/IP), API publik peta (120/menit/IP).
5. **Enkripsi data pribadi**: kolom sensitif (nomor identitas, kontak darurat, tanggal lahir) memakai _encrypted cast_ Laravel. Kunci aplikasi disimpan di secret manager/env server, bukan di repositori.
6. **Minimisasi data (UU PDP)**: hanya data yang dibutuhkan untuk penyewaan. Ada halaman Kebijakan Privasi, persetujuan saat daftar, fitur unduh data dan hapus akun (penghapusan menyimpan data transaksi sesuai kewajiban pencatatan, tetapi menganonimkan identitas).
7. **Log audit** untuk aksi sensitif: perubahan tarif, pembatalan tagihan, lunas manual, akhiri sewa, perubahan status keluhan, login admin.
8. **Rahasia**: kunci Xendit, token webhook, kunci BSP, dan kunci R2 hanya di environment server. Rotasi setiap 6 bulan atau saat ada perubahan anggota tim.
9. **Dependensi**: Dependabot + `composer audit` + `npm audit` di CI.
10. **Uji penetrasi ringan** sebelum peluncuran, terutama untuk link bayar, isolasi data, dan unggah file.

## 14. Performa dan kualitas

| Target                                      | Nilai           |
| ------------------------------------------- | --------------- |
| LCP halaman publik (4G, perangkat menengah) | ≤ 2,5 detik     |
| INP                                         | ≤ 200 ms        |
| CLS                                         | ≤ 0,1           |
| Respons server p95 halaman dashboard        | ≤ 400 ms        |
| Respons pencarian p95                       | ≤ 1 detik       |
| Ketersediaan                                | 99,5% per bulan |
| Ukuran JS awal halaman publik               | ≤ 200 KB gzip   |

Cara mencapainya:

- SSR untuk halaman publik; _code splitting_ per halaman Inertia.
- Gambar responsif WebP dengan `srcset` dan `loading="lazy"` (kecuali gambar hero).
- Cache hasil pencarian populer 60 detik dan halaman area 5 menit di Redis.
- _Eager loading_ untuk menghindari N+1 query (Laravel `preventLazyLoading()` aktif di non-produksi).

## 15. SEO

- SSR + URL yang bersih: `/kos/kos-melati-margonda-depok`, `/area/sekitar-ui-depok`.
- `title`, `meta description`, `canonical`, dan Open Graph per halaman.
- Data terstruktur JSON-LD: `LodgingBusiness` / `Accommodation` dengan `priceRange`, `address` (tingkat kota/kelurahan), `geo` (koordinat yang digeser), dan `amenityFeature`.
- `sitemap.xml` dinamis (properti aktif, area) dan `robots.txt`. Halaman `/akun`, `/pemilik`, dan `/bayar` diberi `noindex`.

## 16. PWA

- `manifest.webmanifest` (nama Seatap, ikon 192/512 dan maskable, `start_url: /akun`, `display: standalone`, warna tema `#252525`).
- Service worker (Workbox) untuk cache aset statis dan halaman offline sederhana. **Data tagihan tidak di-cache** agar status selalu terbaru.
- Push notification browser: fase berikutnya.

## 17. Aksesibilitas

- Target WCAG 2.2 AA untuk semua halaman.
- Komponen shadcn/ui (Radix) dipakai agar fokus keyboard dan atribut ARIA sudah benar.
- Kontras warna mengikuti token di UI/UX Brief (abu-abu teks sekunder disesuaikan menjadi `#666666`).
- Status tidak hanya dibedakan dengan warna; selalu disertai teks.

## 18. Ketergantungan eksternal dan rencana cadangan

| Layanan      | Jika gangguan                       | Cadangan                                                                       |
| ------------ | ----------------------------------- | ------------------------------------------------------------------------------ |
| Xendit       | Penghuni tidak bisa membayar online | Banner informasi, tombol coba lagi, pemilik dapat menandai lunas manual        |
| WhatsApp BSP | OTP dan pengingat tertunda          | Email dan notifikasi di aplikasi; OTP via email untuk akun yang memiliki email |
| Geocoding    | Saran lokasi tidak muncul           | Tetap bisa memilih area dari daftar Seatap dan menggeser pin peta              |
| R2           | Foto tidak tampil                   | Placeholder; unggahan diantrekan ulang                                         |
