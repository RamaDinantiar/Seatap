# 05 · Backend Schema Seatap

|                 |                                                                        |
| --------------- | ---------------------------------------------------------------------- |
| Versi           | 1.0                                                                    |
| Tanggal         | 30 Oktober 2026                                                        |
| Database        | PostgreSQL 17 + PostGIS 3.5 + pg_trgm                                  |
| Dokumen terkait | [PRD](./01-PRD.md) · [TRD](./02-TRD.md) · [App Flow](./03-App-Flow.md) |

---

## 1. Konvensi

| Aturan              | Keterangan                                                                                                                                                                                      |
| ------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Nama tabel & kolom  | Bahasa Inggris, `snake_case`, tabel jamak (`invoices`). Nilai enum memakai bahasa Indonesia agar sama dengan istilah di UI dan PRD.                                                             |
| Primary key         | `id` bertipe `char(26)` berisi **ULID** (`HasUlids` di Laravel). Tabel pivot memakai composite key.                                                                                             |
| Uang                | `bigint` dalam **rupiah bulat** (tanpa desimal). Nama kolom diakhiri `_amount` atau `price`.                                                                                                    |
| Waktu               | `timestamptz` disimpan dalam UTC. Tanggal kalender (jatuh tempo, periode) memakai `date` di zona waktu properti.                                                                                |
| Soft delete         | `deleted_at` hanya untuk entitas yang bisa diarsipkan (properti, tipe kamar, kamar, pengeluaran). Data keuangan **tidak pernah dihapus**.                                                       |
| Timestamp           | Semua tabel memiliki `created_at` dan `updated_at` kecuali dinyatakan lain.                                                                                                                     |
| Enum                | Dibuat sebagai tipe enum PostgreSQL dan dicerminkan dengan PHP backed enum. Menambah nilai enum memakai migrasi `ALTER TYPE ... ADD VALUE`.                                                     |
| Kolom terenkripsi   | Diberi tanda 🔒. Memakai _encrypted cast_ Laravel; tipe kolom `text`. Kolom terenkripsi tidak bisa dicari, jadi jika perlu pencarian, sediakan kolom hash terpisah.                             |
| Kolom denormalisasi | `owner_id` dan `property_id` sengaja disalin ke beberapa tabel transaksi untuk mempercepat filter dan memperkuat isolasi data antarpemilik. Nilainya diisi oleh Action dan tidak boleh berubah. |

## 2. Diagram relasi (ERD)

```mermaid
erDiagram
  users ||--o| owner_profiles : "memiliki"
  users ||--o| tenant_profiles : "memiliki"
  users ||--o{ properties : "pemilik"
  properties ||--o{ property_photos : ""
  properties ||--o{ room_types : ""
  properties }o--o{ facilities : "property_facility"
  room_types }o--o{ facilities : "room_type_facility"
  room_types ||--o{ room_type_photos : ""
  room_types ||--o{ rooms : ""
  properties ||--o{ rooms : ""
  users ||--o{ favorites : ""
  properties ||--o{ favorites : ""
  users ||--o{ rental_applications : "pemohon"
  room_types ||--o{ rental_applications : ""
  rooms ||--o{ rental_applications : "kamar dipilih"
  rooms ||--o{ tenancies : ""
  users ||--o{ tenancies : "penghuni"
  rental_applications |o--o| tenancies : "menghasilkan"
  tenancies ||--o{ tenancies : "pindah dari"
  tenancies ||--o{ invoices : ""
  invoices ||--o{ invoice_items : ""
  invoices ||--o{ payments : ""
  payments ||--o{ payment_webhook_events : ""
  properties ||--o{ expenses : ""
  tenancies ||--o{ complaints : ""
  complaints ||--o{ complaint_photos : ""
  complaints ||--o{ complaint_updates : ""
  users ||--o{ invitations : "pengundang"
  tenancies ||--o| invitations : ""
  properties ||--o{ occupancy_snapshots : ""
  users ||--o{ notification_logs : ""
  users ||--o{ audit_logs : "aktor"
```

## 3. Tipe enum

