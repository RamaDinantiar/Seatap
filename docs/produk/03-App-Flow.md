# 03 · App Flow Seatap

|                 |                                                                                    |
| --------------- | ---------------------------------------------------------------------------------- |
| Versi           | 1.0                                                                                |
| Tanggal         | 30 Oktober 2026                                                                    |
| Dokumen terkait | [PRD](./01-PRD.md) · [TRD](./02-TRD.md) · [UI/UX Brief](./04-UIUX-Design-Brief.md) |

Dokumen ini menjelaskan peta halaman, alur pengguna per role, dan diagram status. Semua diagram memakai Mermaid dan bisa dilihat langsung di GitHub, GitLab, Notion, atau VS Code (dengan ekstensi Mermaid).

---

## 1. Peta situs

```mermaid
flowchart TB
  subgraph Publik
    L["/ Landing page"]
    C["/cari Hasil pencarian<br/>(daftar + peta)"]
    D["/kos/{slug} Detail kos"]
    A["/area/{slug} Kos sekitar area/kampus"]
    UP["/untuk-pemilik"]
    CK["/cara-kerja"]
    BT["/bantuan (FAQ)"]
    LG["/syarat-ketentuan · /kebijakan-privasi"]
  end
  subgraph Autentikasi
    M["/masuk"]
    R["/daftar"]
    V["/verifikasi (OTP/email)"]
    F["/lupa-kata-sandi"]
    U["/undangan/{token}"]
  end
  subgraph Bayar["Tanpa login"]
    PB["/bayar/{token}"]
    PS["/bayar/{token}/selesai"]
  end
  subgraph Penyewa["/akun (Penyewa)"]
    AB["Beranda"]
    AF["Favorit"]
    AP["Pengajuan sewa"]
    AK["Kamar saya*"]
    AT["Tagihan*"]
    AR["Riwayat transaksi*"]
    AL["Keluhan*"]
    APR["Profil & keamanan"]
  end
  subgraph Pemilik["/pemilik (Pemilik Kos)"]
    OD["Dashboard"]
    OP["Properti & tipe kamar"]
    OK["Kamar"]
    OA["Pengajuan sewa"]
    OH["Penghuni"]
    OT["Tagihan"]
    OE["Pengeluaran"]
    OL["Keluhan"]
    OR["Laporan"]
    OB["Pembayaran (sub-akun)"]
    OS["Pengaturan"]
  end
  subgraph Admin["/admin (Admin Platform)"]
    XV["Verifikasi properti"]
    XP["Pemilik & sub-akun"]
    XM["Master data"]
    XW["Log webhook"]
  end
  L --> C --> D
  L --> A --> D
  L --> UP --> R
  D -- Ajukan sewa --> M
  M --> AB
  M --> OD
  R --> V
```

\* Menu bertanda bintang hanya muncul jika penyewa memiliki penghunian aktif atau akan datang (status **penghuni**). Riwayat penghunian lama tetap bisa dibuka dari Profil.

### 1.1 Navigasi per role

| Role               | Menu utama (sidebar desktop / bottom nav HP)                                                                 |
| ------------------ | ------------------------------------------------------------------------------------------------------------ |
| Penyewa (pencari)  | Beranda · Cari Kos · Favorit · Pengajuan · Profil                                                            |
| Penyewa (penghuni) | Beranda · Tagihan · Keluhan · Kamar · Profil (Cari Kos dan Favorit pindah ke menu Lainnya)                   |
| Pemilik            | Dashboard · Properti · Kamar · Pengajuan · Penghuni · Tagihan · Pengeluaran · Keluhan · Laporan · Pengaturan |

## 2. Autentikasi

### 2.1 Daftar

