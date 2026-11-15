# 04 · UI/UX Design Brief Seatap

|                 |                                                                                                                                       |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| Versi           | 1.0                                                                                                                                   |
| Tanggal         | 30 Oktober 2026                                                                                                                       |
| Dokumen terkait | [PRD](./01-PRD.md) · [App Flow](./03-App-Flow.md)                                                                                     |
| Sumber visual   | Desain landing page, halaman Masuk dan Buat Akun, panduan warna & tipografi, dan logo final Seatap; referensi dashboard gaya _SaasCa_ |

---

## 1. Tujuan desain

1. **Pencari kos** langsung tahu kos mana yang masih tersedia, berapa harganya, dan seberapa jauh lokasinya dalam beberapa detik.
2. **Penghuni** bisa menemukan dan membayar tagihan dalam **maksimal 3 ketukan** dari WhatsApp atau beranda.
3. **Pemilik kos** (termasuk yang tidak terbiasa dengan aplikasi) langsung melihat apa yang perlu ditindaklanjuti hari ini.
4. Tampilan terasa **tenang, rapi, dan dapat dipercaya**, karena Seatap mengurus uang dan tempat tinggal orang.

## 2. Prinsip

| Prinsip                              | Artinya dalam desain                                                                                  |
| ------------------------------------ | ----------------------------------------------------------------------------------------------------- |
| **Jujur**                            | Tidak ada angka atau testimoni yang belum nyata. Status kamar dan tagihan selalu jelas dan terbaru.   |
| **Tindakan di depan**                | Setiap halaman punya satu aksi utama yang jelas (contoh: Bayar Sekarang, Setujui, Tambah Kamar).      |
| **Sedikit warna, banyak makna**      | Palet monokrom. Warna hanya dipakai untuk status dan peringatan, sehingga langsung menarik perhatian. |
| **Seluler lebih dulu untuk penyewa** | Halaman penyewa dirancang untuk HP; desktop adalah versi yang diperlebar.                             |
| **Desktop lebih dulu untuk pemilik** | Dashboard pemilik dirancang untuk laptop, tetapi tetap bisa dipakai penuh di HP.                      |
| **Bahasa yang ramah**                | Semi-formal, memakai "Anda", tanpa istilah teknis.                                                    |

## 3. Identitas visual

### 3.1 Logo

- **Simbol:** monogram S dari dua bidang miring yang saling melipat, dengan dua celah paralel di setiap bidang (melambangkan deretan pintu kamar di bawah satu atap).
- **Logotype:** "SeaTap" dengan huruf **T** yang garis atasnya melebar menaungi huruf di sekitarnya seperti atap.
- **Penulisan dalam kalimat:** selalu "Seatap" (bukan "SeaTap", "SEATAP", atau "Sea Tap").

| Varian                                               | Pemakaian                                                                 |
| ---------------------------------------------------- | ------------------------------------------------------------------------- |
| Simbol + logotype, Charcoal di atas terang           | Navigasi, halaman masuk/daftar, footer, dokumen                           |
| Simbol + logotype, White Smoke di atas Charcoal/foto | Hero foto, pita gelap, footer gelap                                       |
| Simbol saja                                          | Favicon, ikon aplikasi (PWA), avatar media sosial, sidebar yang diciutkan |

Aturan:

- Ruang kosong di sekitar logo minimal setinggi satu celah paralel pada simbol.
- Ukuran minimum: simbol 24 px (layar), logotype lengkap 96 px lebar.
- **Favicon dan ukuran ≤ 32 px** memakai versi simbol **tanpa gradasi** dengan celah yang dipertebal, karena celah tipis hilang di ukuran kecil.
- Versi gelap pada desain memakai gradasi lembut di segitiga lipatan. Gradasi ini boleh dipakai untuk logo saja, tidak untuk elemen UI lain.
- Jangan memutar, meregangkan, memberi bayangan, atau mengganti warna logo di luar palet.

### 3.2 Warna

#### Warna brand (dari panduan)

| Nama            | Hex       | Peran                                                               |
| --------------- | --------- | ------------------------------------------------------------------- |
| **Charcoal**    | `#252525` | Teks utama, tombol utama, sidebar aktif, pita gelap                 |
| **Cool Gray**   | `#797979` | Ikon sekunder, garis tepi input, placeholder besar, elemen non-teks |
| **Ice Gray**    | `#EFF1F2` | Latar area kerja dashboard, permukaan sekunder, chip                |
| **White Smoke** | `#FAFAFA` | Latar halaman, kartu di atas Ice Gray                               |

#### Penyesuaian aksesibilitas

**Cool Gray `#797979` tidak memenuhi kontras WCAG AA untuk teks berukuran normal:** rasionya 4,17:1 di atas White Smoke dan 3,84:1 di atas Ice Gray (minimal 4,5:1). Karena itu ditambahkan satu token:

| Token            | Hex       | Kontras di White Smoke / Ice Gray | Pemakaian                                          |
| ---------------- | --------- | --------------------------------- | -------------------------------------------------- |
| `text-secondary` | `#666666` | 5,50:1 / 5,07:1                   | Teks sekunder, label, keterangan, teks tabel kedua |

Cool Gray tetap boleh dipakai untuk **teks ≥ 18 px tebal / ≥ 24 px normal**, ikon, dan garis.

#### Token lengkap