```sql
CREATE TYPE account_type        AS ENUM ('penyewa', 'pemilik', 'admin');
CREATE TYPE user_status         AS ENUM ('diundang', 'aktif', 'diblokir');
CREATE TYPE gender              AS ENUM ('laki_laki', 'perempuan');
CREATE TYPE occupation_type     AS ENUM ('mahasiswa', 'pekerja', 'lainnya');
CREATE TYPE kyc_status          AS ENUM ('belum_dibuat', 'menunggu_verifikasi', 'aktif', 'ditolak', 'ditangguhkan');
CREATE TYPE property_gender     AS ENUM ('putra', 'putri', 'campur');
CREATE TYPE property_status     AS ENUM ('draf', 'menunggu_verifikasi', 'aktif', 'ditolak', 'nonaktif');
CREATE TYPE facility_scope      AS ENUM ('kamar', 'umum');
CREATE TYPE room_status         AS ENUM ('tersedia', 'dipesan', 'terisi', 'maintenance');
CREATE TYPE application_status  AS ENUM ('diajukan', 'disetujui', 'ditolak', 'dibatalkan', 'kedaluwarsa', 'selesai');
CREATE TYPE tenancy_status      AS ENUM ('akan_datang', 'aktif', 'berakhir');
CREATE TYPE tenancy_source      AS ENUM ('pengajuan', 'manual', 'pindah_kamar');
CREATE TYPE deposit_status      AS ENUM ('tidak_ada', 'belum_dibayar', 'dibayar', 'dikembalikan', 'dipotong', 'ditahan');
CREATE TYPE invoice_type        AS ENUM ('pertama', 'sewa', 'tambahan');
CREATE TYPE invoice_status      AS ENUM ('belum_dibayar', 'pending', 'lunas', 'gagal', 'kedaluwarsa', 'dibatalkan');
CREATE TYPE invoice_item_kind   AS ENUM ('sewa', 'deposit', 'denda', 'listrik', 'air', 'lainnya', 'diskon');
CREATE TYPE payment_channel     AS ENUM ('online', 'manual');
CREATE TYPE payment_status      AS ENUM ('pending', 'berhasil', 'gagal', 'kedaluwarsa', 'perlu_ditinjau');
CREATE TYPE expense_category    AS ENUM ('listrik', 'air', 'internet', 'maintenance', 'kebersihan', 'keamanan', 'lainnya');
CREATE TYPE complaint_category  AS ENUM ('listrik', 'air', 'ac', 'internet', 'furnitur', 'kamar_mandi', 'kebersihan', 'keamanan', 'lainnya');
CREATE TYPE complaint_status    AS ENUM ('menunggu', 'diproses', 'selesai', 'dibatalkan');
CREATE TYPE area_type           AS ENUM ('kampus', 'perkantoran', 'stasiun', 'area');
CREATE TYPE notification_channel AS ENUM ('whatsapp', 'email', 'database');
CREATE TYPE delivery_status     AS ENUM ('antre', 'terkirim', 'diterima', 'dibaca', 'gagal');
```

## 4. Tabel

### 4.1 Akun

#### `users`

| Kolom                                         | Tipe         | Null | Keterangan                                                          |
| --------------------------------------------- | ------------ | :--: | ------------------------------------------------------------------- |
| id                                            | char(26)     |      | ULID                                                                |
| account_type                                  | account_type |      |                                                                     |
| status                                        | user_status  |      | default `aktif`; `diundang` untuk penghuni yang ditambahkan pemilik |
| name                                          | varchar(120) |      |                                                                     |
| email                                         | citext       |  ✓   | unik jika tidak null                                                |
| email_verified_at                             | timestamptz  |  ✓   |                                                                     |
| phone                                         | varchar(20)  |  ✓   | format E.164 (`+628...`), unik jika tidak null                      |
| phone_verified_at                             | timestamptz  |  ✓   |                                                                     |
| password                                      | varchar(255) |  ✓   | null untuk akun Google-only atau diundang                           |
| google_id                                     | varchar(64)  |  ✓   | unik                                                                |
| avatar_path                                   | varchar(255) |  ✓   |                                                                     |
| two_factor_secret / two_factor_recovery_codes | text 🔒      |  ✓   | admin                                                               |
| remember_token                                | varchar(100) |  ✓   |                                                                     |
| last_login_at                                 | timestamptz  |  ✓   |                                                                     |
| deleted_at                                    | timestamptz  |  ✓   | penghapusan akun = anonimisasi                                      |

Constraint & index:

- `CHECK (email IS NOT NULL OR phone IS NOT NULL)`
- `UNIQUE (email) WHERE email IS NOT NULL`, `UNIQUE (phone) WHERE phone IS NOT NULL`, `UNIQUE (google_id) WHERE google_id IS NOT NULL`
- `INDEX (account_type, status)`

#### `owner_profiles`

| Kolom                    | Tipe                  | Null | Keterangan                                                 |
| ------------------------ | --------------------- | :--: | ---------------------------------------------------------- |
| user_id                  | char(26) PK, FK users |      |                                                            |
| business_name            | varchar(120)          |  ✓   | nama usaha kos (opsional)                                  |
| xendit_sub_account_id    | varchar(64)           |  ✓   | unik                                                       |
| kyc_status               | kyc_status            |      | default `belum_dibuat`                                     |
| kyc_updated_at           | timestamptz           |  ✓   |                                                            |
| enabled_payment_methods  | jsonb                 |  ✓   | cache metode aktif dari Xendit                             |
| whatsapp_contact_enabled | boolean               |      | default `false`; tombol "Tanya via WhatsApp" di detail kos |
| whatsapp_contact_phone   | varchar(20)           |  ✓   | default = `users.phone`                                    |
| onboarding_completed_at  | timestamptz           |  ✓   |                                                            |

#### `tenant_profiles`

| Kolom                      | Tipe                  | Null | Keterangan                         |
| -------------------------- | --------------------- | :--: | ---------------------------------- |
| user_id                    | char(26) PK, FK users |      |                                    |
| gender                     | gender                |  ✓   | wajib sebelum mengajukan sewa      |
| birth_date                 | text 🔒               |  ✓   |                                    |
| occupation                 | occupation_type       |  ✓   |                                    |
| institution                | varchar(120)          |  ✓   | kampus/kantor                      |
| id_number                  | text 🔒               |  ✓   | NIK, opsional (tidak wajib di MVP) |
| emergency_contact_name     | text 🔒               |  ✓   |                                    |
| emergency_contact_phone    | text 🔒               |  ✓   |                                    |
| emergency_contact_relation | varchar(40)           |  ✓   |                                    |