```mermaid
flowchart TD
  S([Buka /daftar]) --> P{Pilih peran}
  P -->|Pencari Kos| F1[Isi nama, email/WA, kata sandi]
  P -->|Pemilik Kos| F1
  P -->|Daftar dengan Google| G[OAuth Google]
  F1 --> VAL{Valid?}
  VAL -->|Tidak| E1[Tampilkan galat per kolom] --> F1
  VAL -->|Ya| T{Email atau WA?}
  T -->|WA| OTP[Kirim OTP WhatsApp] --> IN[Masukkan kode 6 digit]
  T -->|Email| EM[Kirim link verifikasi] --> CL[Klik link di email]
  IN --> OK{Kode benar & belum kedaluwarsa?}
  OK -->|Tidak| E2[Coba lagi / kirim ulang setelah 60 detik] --> IN
  OK -->|Ya| DONE
  CL --> DONE
  G --> GP{Peran pemilik?}
  GP -->|Ya| WAV[Wajib verifikasi nomor WA] --> OTP
  GP -->|Tidak| DONE
  DONE([Akun terverifikasi]) --> RD{Peran}
  RD -->|Pencari| RA["/akun atau halaman asal"]
  RD -->|Pemilik| RO["/pemilik (checklist onboarding)"]
```

### 2.2 Masuk

```mermaid
flowchart TD
  S([Buka /masuk]) --> F[Email/WA + kata sandi<br/>atau Masuk dengan Google]
  F --> C{Benar?}
  C -->|Tidak| L{Gagal ≥ 5 kali<br/>dalam 15 menit?}
  L -->|Ya| B[Tahan 15 menit]
  L -->|Tidak| E[Galat umum:<br/>'Email/nomor atau kata sandi salah'] --> F
  C -->|Ya| T{Jenis akun}
  T -->|Pemilik, perangkat baru| O[OTP WhatsApp] --> R
  T -->|Admin| TF[Kode 2FA] --> R
  T -->|Penyewa| R
  R{Ada URL tujuan?} -->|Ya| I["/Kembali ke halaman asal"]
  R -->|Tidak| H{Jenis akun}
  H -->|Penyewa| AK["/akun"]
  H -->|Pemilik| PM["/pemilik"]
  H -->|Admin| AD["/admin"]
```

### 2.3 Undangan penghuni (ditambahkan pemilik)

```mermaid
sequenceDiagram
  actor O as Pemilik
  participant S as Seatap
  actor T as Penghuni
  O->>S: Tambah penghuni (nama, WA, kamar, tanggal, tarif)
  S->>S: Cari akun dengan nomor WA
  alt Akun penyewa sudah ada
    S->>S: Tautkan penghunian ke akun tersebut
    S-->>T: WA: "Anda ditambahkan sebagai penghuni Kamar 12"
  else Belum ada
    S->>S: Buat akun status 'diundang' + token undangan 7 hari
    S-->>T: WA template undangan_penghuni (link /undangan/{token})
    T->>S: Buka link
    S-->>T: Halaman: nama kos, kamar, tombol Aktifkan
    T->>S: Verifikasi OTP WA
    T->>S: Buat kata sandi / sambungkan Google
    S->>S: Akun → aktif
    S-->>T: Redirect ke /akun (Beranda Penghuni)
  end
```

## 3. Alur pencari kos: dari pencarian hingga menjadi penghuni

```mermaid
flowchart TD
  A([Landing page]) --> B[Isi pencarian:<br/>lokasi, tipe, harga]
  B --> C["/cari: daftar + peta"]
  C --> C1[Atur filter / geser peta]
  C1 --> C
  C --> D["/kos/slug: detail"]
  D --> D1{Ingin bertanya?}
  D1 -->|Ya, WA aktif| WA[Tanya via WhatsApp]
  D --> E[Pilih tipe kamar → Ajukan Sewa]
  E --> F{Sudah login?}
  F -->|Tidak| G["/masuk atau /daftar"] --> E
  F -->|Ya| H{Profil & verifikasi lengkap?}
  H -->|Tidak| H1[Lengkapi profil:<br/>jenis kelamin, pekerjaan,<br/>kontak darurat] --> I
  H -->|Ya| I[Isi tanggal mulai, durasi, catatan]
  I --> J{Lolos aturan?<br/>jenis kelamin, batas pengajuan}
  J -->|Tidak| J1[Pesan penjelasan]
  J -->|Ya| K([Pengajuan: Diajukan])
  K --> L{Tanggapan pemilik<br/>≤ 72 jam}
  L -->|Ditolak| M([Ditolak + alasan]) --> C
  L -->|Tidak ditanggapi| N([Kedaluwarsa]) --> C
  L -->|Disetujui + nomor kamar| O[Kamar → Dipesan<br/>Tagihan pertama terbit<br/>Link bayar dikirim]
  O --> P{Dibayar sebelum<br/>batas waktu?}
  P -->|Tidak| Q([Tagihan & pengajuan kedaluwarsa<br/>Kamar → Tersedia]) --> C
  P -->|Ya| R([Penghunian dibuat<br/>Kamar → Terisi])
  R --> S{Tanggal mulai}
  S -->|Hari ini| T([Penghunian aktif])
  S -->|Nanti| U([Penghunian akan datang]) -->|Tanggal mulai tiba| T
  T --> V["/akun: Beranda Penghuni"]
```