| Token            | Nilai                                  | Keterangan                                   |
| ---------------- | -------------------------------------- | -------------------------------------------- |
| `bg`             | `#FAFAFA`                              | Latar halaman publik dan kartu               |
| `bg-app`         | `#EFF1F2`                              | Latar area konten dashboard                  |
| `surface`        | `#FFFFFF`                              | Kartu/panel di dashboard                     |
| `surface-muted`  | `#EFF1F2`                              | Chip, baris tabel saat hover, input nonaktif |
| `ink`            | `#252525`                              | Teks utama (kontras 14,69:1 di `bg`)         |
| `text-secondary` | `#666666`                              | Teks sekunder                                |
| `text-tertiary`  | `#797979`                              | Placeholder, teks nonaktif (hanya dekoratif) |
| `border`         | `#E1E3E5`                              | Garis input, pemisah tabel                   |
| `border-strong`  | `#797979`                              | Input saat fokus/hover                       |
| `primary`        | `#252525`                              | Tombol utama, tab aktif                      |
| `primary-ink`    | `#FAFAFA`                              | Teks di atas `primary`                       |
| `focus-ring`     | `#252525` dengan offset 2 px `#FAFAFA` | Fokus keyboard                               |
| `overlay`        | `rgba(37,37,37,0.55)`                  | Latar dialog, scrim di atas foto             |

#### Warna status (satu-satunya warna di luar monokrom)

Semua warna teks status lolos WCAG AA (minimal 4,5:1) di atas `#FAFAFA`, `#EFF1F2`, dan di atas latar labelnya masing-masing.

| Makna      | Teks      | Latar label | Dipakai untuk                                                                       |
| ---------- | --------- | ----------- | ----------------------------------------------------------------------------------- |
| Sukses     | `#1E7A46` | `#E6F2EB`   | Tagihan **Lunas**, keluhan **Selesai**, kamar **Tersedia**, pembayaran berhasil     |
| Peringatan | `#A15C07` | `#FAF3EA`   | Tagihan **Pending**, keluhan **Menunggu**, kamar **Maintenance**, sisa 1 kamar      |
| Bahaya     | `#B42318` | `#F8E7E5`   | Tagihan **Gagal**, penanda **Terlambat**, galat formulir, aksi hapus                |
| Info       | `#2557A7` | `#E7EDF6`   | Keluhan **Diproses**, kamar **Dipesan**, pengajuan **Diajukan**                     |
| Netral     | `#666666` | `#EFF1F2`   | Tagihan **Belum dibayar**, **Kedaluwarsa**, **Dibatalkan**, penghunian **Berakhir** |
| Gelap      | `#FAFAFA` | `#252525`   | Kamar **Terisi**, penghunian **Aktif**                                              |

Pemetaan lengkap per status:

| Objek      | Status → gaya                                                                                                                                                            |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Kamar      | Tersedia → Sukses · Dipesan → Info · Terisi → Gelap · Maintenance → Peringatan                                                                                           |
| Tagihan    | Belum dibayar → Netral · Pending → Peringatan · Lunas → Sukses · Gagal → Bahaya · Kedaluwarsa → Netral · Dibatalkan → Netral (teks dicoret) · penanda Terlambat → Bahaya |
| Pengajuan  | Diajukan → Info · Disetujui → Peringatan ("Menunggu pembayaran") · Selesai → Sukses · Ditolak/Dibatalkan/Kedaluwarsa → Netral                                            |
| Keluhan    | Menunggu → Peringatan · Diproses → Info · Selesai → Sukses · Dibatalkan → Netral                                                                                         |
| Penghunian | Akan datang → Info · Aktif → Gelap · Berakhir → Netral                                                                                                                   |
| Properti   | Draf → Netral · Menunggu verifikasi → Peringatan · Aktif → Sukses · Ditolak → Bahaya · Nonaktif → Netral                                                                 |

Status **selalu** ditulis dengan teks, tidak hanya dibedakan dengan warna.

#### Warna grafik

| Seri                                     | Warna                                                                                              |
| ---------------------------------------- | -------------------------------------------------------------------------------------------------- |
| Pemasukan                                | `#252525`                                                                                          |
| Pengeluaran                              | `#B9BDC1`                                                                                          |
| Sorotan (bulan berjalan / tooltip aktif) | `#252525` penuh, bulan lain 70%                                                                    |
| Kategori pengeluaran (maks. 6)           | `#252525`, `#4A4A4A`, `#797979`, `#9EA2A6`, `#C4C7CA`, `#E1E3E5` dengan label langsung pada grafik |

Grafik tidak memakai gradasi atau bayangan. Garis bantu horizontal tipis `#E1E3E5`.

### 3.3 Tipografi

| Peran                             | Font       | Berat   | Ukuran (desktop / HP) | Line-height | Letter-spacing          |
| --------------------------------- | ---------- | ------- | --------------------- | ----------- | ----------------------- |
| Display (hero)                    | **Lexend** | 600     | 64 / 36 px            | 1.05        | -0.03em                 |
| H1 halaman                        | Lexend     | 600     | 40 / 28 px            | 1.1         | -0.02em                 |
| H2 bagian                         | Lexend     | 600     | 32 / 24 px            | 1.15        | -0.02em                 |
| H3 kartu/panel                    | Lexend     | 600     | 20 / 18 px            | 1.25        | -0.01em                 |
| Angka besar (statistik dashboard) | Lexend     | 600     | 32 / 28 px            | 1.1         | -0.02em, `tabular-nums` |
| Body                              | **Inter**  | 400     | 16 px                 | 1.55        | 0                       |
| Body kecil / tabel                | Inter      | 400–500 | 14 px                 | 1.5         | 0                       |
| Label & keterangan                | Inter      | 500     | 13 px                 | 1.4         | 0                       |
| Tombol                            | Inter      | 600     | 15 px (besar 16 px)   | 1           | 0                       |

Aturan:

- Maksimal dua font: **Lexend** untuk judul dan angka besar, **Inter** untuk teks lainnya.
- Angka uang memakai `font-variant-numeric: tabular-nums` agar sejajar di tabel.
- Format uang: `Rp1.450.000` (tanpa spasi, titik sebagai pemisah ribuan). Ringkasan di kartu boleh `Rp21,6 jt`.
- Format tanggal: `5 Nov 2026`; di tabel padat `05/11/2026`. Jam: `09.00 WIB`.
- Judul memakai huruf kapital hanya di awal kalimat (_sentence case_). Tidak memakai label kecil berhuruf kapital semua di atas judul.
- Font dimuat dengan `font-display: swap` dan hanya bobot yang dipakai (Lexend 600; Inter 400, 500, 600).

### 3.4 Spasi, sudut, dan bayangan

| Token                           | Nilai                                                                                                        |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| Satuan dasar                    | 4 px                                                                                                         |
| Skala spasi                     | 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 96, 128                                                                |
| Margin halaman                  | 16 px (HP), 24 px (tablet), 32 px (desktop)                                                                  |
| Lebar konten maksimum           | 1280 px (publik), fleksibel (dashboard)                                                                      |
| Radius kecil (chip, label)      | 999 px (pill)                                                                                                |
| Radius komponen (input, tombol) | 10 px                                                                                                        |
| Radius kartu/panel              | 16 px                                                                                                        |
| Radius hero/foto besar          | 24 px                                                                                                        |
| Bayangan                        | Tidak ada pada elemen diam. Hanya untuk menu dropdown, popover, dan dialog: `0 8px 24px rgba(37,37,37,0.12)` |

Permukaan dibedakan dengan **perbedaan warna latar** (White Smoke ↔ Ice Gray ↔ putih), bukan dengan garis tebal atau bayangan.

### 3.5 Ikon

- Set ikon: **Lucide** (sesuai shadcn/ui), ketebalan garis 1,75, ukuran 16/20/24 px.
- Ikon mendampingi label, bukan menggantikannya (kecuali tombol ikon dengan `aria-label` dan tooltip).
- Hindari ikon di dalam kotak/lingkaran berwarna sebagai hiasan kartu statistik.

### 3.6 Fotografi

- Foto asli bangunan dan kamar kos. Hindari foto rumah mewah atau foto stok yang tidak berhubungan dengan kos.
- Rasio foto: kartu kos 4:3, hero 16:9 (desktop) / 4:5 (HP), galeri 3:2.
- Foto hero boleh diberi perlakuan monokrom/desaturasi seperti di desain halaman Masuk agar teks tetap terbaca.
- Teks di atas foto wajib memakai scrim agar kontras ≥ 4,5:1.

## 4. Komponen inti

| Komponen                 | Varian & aturan                                                                                                                                                                                                     |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Tombol**               | Utama (Charcoal), Sekunder (outline `border`), Tersier (teks), Bahaya (merah). Tinggi 40 px (default) / 48 px (besar, HP). Satu tombol utama per area. Status loading menampilkan spinner dan menonaktifkan tombol. |
| **Input**                | Label di atas, placeholder hanya contoh. Pesan bantuan di bawah (13 px, `text-secondary`), pesan galat merah dengan ikon. Tinggi 44 px.                                                                             |
| **Input uang**           | Prefiks "Rp", format ribuan otomatis saat diketik, keyboard angka di HP.                                                                                                                                            |
| **Input OTP**            | 6 kotak, tempel otomatis dari SMS/WA, hitung mundur kirim ulang.                                                                                                                                                    |
| **Segmented control**    | Untuk pilihan peran (Pencari Kos / Pemilik Kos) dan tipe kos.                                                                                                                                                       |
| **Label status (badge)** | Pill, teks 12–13 px tebal, warna sesuai tabel status.                                                                                                                                                               |
| **Kartu statistik**      | Judul kecil, angka besar (Lexend), keterangan perubahan opsional, seluruh kartu dapat diklik.                                                                                                                       |
| **Kartu kos**            | Foto 4:3, label tipe, tombol favorit, nama, area + jarak, fasilitas (maks. 4), harga mulai, label sisa kamar.                                                                                                       |
| **Kartu tagihan**        | Periode, nomor kamar, total, jatuh tempo, label status, tombol Bayar Sekarang.                                                                                                                                      |
| **Tabel data**           | Kolom bisa diurutkan, filter di atas, paginasi 20/50/100, baris bisa diklik, aksi di kolom kanan (menu titik tiga). Di HP berubah menjadi daftar kartu.                                                             |
| **Linimasa**             | Untuk riwayat keluhan dan riwayat tagihan.                                                                                                                                                                          |
| **Dialog konfirmasi**    | Untuk aksi yang tidak bisa dibatalkan (batalkan tagihan, akhiri sewa, hapus). Tombol aksi menyebut aksinya: "Akhiri sewa", bukan "Ya".                                                                              |
| **Toast**                | Konfirmasi singkat (3–5 detik) di kanan bawah (desktop) / atas (HP).                                                                                                                                                |
| **Empty state**          | Ilustrasi garis sederhana opsional, kalimat penjelasan, dan satu tombol aksi.                                                                                                                                       |
| **Skeleton**             | Untuk kartu dan tabel saat memuat.                                                                                                                                                                                  |
| **Unggah foto**          | Seret & lepas, pratinjau, urutkan, hapus, progres per file.                                                                                                                                                         |
| **Peta**                 | Leaflet, penanda berisi harga mulai ("1,4 jt"), penanda aktif berwarna Charcoal, klaster angka.                                                                                                                     |

## 5. Tata letak aplikasi (dashboard)

Mengacu pada referensi gaya _SaasCa_: sidebar kiri terang, area kerja Ice Gray, panel putih.