#### `otp_codes`

| Kolom       | Tipe              | Keterangan                                                                     |
| ----------- | ----------------- | ------------------------------------------------------------------------------ |
| id          | char(26)          |                                                                                |
| user_id     | char(26) FK, null | null saat daftar sebelum akun dibuat                                           |
| destination | varchar(120)      | nomor E.164 atau email                                                         |
| purpose     | varchar(30)       | `verifikasi`, `reset_sandi`, `login_perangkat_baru`, `ganti_nomor`, `undangan` |
| code_hash   | varchar(255)      | hash, bukan kode asli                                                          |
| attempts    | smallint          | default 0, maks 5                                                              |
| expires_at  | timestamptz       | +5 menit                                                                       |
| consumed_at | timestamptz null  |                                                                                |
| created_at  | timestamptz       |                                                                                |

Index: `(destination, purpose, created_at DESC)`.

#### `invitations`

| Kolom        | Tipe                  | Keterangan                        |
| ------------ | --------------------- | --------------------------------- |
| id           | char(26)              |                                   |
| invited_by   | char(26) FK users     | pemilik                           |
| user_id      | char(26) FK users     | akun penghuni (status `diundang`) |
| tenancy_id   | char(26) FK tenancies |                                   |
| token_hash   | char(64)              | SHA-256 dari token di URL, unik   |
| expires_at   | timestamptz           | +7 hari                           |
| accepted_at  | timestamptz null      |                                   |
| last_sent_at | timestamptz           |                                   |
| send_count   | smallint              |                                   |

#### `trusted_devices`

| Kolom        | Tipe         | Keterangan                 |
| ------------ | ------------ | -------------------------- |
| id           | char(26)     |                            |
| user_id      | char(26) FK  |                            |
| device_hash  | char(64)     | hash dari cookie perangkat |
| user_agent   | varchar(255) |                            |
| last_ip      | inet         |                            |
| last_used_at | timestamptz  |                            |

Tabel bawaan Laravel: `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`.

### 4.2 Lokasi dan master data

#### `areas`

| Kolom            | Tipe                   | Keterangan                                            |
| ---------------- | ---------------------- | ----------------------------------------------------- |
| id               | char(26)               |                                                       |
| type             | area_type              |                                                       |
| name             | varchar(120)           | contoh "Universitas Indonesia, Depok"                 |
| slug             | varchar(140)           | unik, contoh `sekitar-ui-depok`                       |
| city             | varchar(80)            |                                                       |
| province         | varchar(80)            |                                                       |
| location         | geography(Point, 4326) |                                                       |
| default_radius_m | integer                | default 3000                                          |
| aliases          | text[]                 | contoh `{UI, Kampus UI, UI Depok}` untuk saran lokasi |
| is_featured      | boolean                | tampil di landing page                                |
| sort_order       | smallint               |                                                       |

Index: `GIST(location)`, `GIN(name gin_trgm_ops)`, `GIN(aliases)`.

#### `facilities`

| Kolom         | Tipe           | Keterangan                                                         |
| ------------- | -------------- | ------------------------------------------------------------------ |
| id            | smallserial    |                                                                    |
| scope         | facility_scope | kamar atau umum                                                    |
| name          | varchar(60)    | "AC", "Kamar mandi dalam", "WiFi", "Parkir motor", "Dapur bersama" |
| icon          | varchar(40)    | nama ikon Lucide                                                   |
| is_filterable | boolean        | tampil di filter pencarian                                         |
| sort_order    | smallint       |                                                                    |

### 4.3 Properti dan kamar

#### `properties`

| Kolom                    | Tipe                        | Null | Keterangan                                    |
| ------------------------ | --------------------------- | :--: | --------------------------------------------- |
| id                       | char(26)                    |      |                                               |
| owner_id                 | char(26) FK users           |      |                                               |
| name                     | varchar(120)                |      |                                               |
| slug                     | varchar(160)                |      | unik                                          |
| gender_type              | property_gender             |      |                                               |
| description              | text                        |  ✓   |                                               |
| rules                    | text                        |  ✓   | peraturan kos                                 |
| address_line             | varchar(255)                |      | alamat lengkap (tidak dikirim ke publik)      |
| street_name              | varchar(120)                |  ✓   | untuk tampilan publik                         |
| village                  | varchar(80)                 |  ✓   | kelurahan                                     |
| district                 | varchar(80)                 |      | kecamatan                                     |
| city                     | varchar(80)                 |      |                                               |
| province                 | varchar(80)                 |      |                                               |
| postal_code              | varchar(10)                 |  ✓   |                                               |
| location                 | geography(Point,4326)       |      | titik asli                                    |
| public_location          | geography(Point,4326)       |      | titik digeser 100–300 m                       |
| timezone                 | varchar(40)                 |      | default `Asia/Jakarta`                        |
| status                   | property_status             |      | default `draf`                                |
| rejection_reason         | text                        |  ✓   |                                               |
| verified_at              | timestamptz                 |  ✓   |                                               |
| published_at             | timestamptz                 |  ✓   |                                               |
| deposit_amount           | bigint                      |      | default 0                                     |
| allowed_billing_cycles   | smallint[]                  |      | default `{1}`; nilai yang mungkin 1, 3, 6, 12 |
| billing_day_mode         | varchar(20)                 |      | `tanggal_mulai` atau `tanggal_tetap`          |
| fixed_billing_day        | smallint                    |  ✓   | 1–28 jika `tanggal_tetap`                     |
| grace_days               | smallint                    |      | default 0                                     |
| reminders_enabled        | boolean                     |      | default true                                  |
| first_invoice_hold_hours | smallint                    |      | default 24 (6–72)                             |
| cover_photo_id           | char(26) FK property_photos |  ✓   |                                               |
| deleted_at               | timestamptz                 |  ✓   |                                               |