## 4. Alur penghuni

### 4.1 Membayar tagihan

```mermaid
flowchart TD
  N1([WA: Tagihan terbit / pengingat]) --> L[Buka link /bayar/token]
  N2([Buka aplikasi]) --> AB["/akun Beranda"] --> KT[Kartu tagihan aktif]
  L --> PG[Halaman tagihan ringkas:<br/>kos, kamar, periode, rincian, total]
  KT --> PG2[Detail tagihan]
  PG --> BS[Bayar Sekarang]
  PG2 --> BS
  BS --> X{Ada pembayaran pending<br/>yang masih berlaku?}
  X -->|Ya| CO[Buka checkout yang sama]
  X -->|Tidak| NEW[Buat invoice Xendit baru] --> CO
  CO --> MT[Pilih QRIS / VA / e-wallet]
  MT --> PAY{Hasil}
  PAY -->|Berhasil| W[Halaman 'Menunggu konfirmasi'] --> WH{Webhook diterima?}
  WH -->|Ya| OK([Tagihan Lunas<br/>Bukti bayar + WA])
  WH -->|Belum setelah 2 menit| WT[Pesan: 'Pembayaran sedang diproses.<br/>Kami kirim WhatsApp saat sudah dikonfirmasi.']
  PAY -->|Gagal| GF([Tagihan Gagal<br/>Tombol Coba Lagi]) --> BS
  PAY -->|Ditinggal hingga kedaluwarsa| KD([Tagihan Kedaluwarsa<br/>Tombol Bayar Lagi]) --> BS
```

### 4.2 Membuat keluhan

```mermaid
flowchart LR
  A["/akun/keluhan"] --> B[Buat keluhan]
  B --> C[Judul, kategori, deskripsi, foto ≤ 3]
  C --> D([Menunggu])
  D -->|Pemilik menanggapi| E([Diproses])
  D -->|Penghuni membatalkan| X([Dibatalkan])
  E -->|Pemilik menyelesaikan| F([Selesai])
  F --> G[Penghuni melihat linimasa & tanggapan]
```

## 5. Alur pemilik kos

### 5.1 Onboarding pemilik

```mermaid
flowchart TD
  A([Daftar sebagai Pemilik]) --> B[Verifikasi WA]
  B --> C[Onboarding langkah 1:<br/>Tambah properti]
  C --> D[Langkah 2:<br/>Tipe kamar + harga]
  D --> E["Langkah 3:<br/>Tambah kamar (massal)"]
  E --> F["Langkah 4:<br/>Tambah penghuni lama<br/>(opsional, bisa dilewati)"]
  F --> G["Langkah 5:<br/>Aktifkan pembayaran online<br/>(sub-akun Xendit)"]
  G --> H{Sub-akun aktif?}
  H -->|Belum| H1[Pemilik tetap bisa memakai<br/>manajemen + lunas manual]
  H -->|Ya| I[Ajukan verifikasi properti]
  H1 -.->|Setelah aktif| I
  I --> J{Admin meninjau}
  J -->|Disetujui| K([Properti aktif & tampil di pencarian])
  J -->|Ditolak + alasan| L[Perbaiki data] --> I
```

Checklist onboarding tampil di dashboard sampai semua langkah selesai.

### 5.2 Siklus tagihan bulanan

```mermaid
sequenceDiagram
  participant SCH as Scheduler
  participant S as Seatap
  actor T as Penghuni
  actor O as Pemilik
  Note over SCH: 7 hari sebelum awal periode, 00.30
  SCH->>S: GenerateUpcomingInvoices
  S->>S: Buat tagihan (unik per penghunian + periode)
  S-->>T: WA tagihan_terbit + link bayar
  Note over SCH: H-3, H-1, H0 pukul 09.00
  SCH->>S: SendInvoiceReminders
  S-->>T: WA pengingat_tagihan (jika belum lunas)
  alt Penghuni membayar
    T->>S: Bayar via link
    S-->>T: WA pembayaran_berhasil
    S-->>O: Notifikasi pembayaran masuk
  else Lewat jatuh tempo
    S->>S: Tandai Terlambat
    S-->>T: WA tagihan_terlambat (H+1, H+3)
    S-->>O: Masuk daftar 'Perlu tindakan'
    O->>S: Kirim ulang link / hubungi / tandai lunas manual
  end
```