```
┌───────────────┬──────────────────────────────────────────────┐
│ [S] SeaTap    │  [Cari …]                  [🔔]  Bu Sri ▾    │  ← Topbar 64 px
│               ├──────────────────────────────────────────────┤
│ Dashboard     │  Dashboard                 [Semua properti ▾]│
│ Properti      │  Selamat pagi, Bu Sri       [Okt 2026 ▾]     │
│ Kamar         │                                              │
│ Pengajuan  3  │  ┌────────┐┌────────┐┌────────┐┌────────┐    │
│ Penghuni      │  │Kamar   ││Penghuni││Tagihan ││Keluhan │    │
│ Tagihan       │  │terisi  ││aktif   ││pending ││aktif   │    │
│ Pengeluaran   │  │ 26/30  ││  26    ││ 4 · 5,8jt││  2   │    │
│ Keluhan    2  │  └────────┘└────────┘└────────┘└────────┘    │
│ Laporan       │  ┌───────────────────────────┐┌────────────┐ │
│               │  │ Pemasukan vs pengeluaran  ││ Perlu      │ │
│ ───────────── │  │ (grafik batang 6 bulan)   ││ tindakan   │ │
│ Pengaturan    │  └───────────────────────────┘└────────────┘ │
│ Bantuan       │  ┌───────────────────────────────────────────┐│
│               │  │ Tagihan terbaru (tabel)                   ││
│ [Profil]      │  └───────────────────────────────────────────┘│
└───────────────┴──────────────────────────────────────────────┘
   Sidebar 256 px (bisa diciutkan menjadi 72 px)
```

- Sidebar: latar `bg` (`#FAFAFA`), item aktif berlatar `surface-muted` dengan teks Charcoal tebal, angka badge untuk pengajuan baru dan keluhan menunggu.
- Topbar: pencarian global (penghuni, kamar, nomor tagihan), notifikasi, menu akun.
- Area kerja: latar `bg-app` (`#EFF1F2`), panel `surface` (`#FFFFFF`) dengan radius 16 px.
- Header halaman: judul (H1), satu kalimat keterangan, lalu filter/aksi di kanan.
- **HP (≤ 768 px):** sidebar menjadi drawer dari tombol menu. Untuk **penyewa**, navigasi utama berupa **bottom navigation** 5 item.

## 6. Spesifikasi layar: Pemilik Kos

### 6.1 Dashboard (`/pemilik`)

- **Header:** "Selamat pagi, [nama]" + filter properti + pilihan bulan.
- **Checklist onboarding** (hanya tampil jika belum selesai): Tambah properti · Tambah tipe kamar · Tambah kamar · Tambah penghuni · Aktifkan pembayaran online · Ajukan verifikasi. Progres "3 dari 6 langkah".
- **Baris kartu statistik:**
    1. Kamar: "26 dari 30 terisi" + rincian kecil "3 tersedia · 1 maintenance".
    2. Penghuni aktif: "26".
    3. Tagihan pending: "4 tagihan · Rp5.800.000" + "2 terlambat" (merah) jika ada.
    4. Keluhan aktif: "2" + "1 menunggu".
- **Grafik:** "Pemasukan vs pengeluaran", batang berdampingan 6 bulan (toggle 12 bulan), tooltip berisi pemasukan, pengeluaran, dan laba bersih. Di bawah grafik tampil total bulan terpilih.
- **Perlu tindakan:** daftar maksimal 6 item dengan aksi langsung, contoh:
    - "Rina Putri mengajukan sewa Kamar AC · Kos Melati" → **Tinjau**
    - "Tagihan Kamar 08 terlambat 3 hari · Rp1.450.000" → **Kirim ulang link**
    - "Keluhan: AC bocor · Kamar 12" → **Tanggapi**
    - "Sewa Kamar 05 berakhir 15 Nov" → **Lihat**
- **Tagihan terbaru:** tabel 5 baris (penghuni, kamar, periode, total, status) + tautan "Lihat semua".
- **Empty state** (pemilik baru): "Mulai dengan menambahkan properti pertama Anda." → **Tambah properti**.

### 6.2 Properti (`/pemilik/properti`)

- Daftar kartu properti: foto, nama, tipe, status properti, jumlah kamar per status, okupansi %, tombol **Kelola**.
- **Form properti** dibagi dalam langkah (stepper) untuk pembuatan pertama, dan tab untuk mengedit:
    1. Informasi dasar (nama, tipe putra/putri/campur, deskripsi)
    2. Lokasi (alamat + pin peta yang bisa digeser; keterangan "Alamat lengkap hanya ditampilkan kepada penyewa yang pengajuannya sudah disetujui.")
    3. Fasilitas umum & peraturan
    4. Foto (minimal 3; foto pertama menjadi foto utama)
    5. Pengaturan sewa (deposit, durasi yang diizinkan, tanggal tagihan, masa tenggang, pengingat, tombol WA untuk pencari)
- **Tipe kamar:** tabel dengan nama, ukuran, harga bulanan/tahunan, jumlah kamar per status. Form tipe kamar dalam panel samping (sheet).

### 6.3 Kamar (`/pemilik/kamar`)

- Dua tampilan: **Grid denah** (kotak per kamar dikelompokkan per lantai, berwarna sesuai status, berisi nomor kamar dan nama penghuni) dan **Tabel**.
- Filter: properti, tipe, status, lantai.
- Klik kamar → panel samping: detail kamar, penghuni saat ini, tagihan terakhir, keluhan aktif, aksi (Ubah, Jadikan Maintenance/Tersedia, Tambah penghuni jika kosong, Arsipkan).
- Tombol **Tambah kamar** dengan opsi massal: "Nomor awal 101, jumlah 10, tipe Kamar AC, lantai 1".