Constraint & index:

- `CHECK (fixed_billing_day BETWEEN 1 AND 28)`, `CHECK (first_invoice_hold_hours BETWEEN 6 AND 72)`
- `INDEX (owner_id)`, `INDEX (status, gender_type)`, `GIST(public_location)`, `GIST(location)`, `GIN(name gin_trgm_ops)`

#### `property_photos` dan `room_type_photos`

| Kolom                      | Tipe              | Keterangan                                                                      |
| -------------------------- | ----------------- | ------------------------------------------------------------------------------- |
| id                         | char(26)          |                                                                                 |
| property_id / room_type_id | char(26) FK       |                                                                                 |
| path                       | varchar(255)      | path dasar di bucket publik; ukuran turunan memakai akhiran (`_320.webp`, dst.) |
| width, height              | integer           |                                                                                 |
| caption                    | varchar(160) null | dipakai juga sebagai teks alternatif                                            |
| sort_order                 | smallint          |                                                                                 |

#### `property_facility` dan `room_type_facility`

Pivot `(property_id, facility_id)` dan `(room_type_id, facility_id)`, primary key gabungan.

#### `room_types`

| Kolom           | Tipe         | Null | Keterangan                                         |
| --------------- | ------------ | :--: | -------------------------------------------------- |
| id              | char(26)     |      |                                                    |
| property_id     | char(26) FK  |      |                                                    |
| name            | varchar(80)  |      | "Kamar AC + KM Dalam"                              |
| description     | text         |  ✓   |                                                    |
| size_m2         | numeric(5,1) |  ✓   |                                                    |
| monthly_price   | bigint       |      | > 0                                                |
| yearly_price    | bigint       |  ✓   | harga sewa 12 bulan jika berbeda dari 12 × bulanan |
| available_count | integer      |      | **cache**: jumlah kamar `tersedia`                 |
| total_count     | integer      |      | cache: jumlah kamar tidak diarsipkan               |
| sort_order      | smallint     |      |                                                    |
| deleted_at      | timestamptz  |  ✓   |                                                    |

Index: `(property_id, monthly_price)`, `(property_id) WHERE available_count > 0`.

#### `rooms`

| Kolom          | Tipe        | Null | Keterangan               |
| -------------- | ----------- | :--: | ------------------------ |
| id             | char(26)    |      |                          |
| property_id    | char(26) FK |      |                          |
| room_type_id   | char(26) FK |      |                          |
| number         | varchar(20) |      | "12", "A-03"             |
| floor          | smallint    |  ✓   |                          |
| status         | room_status |      | default `tersedia`       |
| price_override | bigint      |  ✓   | menimpa harga tipe       |
| notes          | text        |  ✓   | catatan internal pemilik |
| deleted_at     | timestamptz |  ✓   | arsip                    |

Constraint & index:

- `UNIQUE (property_id, number) WHERE deleted_at IS NULL`
- `INDEX (room_type_id, status)`, `INDEX (property_id, status)`

### 4.4 Pencarian pengguna

#### `favorites`

`(user_id, property_id)` primary key, `created_at`.

### 4.5 Penyewaan

#### `rental_applications`

| Kolom                 | Tipe                  | Null | Keterangan                                                 |
| --------------------- | --------------------- | :--: | ---------------------------------------------------------- |
| id                    | char(26)              |      |                                                            |
| number                | varchar(24)           |      | unik, contoh `AJU-2610-000123`                             |
| applicant_id          | char(26) FK users     |      |                                                            |
| owner_id              | char(26) FK users     |      | denormalisasi                                              |
| property_id           | char(26) FK           |      |                                                            |
| room_type_id          | char(26) FK           |      |                                                            |
| room_id               | char(26) FK rooms     |  ✓   | diisi saat disetujui                                       |
| move_in_date          | date                  |      |                                                            |
| billing_cycle_months  | smallint              |      | 1, 3, 6, 12                                                |
| quoted_rent_amount    | bigint                |      | harga saat pengajuan, per siklus                           |
| quoted_deposit_amount | bigint                |      |                                                            |
| message               | text                  |  ✓   | catatan dari pemohon                                       |
| status                | application_status    |      | default `diajukan`                                         |
| responded_at          | timestamptz           |  ✓   |                                                            |
| response_deadline_at  | timestamptz           |      | +72 jam                                                    |
| rejection_reason      | varchar(40)           |  ✓   | `kamar_tidak_tersedia`, `tidak_sesuai_kriteria`, `lainnya` |
| rejection_note        | text                  |  ✓   |                                                            |
| payment_deadline_at   | timestamptz           |  ✓   | diisi saat disetujui                                       |
| first_invoice_id      | char(26) FK invoices  |  ✓   |                                                            |
| tenancy_id            | char(26) FK tenancies |  ✓   | diisi saat selesai                                         |
| cancelled_at          | timestamptz           |  ✓   |                                                            |