### 5.3 Mengakhiri sewa dan pindah kamar

```mermaid
flowchart TD
  A[Detail penghuni] --> B{Aksi}
  B -->|Akhiri sewa| C[Pilih tanggal berakhir + alasan]
  C --> D[Batalkan tagihan belum lunas<br/>untuk periode setelah tanggal berakhir]
  D --> E[Catat status deposit:<br/>dikembalikan / dipotong / ditahan]
  E --> F([Pada tanggal berakhir:<br/>penghunian Berakhir, kamar Tersedia])
  B -->|Pindah kamar| G["Pilih kamar tujuan (Tersedia) + tanggal"]
  G --> H[Akhiri penghunian lama pada tanggal tersebut]
  H --> I[Buat penghunian baru, tautkan ke yang lama]
  I --> J([Kamar lama Tersedia, kamar baru Terisi])
  B -->|Perpanjang / ubah tanggal berakhir| K[Simpan tanggal baru] --> L([Tagihan berikutnya mengikuti])
```

## 6. Diagram status

### 6.1 Status kamar

```mermaid
stateDiagram-v2
  [*] --> Tersedia
  Tersedia --> Dipesan: Pengajuan disetujui
  Dipesan --> Tersedia: Tagihan pertama kedaluwarsa / pengajuan dibatalkan
  Dipesan --> Terisi: Tagihan pertama lunas
  Tersedia --> Terisi: Pemilik menambahkan penghuni manual
  Terisi --> Tersedia: Penghunian berakhir
  Tersedia --> Maintenance: Pemilik (kamar kosong)
  Maintenance --> Tersedia: Pemilik
```

Aturan: hanya transisi _Tersedia ↔ Maintenance_ yang bisa dilakukan manual oleh pemilik. Transisi lain dilakukan sistem.

### 6.2 Status pengajuan sewa

```mermaid
stateDiagram-v2
  [*] --> Diajukan
  Diajukan --> Disetujui: Pemilik menyetujui + memilih kamar
  Diajukan --> Ditolak: Pemilik menolak
  Diajukan --> Dibatalkan: Penyewa membatalkan
  Diajukan --> Kedaluwarsa: Tidak ditanggapi 72 jam
  Disetujui --> Selesai: Tagihan pertama lunas (penghunian dibuat)
  Disetujui --> Kedaluwarsa: Batas bayar terlewati
  Disetujui --> Dibatalkan: Penyewa membatalkan sebelum bayar
  Ditolak --> [*]
  Dibatalkan --> [*]
  Kedaluwarsa --> [*]
  Selesai --> [*]
```

### 6.3 Status tagihan

```mermaid
stateDiagram-v2
  [*] --> BelumDibayar: Tagihan terbit
  BelumDibayar --> Pending: Penghuni memulai pembayaran
  Pending --> Lunas: Webhook PAID terverifikasi
  Pending --> Gagal: Pembayaran ditolak
  Pending --> Kedaluwarsa: Invoice Xendit kedaluwarsa
  Gagal --> Pending: Bayar ulang
  Kedaluwarsa --> Pending: Bayar ulang (tagihan rutin)
  BelumDibayar --> Lunas: Lunas manual oleh pemilik
  Gagal --> Lunas: Lunas manual
  Kedaluwarsa --> Lunas: Lunas manual (tagihan rutin)
  BelumDibayar --> Dibatalkan: Pemilik / sewa berakhir
  Gagal --> Dibatalkan
  Kedaluwarsa --> Dibatalkan
  Lunas --> [*]
  Dibatalkan --> [*]
```

Catatan:

- `BelumDibayar` = **Belum dibayar**. Penanda **Terlambat** muncul jika lewat jatuh tempo dan status bukan Lunas/Dibatalkan.
- Tagihan pertama dari pengajuan yang **Kedaluwarsa** bersifat final dan tidak bisa dibayar ulang.
- Tagihan berstatus **Pending** tidak bisa diubah atau dibatalkan sampai pembayaran aktif berakhir.