### 6.4 Pengajuan sewa (`/pemilik/pengajuan`)

- Tab: Baru · Menunggu pembayaran · Selesai · Lainnya (ditolak/dibatalkan/kedaluwarsa).
- Kartu pengajuan: nama pemohon, jenis kelamin, pekerjaan/instansi, properti & tipe kamar, tanggal mulai, durasi, catatan, waktu tersisa untuk menanggapi.
- **Setujui** → dialog: pilih nomor kamar (hanya yang Tersedia), batas bayar (default 24 jam), rincian tagihan pertama (sewa + deposit) yang bisa disesuaikan → **Setujui & kirim tagihan**.
- **Tolak** → dialog alasan.

### 6.5 Penghuni (`/pemilik/penghuni`)

- Tabel: nama, kamar, properti, mulai sewa, berakhir, tarif, status pembayaran periode berjalan, status penghunian.
- **Tambah penghuni**: form satu halaman (data penghuni, kamar, masa sewa & tarif, deposit, periode tagihan pertama di Seatap). Setelah simpan: toast "Undangan telah dikirim ke 0812-xxxx-6789."
- **Detail penghuni** (halaman): header (nama, kamar, status, tombol WhatsApp), tab **Ringkasan · Tagihan · Keluhan · Histori hunian · Data pribadi**. Aksi: Ubah tarif, Perpanjang, Pindah kamar, Akhiri sewa, Kirim ulang undangan.

### 6.6 Tagihan (`/pemilik/tagihan`)

- Ringkasan di atas tabel: total tagihan bulan ini, sudah lunas, belum lunas, terlambat (nominal & jumlah).
- Filter: properti, periode, status, hanya terlambat. Pencarian: nama/kamar/nomor tagihan.
- Tabel: nomor tagihan, penghuni, kamar, periode, jatuh tempo, total, status (+ penanda Terlambat), aksi.
- **Detail tagihan** (panel samping): rincian item, riwayat percobaan pembayaran (metode, waktu, status), link bayar (salin), aksi: Kirim ulang link, Tandai lunas manual, Batalkan, Ubah (jika Belum dibayar).
- **Buat tagihan** manual: pilih penghuni, tambah item (deskripsi + nominal), jatuh tempo.

### 6.7 Pengeluaran (`/pemilik/pengeluaran`)

- Ringkasan per kategori bulan terpilih (grafik batang horizontal sederhana + total).
- Tabel: tanggal, kategori, keterangan, properti, nominal, nota (ikon jika ada).
- **Tambah pengeluaran**: dialog singkat; kategori sebagai segmented chip. Aksi "Salin dari bulan lalu".

### 6.8 Keluhan (`/pemilik/keluhan`)

- Tampilan **papan** (kolom Menunggu · Diproses · Selesai) dan **daftar**.
- Kartu: judul, kategori, kamar, penghuni, umur keluhan ("2 hari lalu"), jumlah foto.
- Detail: foto (dapat diperbesar), deskripsi, linimasa, form tanggapan + ubah status.

### 6.9 Laporan (`/pemilik/laporan`)

- Pilihan bulan dan properti, tombol **Ekspor Excel**.
- Bagian: Ringkasan (pemasukan, pengeluaran, laba bersih, okupansi; dibandingkan bulan lalu) → Pemasukan per properti & per metode → Pengeluaran per kategori → Okupansi (grafik garis harian + angka akhir bulan) → Status tagihan (tabel jumlah & nominal per status).

### 6.10 Pembayaran & pengaturan

- `/pemilik/pembayaran`: status sub-akun (Belum dibuat · Menunggu verifikasi · Aktif · Bermasalah), langkah yang perlu dilakukan, metode pembayaran aktif, tautan ke dashboard Xendit untuk penarikan dana, catatan biaya transaksi.
- `/pemilik/pengaturan`: profil, keamanan (kata sandi, perangkat), notifikasi, preferensi per properti.

## 7. Spesifikasi layar: Penyewa

Dirancang untuk lebar 360–430 px terlebih dahulu.

### 7.1 Beranda pencari (`/akun`, belum punya penghunian)

- Sapaan + kolom pencarian cepat.
- Kartu **Pengajuan aktif** dengan status dan aksi (contoh: "Disetujui · Bayar sebelum 31 Okt 21.00" → **Bayar Sekarang**).
- **Favorit** (carousel kartu kos).
- **Terakhir dilihat**.

### 7.2 Beranda penghuni (`/akun`)

Urutan dari atas:

1. **Kartu kamar**: nama kos, "Kamar 12 · Kamar AC + KM Dalam", harga sewa "Rp1.450.000/bulan", masa sewa "Sejak 5 Mar 2026 · berjalan".
2. **Kartu tagihan aktif** (paling menonjol): "Tagihan November 2026", total besar, "Jatuh tempo 5 Nov 2026", label status, tombol **Bayar Sekarang** selebar kartu. Jika tidak ada: "Semua tagihan sudah lunas. Tagihan berikutnya terbit 29 Nov 2026."
3. **Status pembayaran** 3 bulan terakhir (deretan label Lunas/terlambat).
4. **Keluhan terbaru** dengan status + tombol **Buat keluhan**.
5. Kontak pemilik (tombol WhatsApp).

### 7.3 Kamar saya (`/akun/kamar`)

Foto kamar, nomor & tipe, harga, fasilitas kamar & umum, tanggal mulai, masa berlaku, durasi pembayaran, deposit, peraturan kos (bisa dibuka-tutup), alamat lengkap + tombol buka di peta.

### 7.4 Tagihan (`/akun/tagihan`)