Constraint & index:

- Satu pengajuan aktif per pemohon per properti:
  `UNIQUE (applicant_id, property_id) WHERE status IN ('diajukan', 'disetujui')`
- Batas 3 pengajuan aktif dicek di Action (bukan constraint).
- `INDEX (owner_id, status, created_at DESC)`, `INDEX (status, response_deadline_at)`, `INDEX (status, payment_deadline_at)`

#### `tenancies`

| Kolom                | Tipe                  | Null | Keterangan                                                                                                                                                        |
| -------------------- | --------------------- | :--: | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| id                   | char(26)              |      |                                                                                                                                                                   |
| owner_id             | char(26) FK users     |      | denormalisasi                                                                                                                                                     |
| property_id          | char(26) FK           |      | denormalisasi                                                                                                                                                     |
| room_id              | char(26) FK           |      |                                                                                                                                                                   |
| tenant_id            | char(26) FK users     |      |                                                                                                                                                                   |
| source               | tenancy_source        |      |                                                                                                                                                                   |
| application_id       | char(26) FK           |  ✓   |                                                                                                                                                                   |
| previous_tenancy_id  | char(26) FK tenancies |  ✓   | untuk pindah kamar                                                                                                                                                |
| start_date           | date                  |      |                                                                                                                                                                   |
| end_date             | date                  |  ✓   | null = berjalan                                                                                                                                                   |
| status               | tenancy_status        |      |                                                                                                                                                                   |
| rent_amount          | bigint                |      | tarif **per bulan** yang disepakati (untuk tampilan dan perhitungan)                                                                                              |
| billing_cycle_months | smallint              |      | 1, 3, 6, 12                                                                                                                                                       |
| cycle_amount         | bigint                |      | nominal sewa **per siklus tagihan**; default `rent_amount × billing_cycle_months`, atau `yearly_price` jika siklus 12 bulan dan tipe kamar memiliki harga tahunan |
| billing_day          | smallint              |      | 1–31                                                                                                                                                              |
| next_period_start    | date                  |      | periode berikutnya yang belum dibuat tagihannya                                                                                                                   |
| deposit_amount       | bigint                |      |                                                                                                                                                                   |
| deposit_status       | deposit_status        |      |                                                                                                                                                                   |
| deposit_note         | text                  |  ✓   |                                                                                                                                                                   |
| ended_at             | timestamptz           |  ✓   |                                                                                                                                                                   |
| end_reason           | varchar(40)           |  ✓   | `masa_sewa_habis`, `pindah_kamar`, `pindah_kos`, `pelanggaran`, `lainnya`                                                                                         |
| end_note             | text                  |  ✓   |                                                                                                                                                                   |

Constraint & index:

- Tidak ada dua penghunian aktif/akan datang yang tumpang tindih di satu kamar (butuh ekstensi `btree_gist`):
    ```sql
    ALTER TABLE tenancies ADD CONSTRAINT tenancies_no_overlap
    EXCLUDE USING gist (
      room_id WITH =,
      daterange(start_date, COALESCE(end_date, 'infinity'::date), '[]') WITH &&
    ) WHERE (status IN ('akan_datang', 'aktif'));
    ```
- `CHECK (end_date IS NULL OR end_date >= start_date)`
- `CHECK (billing_cycle_months IN (1, 3, 6, 12))`
- `INDEX (owner_id, status)`, `INDEX (tenant_id, status)`, `INDEX (status, next_period_start)`, `INDEX (room_id, status)`

#### `tenancy_rate_changes`

Riwayat perubahan tarif (untuk audit dan tagihan berikutnya).

| Kolom                  | Tipe              | Keterangan                                 |
| ---------------------- | ----------------- | ------------------------------------------ |
| id                     | char(26)          |                                            |
| tenancy_id             | char(26) FK       |                                            |
| old_amount, new_amount | bigint            |                                            |
| effective_from         | date              | awal periode tagihan berlakunya tarif baru |
| changed_by             | char(26) FK users |                                            |
| created_at             | timestamptz       |                                            |

### 4.6 Tagihan dan pembayaran

#### `invoices`

| Kolom                | Tipe              | Null | Keterangan                                                         |
| -------------------- | ----------------- | :--: | ------------------------------------------------------------------ |
| id                   | char(26)          |      |                                                                    |
| number               | varchar(24)       |      | unik, contoh `INV-2611-000123` (tahun-bulan + urutan)              |
| type                 | invoice_type      |      |                                                                    |
| owner_id             | char(26) FK users |      | denormalisasi                                                      |
| property_id          | char(26) FK       |      | denormalisasi                                                      |
| tenancy_id           | char(26) FK       |  ✓   | null untuk tagihan `pertama` sebelum penghunian dibuat             |
| application_id       | char(26) FK       |  ✓   | untuk tagihan `pertama`                                            |
| tenant_id            | char(26) FK users |      |                                                                    |
| room_id              | char(26) FK       |      |                                                                    |
| period_start         | date              |  ✓   | null untuk tagihan `tambahan`                                      |
| period_end           | date              |  ✓   |                                                                    |
| issue_date           | date              |      |                                                                    |
| due_date             | date              |      |                                                                    |
| payable_until        | timestamptz       |  ✓   | batas akhir pembayaran (tagihan `pertama` = batas bayar pengajuan) |
| subtotal_amount      | bigint            |      | jumlah item non-diskon                                             |
| discount_amount      | bigint            |      | default 0                                                          |
| total_amount         | bigint            |      | `CHECK (total_amount > 0)`                                         |
| status               | invoice_status    |      | default `belum_dibayar`                                            |
| paid_at              | timestamptz       |  ✓   |                                                                    |
| paid_via             | payment_channel   |  ✓   |                                                                    |
| manual_payment_note  | text              |  ✓   | wajib jika `paid_via = manual`                                     |
| cancelled_at         | timestamptz       |  ✓   |                                                                    |
| cancel_reason        | text              |  ✓   |                                                                    |
| pay_token_hash       | char(64)          |      | SHA-256 token link bayar, unik                                     |
| pay_token_expires_at | timestamptz       |      | `due_date + 30 hari`                                               |
| created_by           | char(26) FK users |  ✓   | null = dibuat sistem                                               |
| notes                | text              |  ✓   | catatan untuk penghuni                                             |