### 6.4 Status pembayaran (satu percobaan)

```mermaid
stateDiagram-v2
  [*] --> Pending: Invoice Xendit dibuat
  Pending --> Berhasil: PAID / SETTLED
  Pending --> Gagal: FAILED
  Pending --> Kedaluwarsa: EXPIRED
  Pending --> PerluDitinjau: Nominal tidak cocok
  PerluDitinjau --> Berhasil: Admin memverifikasi
  PerluDitinjau --> Gagal: Admin menolak
```

### 6.5 Status penghunian

```mermaid
stateDiagram-v2
  [*] --> AkanDatang: Tagihan pertama lunas (mulai di masa depan)
  [*] --> Aktif: Mulai hari ini / penghuni manual
  AkanDatang --> Aktif: Tanggal mulai tiba
  AkanDatang --> Berakhir: Dibatalkan sebelum mulai
  Aktif --> Berakhir: Tanggal berakhir / pindah kamar
  Berakhir --> [*]
```

### 6.6 Status keluhan

```mermaid
stateDiagram-v2
  [*] --> Menunggu
  Menunggu --> Diproses: Pemilik menanggapi
  Menunggu --> Dibatalkan: Penghuni membatalkan
  Diproses --> Selesai: Pemilik menyelesaikan
  Menunggu --> Selesai: Pemilik langsung menyelesaikan
  Selesai --> [*]
  Dibatalkan --> [*]
```

### 6.7 Status properti

```mermaid
stateDiagram-v2
  [*] --> Draf
  Draf --> MenungguVerifikasi: Pemilik mengajukan (data lengkap + sub-akun aktif)
  MenungguVerifikasi --> Aktif: Admin menyetujui
  MenungguVerifikasi --> Ditolak: Admin menolak + alasan
  Ditolak --> MenungguVerifikasi: Pemilik memperbaiki
  Aktif --> Nonaktif: Pemilik menonaktifkan / Admin menangguhkan
  Nonaktif --> Aktif: Pemilik mengaktifkan kembali
```

## 7. Kondisi khusus dan penanganannya

| Kondisi                                                 | Perilaku sistem                                                                                                                                                            |
| ------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Dua pencari mengajukan kamar terakhir di tipe yang sama | Keduanya bisa mengajukan. Saat pemilik menyetujui yang pertama dan kamar habis, pengajuan lain menampilkan peringatan "Tidak ada kamar tersedia" dan hanya bisa ditolak.   |
| Penghuni membayar tepat saat invoice kedaluwarsa        | Webhook PAID tetap diproses jika Xendit mengonfirmasi pembayaran. Tagihan menjadi Lunas walaupun ada event EXPIRED.                                                        |
| Tagihan pertama lunas setelah kamar dibebaskan          | Tidak bisa terjadi untuk invoice kedaluwarsa (Xendit menolak pembayaran). Jika terjadi karena anomali, pembayaran ditandai _Perlu ditinjau_ dan admin menghubungi pemilik. |
| Pemilik mengubah harga tipe kamar                       | Hanya berlaku untuk penghunian baru. Tarif penghunian berjalan diubah lewat detail penghuni.                                                                               |
| Penghuni berganti nomor WhatsApp                        | Ubah di Profil dengan OTP ke nomor baru. Link bayar lama tetap berlaku.                                                                                                    |
| Tanggal tagihan 31 pada bulan 30 hari                   | Tagihan terbit untuk tanggal terakhir bulan tersebut.                                                                                                                      |
| Sub-akun Xendit pemilik dinonaktifkan                   | Tombol Bayar Sekarang diganti pesan "Pembayaran online sementara tidak tersedia. Silakan hubungi pemilik kos." Pemilik mendapat notifikasi.                                |
| Link bayar dibuka setelah lunas                         | Halaman menampilkan "Tagihan ini sudah lunas pada [tanggal]" tanpa rincian pribadi.                                                                                        |
| Penghunian diakhiri saat tagihan pending                | Pemilik diminta menunggu atau membatalkan invoice di Xendit lebih dulu. Sistem menolak pengakhiran sampai pembayaran pending berakhir.                                     |