- Tab: **Perlu dibayar · Lunas · Semua**.
- Kartu tagihan. Detail tagihan: rincian item, jatuh tempo, status, **Bayar Sekarang** (tombol menempel di bawah layar pada HP), riwayat percobaan bayar.
- **Riwayat transaksi** (`/akun/riwayat`): daftar pembayaran berhasil/gagal, tombol **Unduh bukti bayar** (PDF ringan atau halaman siap cetak).

### 7.5 Halaman link bayar (`/bayar/{token}`)

- Tanpa navigasi akun. Logo, "Tagihan untuk Rina", nama kos, kamar, periode, rincian, total besar, jatuh tempo, **Bayar Sekarang**.
- Di bawah: "Metode pembayaran: QRIS, Virtual Account, e-wallet" + logo metode, dan keterangan "Pembayaran diproses oleh Xendit."
- Tautan kecil: "Masuk untuk melihat riwayat tagihan".
- **Halaman selesai**: animasi centang sederhana + "Pembayaran berhasil", nomor tagihan, waktu, metode. Saat menunggu webhook: "Kami sedang mengonfirmasi pembayaran Anda…" dengan indikator.

### 7.6 Keluhan (`/akun/keluhan`)

- Daftar keluhan dengan status. **Buat keluhan** (formulir satu halaman): kategori (chip), judul, deskripsi, foto (ambil dari kamera atau galeri).
- Detail: linimasa status dengan tanggapan pemilik.

### 7.7 Pengajuan (`/akun/pengajuan`) dan formulir Ajukan Sewa

- Formulir di halaman detail kos (sheet dari bawah di HP): tipe kamar terpilih, tanggal mulai (kalender), durasi pembayaran, perkiraan tagihan pertama (sewa + deposit), catatan → **Kirim pengajuan**.
- Setelah kirim: "Pengajuan terkirim. Pemilik akan menanggapi paling lambat [tanggal, jam]."

## 8. Halaman publik

Struktur landing page mengikuti desain yang sudah dibuat. Penyesuaian:

- Navigasi publik: **Cari Kos · Untuk Pemilik · Cara Kerja · Bantuan**, lalu **Masuk** (teks) dan **Daftar** (tombol utama).
- Kartu statistik dan jumlah kos hanya menampilkan **angka nyata** dari database. Jika data belum cukup, gunakan pesan keunggulan (lihat bagian 10).
- Bagian hasil pencarian di landing page menampilkan data asli dari area default (lokasi pengguna jika diizinkan, atau area peluncuran).
- **Halaman hasil pencarian** (`/cari`): desktop = daftar kiri (2 kolom kartu) + peta kanan (sticky); HP = daftar dengan tombol mengambang **Peta** untuk berganti tampilan; filter dalam sheet.
- **Halaman detail kos**: galeri (1 besar + 4 kecil; HP: carousel), info utama + panel harga sticky di kanan (desktop) / bar bawah (HP) berisi "Mulai Rp1.450.000/bulan" dan **Ajukan Sewa**.

## 9. Pedoman penulisan (UX writing)

| Aturan                                     | Contoh                                                                                                               |
| ------------------------------------------ | -------------------------------------------------------------------------------------------------------------------- |
| Semi-formal, memakai **Anda**              | "Tagihan Anda sudah lunas."                                                                                          |
| Kata **kos** (bukan kost/kosan) dalam UI   | "Cari kos dekat kampus"                                                                                              |
| Tombol = kata kerja + objek                | "Bayar Sekarang", "Tambah kamar", "Kirim pengajuan"                                                                  |
| Pesan galat menjelaskan cara memperbaiki   | "Nomor WhatsApp belum valid. Gunakan format 08xxxxxxxxxx."                                                           |
| Hindari menyalahkan pengguna               | "Kode tidak cocok. Silakan periksa kembali."                                                                         |
| Istilah konsisten                          | kata sandi (bukan password), masuk/keluar (bukan login/logout di UI), tagihan (bukan invoice), penghuni, pemilik kos |
| Angka & tanggal sesuai format di 3.3       | "Rp1.450.000 · jatuh tempo 5 Nov 2026"                                                                               |
| Tidak ada klaim yang belum bisa dibuktikan | Hindari "pertama di Indonesia", "40.000+ pengguna" sebelum ada datanya                                               |
| Kalimat pendek                             | Maksimal ±20 kata per kalimat di UI                                                                                  |

### 9.1 Contoh microcopy

| Konteks                         | Teks                                                                                                                                                                            |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Empty state tagihan penghuni    | "Belum ada tagihan. Tagihan berikutnya akan terbit pada 29 Nov 2026."                                                                                                           |
| Empty state keluhan             | "Belum ada keluhan. Jika ada kerusakan di kamar, laporkan di sini agar segera ditangani."                                                                                       |
| Empty state pengajuan (pemilik) | "Belum ada pengajuan sewa. Pastikan properti Anda sudah aktif agar tampil di pencarian."                                                                                        |
| Konfirmasi akhiri sewa          | Judul: "Akhiri sewa Kamar 12?" · Isi: "Penghunian Dimas Pratama berakhir pada 30 Nov 2026. Tagihan setelah tanggal tersebut akan dibatalkan." · Tombol: "Akhiri sewa" / "Batal" |
| Lunas manual                    | "Tandai lunas tanpa pembayaran online? Gunakan ini untuk pembayaran tunai atau transfer langsung. Catatan wajib diisi."                                                         |
| Pembayaran berhasil             | "Pembayaran berhasil. Terima kasih, tagihan November 2026 sudah lunas."                                                                                                         |
| Link bayar tidak berlaku        | "Link pembayaran ini sudah tidak berlaku. Silakan masuk ke akun Anda atau hubungi pemilik kos."                                                                                 |
| OTP terkirim                    | "Kode verifikasi telah dikirim ke WhatsApp 0812-xxxx-6789."                                                                                                                     |
| Pengajuan ditolak (penyewa)     | "Mohon maaf, pengajuan Anda belum dapat disetujui oleh pemilik. Masih banyak kos lain yang tersedia di sekitar lokasi ini."                                                     |