Constraint & index:

- Mencegah tagihan sewa ganda:
  `UNIQUE (tenancy_id, period_start) WHERE type = 'sewa' AND status <> 'dibatalkan'`
- `CHECK (paid_via <> 'manual' OR manual_payment_note IS NOT NULL)`
- `INDEX (owner_id, status, due_date)`, `INDEX (tenant_id, status)`, `INDEX (property_id, period_start)`, `INDEX (status, due_date)` (untuk pengingat), `UNIQUE (pay_token_hash)`

Kolom turunan (tidak disimpan): `is_overdue = status NOT IN ('lunas','dibatalkan') AND due_date < current_date` (di zona waktu properti).

#### `invoice_items`

| Kolom       | Tipe              | Keterangan                                             |
| ----------- | ----------------- | ------------------------------------------------------ |
| id          | char(26)          |                                                        |
| invoice_id  | char(26) FK       |                                                        |
| kind        | invoice_item_kind |                                                        |
| description | varchar(160)      | "Sewa Kamar 12, 5 Nov – 4 Des 2026"                    |
| quantity    | smallint          | default 1 (contoh: 3 untuk 3 bulan)                    |
| unit_amount | bigint            |                                                        |
| amount      | bigint            | `quantity × unit_amount`; negatif hanya untuk `diskon` |
| sort_order  | smallint          |                                                        |

#### `payments`

| Kolom               | Tipe              | Null | Keterangan                                      |
| ------------------- | ----------------- | :--: | ----------------------------------------------- |
| id                  | char(26)          |      | dipakai sebagai `external_id` di Xendit         |
| invoice_id          | char(26) FK       |      |                                                 |
| owner_id            | char(26) FK       |      | denormalisasi                                   |
| channel             | payment_channel   |      |                                                 |
| provider            | varchar(20)       |  ✓   | `xendit`; null untuk manual                     |
| provider_invoice_id | varchar(64)       |  ✓   | unik                                            |
| checkout_url        | text              |  ✓   |                                                 |
| method              | varchar(30)       |  ✓   | `QRIS`, `VA_BCA`, `OVO`, … (dari webhook)       |
| amount              | bigint            |      |                                                 |
| fee_amount          | bigint            |  ✓   | biaya gateway jika diketahui                    |
| status              | payment_status    |      |                                                 |
| expires_at          | timestamptz       |  ✓   |                                                 |
| paid_at             | timestamptz       |  ✓   |                                                 |
| failure_reason      | varchar(120)      |  ✓   |                                                 |
| recorded_by         | char(26) FK users |  ✓   | untuk manual                                    |
| raw_response        | jsonb             |  ✓   | respons pembuatan invoice (tanpa data sensitif) |

Constraint & index:

- Hanya satu pembayaran pending per tagihan:
  `UNIQUE (invoice_id) WHERE status = 'pending'`
- `UNIQUE (provider_invoice_id) WHERE provider_invoice_id IS NOT NULL`
- `INDEX (owner_id, status, paid_at)`, `INDEX (status, created_at)` (rekonsiliasi)

#### `payment_webhook_events`

| Kolom        | Tipe             | Keterangan                                                               |
| ------------ | ---------------- | ------------------------------------------------------------------------ |
| id           | char(26)         |                                                                          |
| provider     | varchar(20)      |                                                                          |
| event_key    | varchar(128)     | ID event dari provider; jika tidak ada: `{provider_invoice_id}:{status}` |
| event_type   | varchar(60)      |                                                                          |
| payment_id   | char(26) FK null |                                                                          |
| payload      | jsonb            |                                                                          |
| received_at  | timestamptz      |                                                                          |
| processed_at | timestamptz null |                                                                          |
| attempts     | smallint         |                                                                          |
| error        | text null        |                                                                          |

`UNIQUE (provider, event_key)`, `INDEX (processed_at) WHERE processed_at IS NULL`.

### 4.7 Pengeluaran

#### `expenses`

| Kolom        | Tipe              | Null | Keterangan    |
| ------------ | ----------------- | :--: | ------------- |
| id           | char(26)          |      |               |
| owner_id     | char(26) FK       |      |               |
| property_id  | char(26) FK       |      |               |
| category     | expense_category  |      |               |
| amount       | bigint            |      | > 0           |
| spent_on     | date              |      |               |
| description  | varchar(255)      |  ✓   |               |
| receipt_path | varchar(255)      |  ✓   | bucket privat |
| created_by   | char(26) FK users |      |               |
| deleted_at   | timestamptz       |  ✓   |               |