## 10. Revisi teks pada desain yang sudah dibuat

### 10.1 Landing page

| Bagian                   | Teks saat ini                                                               | Usulan                                                                                                                                                                                       | Alasan                                                                                                                                 |
| ------------------------ | --------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| Hero (judul)             | Temukan Kost Impian Anda Hari Ini                                           | **Temukan Kos Impian Anda**                                                                                                                                                                  | Konsisten memakai "kos"; lebih ringkas                                                                                                 |
| Navigasi kanan           | Daftar Kos                                                                  | **Daftar** (dan tambahkan **Masuk** di sebelahnya)                                                                                                                                           | "Daftar Kos" bisa dibaca sebagai "mendaftarkan kos"                                                                                    |
| Hasil pencarian          | 54 Dari hasil pencarian mu                                                  | **54 kos ditemukan di sekitar Anda**                                                                                                                                                         | Tata bahasa dan konsisten memakai "Anda"                                                                                               |
| Chip filter              | Ekslusif                                                                    | **Eksklusif**                                                                                                                                                                                | Ejaan baku                                                                                                                             |
| Tombol di bawah grid     | Lihat Semua 1.400+ Kos Terverifikasi                                        | **Lihat semua kos**                                                                                                                                                                          | Hindari angka sebelum datanya nyata; tampilkan angka asli dari database jika sudah ada                                                 |
| Judul area               | Cari Dekat Kampus atau Sentra Bisnis                                        | **Cari kos dekat kampus atau kawasan kantor**                                                                                                                                                | Lebih umum dipakai pencari kos                                                                                                         |
| Judul bagian penghuni    | Pengalaman Kos Tanpa Drama Pembayaran Manual                                | **Bayar kos tanpa repot transfer manual**                                                                                                                                                    | Lebih jelas dan semi-formal                                                                                                            |
| Bukti sosial (avatar)    | 40.000+ Mahasiswa & Pekerja …                                               | **Hapus sampai ada data nyata**; ganti dengan "Bayar lewat QRIS, Virtual Account, atau e-wallet"                                                                                             | Klaim yang belum terbukti merusak kepercayaan                                                                                          |
| Langkah 3                | Check-in & Bayar Bulanan Online                                             | **Tempati kamar & bayar sewa online**                                                                                                                                                        | Bahasa Indonesia, lebih jelas                                                                                                          |
| Pita pemilik — tombol    | Daftarkan Kos Gratis Sekarang                                               | **Daftarkan kos gratis**                                                                                                                                                                     | Lebih ringkas                                                                                                                          |
| Fitur pemilik            | Pengingat Tagihan WA                                                        | **Pengingat tagihan via WhatsApp**                                                                                                                                                           | Hindari singkatan                                                                                                                      |
| Fitur pemilik            | Pembukuan Real-time                                                         | **Pembukuan otomatis**                                                                                                                                                                       | Istilah Indonesia                                                                                                                      |
| Fitur pemilik            | Eksposur Kampus                                                             | **Tampil di pencarian sekitar kampus**                                                                                                                                                       | Lebih konkret                                                                                                                          |
| FAQ: keamanan pembayaran | (jawaban menyebut dana ditampung di rekening escrow Seatap sampai check-in) | **"Ya. Pembayaran diproses oleh Xendit, mitra payment gateway resmi, dan diteruskan langsung ke akun pemilik kos. Seatap tidak menyimpan data kartu, rekening, atau e-wallet Anda."**        | Sesuai alur dana yang disepakati (Seatap tidak menampung dana). Pastikan penyebutan izin mitra sesuai status resminya saat peluncuran. |
| FAQ: ketersediaan kamar  | Bagaimana cara Seatap memastikan kamar benar-benar kosong?                  | Tetap. Jawaban: **"Status kamar diambil langsung dari sistem pengelolaan yang dipakai pemilik kos. Saat kamar terisi atau dipesan, kamar tersebut otomatis tidak tampil sebagai tersedia."** | Menjelaskan keunggulan utama                                                                                                           |
| Footer (deskripsi)       | Platform ekosistem hunian kos modern terintegrasi pertama di Indonesia …    | **"Seatap membantu Anda mencari, menyewa, dan mengelola kos dalam satu tempat."**                                                                                                            | Klaim "pertama" sulit dibuktikan                                                                                                       |

### 10.2 Halaman Masuk

| Teks saat ini                                              | Usulan                                                           | Alasan                                                                 |
| ---------------------------------------------------------- | ---------------------------------------------------------------- | ---------------------------------------------------------------------- |
| Masuk Akun Seatap                                          | **Masuk ke Seatap**                                              | Lebih natural                                                          |
| Pilih peran Anda untuk mulai menjelajah atau mengelola kos | **Masuk untuk melihat tagihan, kamar, atau dashboard kos Anda.** | Halaman masuk tidak memiliki pilihan peran; peran ditentukan oleh akun |
| Label kolom: Nama Lengkap                                  | **Email atau nomor WhatsApp**                                    | Login memakai email/nomor, bukan nama                                  |
| Placeholder: cth: Rizky Ramadhan                           | **nama@email.com atau 08123456789**                              | Mengikuti kolom yang benar                                             |
| Lupa password?                                             | **Lupa kata sandi?**                                             | Konsisten dengan label "Kata Sandi"                                    |
| Belum punya akun? Daftar disini                            | **Belum punya akun? Daftar di sini**                             | "di sini" ditulis terpisah                                             |
| (tidak ada)                                                | Tambahkan tombol **Masuk dengan Google** di bawah pemisah "atau" | Konsisten dengan halaman daftar                                        |

### 10.3 Halaman Buat Akun

| Teks saat ini                                              | Usulan                                                                                                                                         | Alasan                                      |
| ---------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------- |
| Pilih peran Anda untuk mulai menjelajah atau mengelola kos | **Pilih peran Anda untuk mulai mencari atau mengelola kos.**                                                                                   | "Mencari" lebih sesuai dengan "Pencari Kos" |
| Harus terdiri dari minimal 8 karakter.                     | **Minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.**                                                                     | Ringkas dan sesuai aturan validasi          |
| Atau daftar dengan                                         | Tetap                                                                                                                                          |                                             |
| Teks panel kiri (sama untuk pemilik dan pencari)           | Saat tab **Pemilik Kos** dipilih, ganti menjadi: **"Kelola kamar, tagihan, dan pemasukan kos dalam satu dashboard."**                          | Pesan sesuai peran yang dipilih             |
| (tidak ada)                                                | Tambahkan catatan kecil di bawah tab: "Penghuni yang ditambahkan oleh pemilik kos tidak perlu mendaftar. Gunakan link undangan dari WhatsApp." | Mencegah penghuni membuat akun ganda        |

## 11. Responsif

| Breakpoint | Lebar        | Perilaku utama                                                                                    |
| ---------- | ------------ | ------------------------------------------------------------------------------------------------- |
| `sm`       | < 640 px     | Satu kolom, bottom nav (penyewa), tabel → kartu, sheet dari bawah, tombol utama menempel di bawah |
| `md`       | 640–1023 px  | Dua kolom kartu, sidebar sebagai drawer                                                           |
| `lg`       | 1024–1279 px | Sidebar tetap 256 px, pencarian daftar + peta                                                     |
| `xl`       | ≥ 1280 px    | Lebar maksimal konten publik 1280 px                                                              |

Target sentuh minimal **44 × 44 px**.

## 12. Aksesibilitas

- Kontras teks ≥ 4,5:1 (teks besar ≥ 3:1). Gunakan token di bagian 3.2.
- Semua elemen interaktif bisa dijangkau keyboard dengan urutan logis dan cincin fokus yang jelas.
- Label formulir terhubung ke input; galat diumumkan ke pembaca layar (`aria-live`).
- Foto kos memiliki teks alternatif ("Kamar AC dengan kasur single dan lemari, Kos Melati").
- Grafik memiliki ringkasan teks dan tabel data alternatif.
- Hormati `prefers-reduced-motion`.

## 13. Gerak dan animasi

- Durasi 150–250 ms, easing `cubic-bezier(0.2, 0, 0, 1)`.
- Hanya `transform` dan `opacity`.
- Dipakai untuk: membuka sheet/dialog, perpindahan tab, umpan balik tombol, munculnya toast, dan centang pembayaran berhasil.
- Tidak ada animasi yang menunda tampilnya data penting (tagihan, status).

## 14. Daftar layar yang perlu didesain

| No  | Layar                                                                                 | Desktop | HP  | Prioritas |
| --- | ------------------------------------------------------------------------------------- | :-----: | :-: | --------- |
| 1   | Landing page (revisi teks)                                                            | ✓ sudah |  ✓  | P0        |
| 2   | Masuk, Buat akun (revisi teks), Verifikasi OTP, Lupa kata sandi, Undangan             |    ✓    |  ✓  | P0        |
| 3   | Hasil pencarian + filter + peta                                                       |    ✓    |  ✓  | P0        |
| 4   | Detail kos + sheet Ajukan Sewa                                                        |    ✓    |  ✓  | P0        |
| 5   | Link bayar + halaman selesai                                                          |    ✓    |  ✓  | P0        |
| 6   | Beranda pencari, Pengajuan, Favorit                                                   |    ✓    |  ✓  | P0        |
| 7   | Beranda penghuni, Kamar saya, Tagihan, Detail tagihan, Riwayat, Keluhan, Buat keluhan |    ✓    |  ✓  | P0        |
| 8   | Dashboard pemilik + onboarding                                                        |    ✓    |  ✓  | P0        |
| 9   | Properti (daftar, stepper, tipe kamar)                                                |    ✓    |  ✓  | P0        |
| 10  | Kamar (grid denah, tabel, panel samping, tambah massal)                               |    ✓    |  ✓  | P0        |
| 11  | Pengajuan sewa (daftar, dialog setujui/tolak)                                         |    ✓    |  ✓  | P0        |
| 12  | Penghuni (daftar, tambah, detail, akhiri/pindah)                                      |    ✓    |  ✓  | P0        |
| 13  | Tagihan (daftar, detail, buat manual, lunas manual)                                   |    ✓    |  ✓  | P0        |
| 14  | Pengeluaran                                                                           |    ✓    |  ✓  | P0        |
| 15  | Keluhan (papan, detail)                                                               |    ✓    |  ✓  | P0        |
| 16  | Laporan                                                                               |    ✓    |  –  | P0        |
| 17  | Pembayaran (sub-akun) & Pengaturan                                                    |    ✓    |  ✓  | P0        |
| 18  | Halaman galat 404/500, halaman offline PWA                                            |    ✓    |  ✓  | P1        |
| 19  | Email transaksional (tagihan, bukti bayar, undangan)                                  |    ✓    |  –  | P1        |