Index: `(owner_id, spent_on)`, `(property_id, spent_on, category)`.

### 4.8 Keluhan

#### `complaints`

| Kolom             | Tipe               | Null | Keterangan              |
| ----------------- | ------------------ | :--: | ----------------------- |
| id                | char(26)           |      |                         |
| number            | varchar(24)        |      | unik, `KLH-2610-000045` |
| owner_id          | char(26) FK        |      |                         |
| property_id       | char(26) FK        |      |                         |
| room_id           | char(26) FK        |      |                         |
| tenancy_id        | char(26) FK        |      |                         |
| tenant_id         | char(26) FK        |      |                         |
| category          | complaint_category |      |                         |
| title             | varchar(120)       |      |                         |
| description       | text               |      |                         |
| status            | complaint_status   |      | default `menunggu`      |
| first_response_at | timestamptz        |  ✓   | untuk metrik            |
| resolved_at       | timestamptz        |  ✓   |                         |
| cancelled_at      | timestamptz        |  ✓   |                         |

Index: `(owner_id, status, created_at DESC)`, `(tenant_id, created_at DESC)`.

#### `complaint_photos`

`id`, `complaint_id` (atau `complaint_update_id`), `path` (bucket privat), `sort_order`.

#### `complaint_updates`

| Kolom        | Tipe                  | Keterangan               |
| ------------ | --------------------- | ------------------------ |
| id           | char(26)              |                          |
| complaint_id | char(26) FK           |                          |
| author_id    | char(26) FK users     |                          |
| from_status  | complaint_status null |                          |
| to_status    | complaint_status null | null jika hanya komentar |
| message      | text null             |                          |
| created_at   | timestamptz           |                          |

### 4.9 Laporan

#### `occupancy_snapshots`

Diisi setiap hari oleh `SnapshotOccupancy`.

| Kolom             | Tipe        | Keterangan             |
| ----------------- | ----------- | ---------------------- |
| property_id       | char(26) FK |                        |
| snapshot_date     | date        |                        |
| total_rooms       | integer     | kamar tidak diarsipkan |
| available_rooms   | integer     |                        |
| reserved_rooms    | integer     |                        |
| occupied_rooms    | integer     |                        |
| maintenance_rooms | integer     |                        |

Primary key `(property_id, snapshot_date)`. Rumus okupansi harian = `occupied_rooms / NULLIF(total_rooms - maintenance_rooms, 0)`.

### 4.10 Notifikasi, audit, dan masa depan

#### `notification_logs`

| Kolom                            | Tipe                   | Keterangan                                 |
| -------------------------------- | ---------------------- | ------------------------------------------ |
| id                               | char(26)               |                                            |
| user_id                          | char(26) FK null       |                                            |
| channel                          | notification_channel   |                                            |
| template                         | varchar(60)            | contoh `tagihan_terbit`                    |
| destination                      | varchar(120)           | nomor/email (disamarkan di tampilan admin) |
| related_type / related_id        | varchar(60) / char(26) | polimorfik, contoh invoice                 |
| provider_message_id              | varchar(128) null      | unik jika ada                              |
| status                           | delivery_status        |                                            |
| error                            | text null              |                                            |
| sent_at / delivered_at / read_at | timestamptz null       |                                            |

Index: `(related_type, related_id)`, `(status, created_at)`.

#### `audit_logs`

| Kolom                     | Tipe                   | Keterangan                                                                                                         |
| ------------------------- | ---------------------- | ------------------------------------------------------------------------------------------------------------------ |
| id                        | char(26)               |                                                                                                                    |
| actor_id                  | char(26) FK users null | null = sistem                                                                                                      |
| action                    | varchar(60)            | `invoice.cancelled`, `invoice.marked_paid_manual`, `tenancy.ended`, `tenancy.rate_changed`, `property.approved`, … |
| subject_type / subject_id | varchar(60) / char(26) |                                                                                                                    |
| owner_id                  | char(26) null          | untuk filter per pemilik                                                                                           |
| changes                   | jsonb                  | `{ "before": {...}, "after": {...} }` tanpa kolom terenkripsi                                                      |
| ip                        | inet null              |                                                                                                                    |
| user_agent                | varchar(255) null      |                                                                                                                    |
| created_at                | timestamptz            |                                                                                                                    |

#### Disiapkan untuk fase berikutnya (belum dibuat di MVP)

- `plans` (kode, nama, batas kamar, harga bulanan, fitur jsonb)
- `subscriptions` (owner_id, plan_id, status, periode, provider_ref)
- `staff_members` (owner_id, user_id, peran, properti yang boleh diakses)
- `reviews` (tenancy_id, rating, ulasan)

## 5. Aturan integritas yang dijaga di level aplikasi

| Aturan                                                                                                                                        | Tempat                                                                                             |
| --------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------- |
| Transisi status hanya boleh mengikuti diagram di App Flow                                                                                     | Metode `transitionTo()` pada model + enum `canTransitionTo()`; melempar exception jika tidak valid |
| `rooms.status` = `dipesan`/`terisi` hanya diubah oleh Action sistem                                                                           | `ApproveRentalApplication`, `ActivateTenancyFromInvoice`, `EndTenancy`, `ExpireFirstInvoice`       |
| `room_types.available_count` sinkron                                                                                                          | `RoomObserver` + job harian `RecalculateAvailability`                                              |
| Jenis kelamin penyewa sesuai `properties.gender_type`                                                                                         | `SubmitRentalApplication`                                                                          |
| Tagihan `pending` tidak bisa diubah/dibatalkan                                                                                                | `InvoicePolicy` + Action                                                                           |
| Total tagihan = jumlah item                                                                                                                   | `RecalculateInvoiceTotals` dipanggil setiap kali item berubah                                      |
| Semua perubahan yang melibatkan uang atau status kamar berada dalam satu transaksi DB dengan `SELECT ... FOR UPDATE` pada baris tagihan/kamar | Action terkait                                                                                     |

## 6. Contoh query laporan

Semua query difilter `owner_id` dan rentang waktu di zona waktu properti.

**Pemasukan bulanan (6 bulan terakhir)**

```sql
SELECT date_trunc('month', p.paid_at AT TIME ZONE pr.timezone)::date AS bulan,
       SUM(p.amount) AS pemasukan
FROM payments p
JOIN invoices i  ON i.id = p.invoice_id
JOIN properties pr ON pr.id = i.property_id
WHERE p.owner_id = :owner_id
  AND p.status = 'berhasil'
  AND p.paid_at >= (date_trunc('month', now()) - interval '5 months')
  AND (:property_id IS NULL OR i.property_id = :property_id)
GROUP BY 1
ORDER BY 1;
```

**Pengeluaran per kategori**

```sql
SELECT category, SUM(amount) AS total
FROM expenses
WHERE owner_id = :owner_id
  AND deleted_at IS NULL
  AND spent_on BETWEEN :awal_bulan AND :akhir_bulan
  AND (:property_id IS NULL OR property_id = :property_id)
GROUP BY category
ORDER BY total DESC;
```

**Okupansi rata-rata bulan**

```sql
SELECT ROUND(100.0 * SUM(occupied_rooms)
       / NULLIF(SUM(total_rooms - maintenance_rooms), 0), 1) AS okupansi_persen
FROM occupancy_snapshots s
JOIN properties pr ON pr.id = s.property_id
WHERE pr.owner_id = :owner_id
  AND s.snapshot_date BETWEEN :awal_bulan AND :akhir_bulan
  AND (:property_id IS NULL OR s.property_id = :property_id);
```

**Status tagihan untuk periode bulan**

```sql
SELECT status,
       COUNT(*) AS jumlah,
       SUM(total_amount) AS nominal,
       COUNT(*) FILTER (WHERE status NOT IN ('lunas','dibatalkan') AND due_date < current_date) AS terlambat
FROM invoices
WHERE owner_id = :owner_id
  AND type IN ('sewa', 'pertama')
  AND period_start BETWEEN :awal_bulan AND :akhir_bulan
GROUP BY status;
```

**Kartu dashboard: tagihan pending**

```sql
SELECT COUNT(*) AS jumlah, COALESCE(SUM(total_amount), 0) AS nominal,
       COUNT(*) FILTER (WHERE due_date < current_date) AS terlambat
FROM invoices
WHERE owner_id = :owner_id
  AND status IN ('belum_dibayar', 'pending', 'gagal', 'kedaluwarsa')
  AND type <> 'pertama';
```

## 7. Data awal (seeder)

| Seeder                      | Isi                                                                                                                                                                                                                         |
| --------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `FacilitySeeder`            | Kamar: AC, Kipas angin, Kamar mandi dalam, Water heater, Kasur, Lemari, Meja & kursi, Jendela, TV. Umum: WiFi, Parkir motor, Parkir mobil, Dapur bersama, Mesin cuci, Ruang tamu, CCTV, Penjaga kos, Akses 24 jam, Laundry. |
| `AreaSeeder`                | Kampus dan kawasan di kota peluncuran (contoh Depok: Universitas Indonesia, Universitas Gunadarma, Margonda, Stasiun Pondok Cina).                                                                                          |
| `DemoSeeder` (non-produksi) | 2 pemilik, 4 properti, 60 kamar, 40 penghuni, tagihan 6 bulan dengan berbagai status, pengeluaran, keluhan.                                                                                                                 |
| `AdminSeeder`               | Akun Admin Platform awal (kredensial dari env).                                                                                                                                                                             |

## 8. Urutan migrasi

1. Ekstensi: `postgis`, `pg_trgm`, `citext`, `btree_gist`
2. Enum
3. `users`, `owner_profiles`, `tenant_profiles`, `otp_codes`, `trusted_devices`, tabel bawaan Laravel
4. `areas`, `facilities`
5. `properties`, `property_photos`, `property_facility`, `room_types`, `room_type_photos`, `room_type_facility`, `rooms`
6. `favorites`
7. `rental_applications` (tanpa FK `first_invoice_id`, `tenancy_id`)
8. `tenancies`, `tenancy_rate_changes`, `invitations`
9. `invoices`, `invoice_items`, `payments`, `payment_webhook_events`
10. FK tambahan di `rental_applications`
11. `expenses`, `complaints`, `complaint_photos`, `complaint_updates`
12. `occupancy_snapshots`, `notification_logs`, `audit_logs`
