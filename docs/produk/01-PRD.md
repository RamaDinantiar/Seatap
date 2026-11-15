# 01 · Product Requirements Document (PRD) Seatap

|                 |                                                                                                                                                                                              |
| --------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Versi           | 1.0                                                                                                                                                                                          |
| Tanggal         | 30 Oktober 2026                                                                                                                                                                              |
| Status          | Draf untuk MVP                                                                                                                                                                               |
| Dokumen terkait | [TRD](./02-TRD.md) · [App Flow](./03-App-Flow.md) · [UI/UX Brief](./04-UIUX-Design-Brief.md) · [Backend Schema](./05-Backend-Schema.md) · [Implementation Plan](./06-Implementation-Plan.md) |

---

## 1. Ringkasan

Seatap adalah platform kos dengan dua sisi:

1. **Sisi publik dan penyewa.** Pengunjung mencari kos berdasarkan lokasi, harga, tipe, dan fasilitas. Status kamar yang tampil diambil langsung dari data pemilik. Setelah pengajuan sewa disetujui dan tagihan pertama dibayar, pencari kos menjadi **penghuni**. Penghuni bisa melihat info kamar, membayar tagihan secara online, dan melaporkan keluhan.
2. **Sisi pemilik kos.** Dashboard untuk mengelola properti, kamar, penghuni, tagihan, pengeluaran, dan laporan keuangan.

Kedua sisi memakai data yang sama. Karena itu Seatap bisa menjanjikan hal yang sulit dipenuhi situs listing biasa: **kamar yang tampil tersedia memang benar-benar kosong.**

## 2. Latar belakang dan masalah

| Pihak       | Masalah saat ini                                                                                                                                           |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pencari kos | Iklan kos sering tidak diperbarui; kamar yang diincar ternyata sudah terisi. Harus survei satu per satu dan menghubungi banyak pemilik.                    |
| Penghuni    | Membayar dengan transfer manual lalu mengirim bukti via chat. Tidak ada riwayat pembayaran yang rapi. Keluhan kerusakan tidak jelas kapan ditangani.       |
| Pemilik kos | Mencatat kamar, penghuni, dan pembayaran di buku atau spreadsheet. Harus mengingatkan penghuni satu per satu. Sulit mengetahui pemasukan bersih per bulan. |

## 3. Tujuan dan non-tujuan

### 3.1 Tujuan MVP

1. Pemilik kos dapat mengelola seluruh operasional kosnya (kamar, penghuni, tagihan, pengeluaran, laporan) tanpa spreadsheet.
2. Penghuni dapat membayar sewa secara online lewat QRIS, Virtual Account, atau e-wallet **tanpa mengirim bukti transfer**, dan status tagihan berubah otomatis.
3. Pencari kos dapat menemukan kos dengan ketersediaan kamar yang akurat, lalu mengajukan sewa secara online.
4. Keluhan penghuni tercatat dan dapat dilacak statusnya sampai selesai.

### 3.2 Non-tujuan MVP

- Chat di dalam aplikasi (MVP memakai tombol WhatsApp ke pemilik).
- Ulasan dan rating kos.
- Aplikasi native Android/iOS (MVP memakai web responsif + PWA).
- Paket langganan berbayar untuk pemilik.
- Satu kamar dihuni lebih dari satu penyewa dengan tagihan terpisah.
- Pengembalian deposit secara otomatis lewat sistem (MVP: dicatat manual).
- Sewa harian atau mingguan.
- Integrasi meteran listrik/air.

## 4. Persona

### 4.1 Rina, pencari kos dan calon penghuni

- Mahasiswi baru, 18 tahun, akan kuliah di Depok. Memakai HP Android kelas menengah.
- Ingin kos putri dekat kampus, di bawah Rp1,5 juta per bulan, dengan kamar mandi dalam.
- Khawatir: tertipu iklan, kamar ternyata sudah penuh, atau uang muka tidak jelas.

### 4.2 Dimas, penghuni

- Karyawan, 26 tahun, sudah 8 bulan ngekos di Jakarta Selatan.
- Hanya membuka Seatap untuk membayar sewa dan melaporkan kerusakan. Tidak mau repot login setiap bulan.

### 4.3 Bu Sri, pemilik kos

- 52 tahun, memiliki 2 properti dengan total 30 kamar. Dibantu anaknya untuk urusan digital.
- Ingin tahu kamar mana yang kosong, siapa yang belum bayar, dan berapa pemasukan bersih bulan ini.
- Lebih nyaman dengan WhatsApp; aplikasi harus sederhana dan bisa dibuka di laptop maupun HP.

### 4.4 Admin Platform (internal Seatap)

- Memverifikasi pemilik kos dan properti sebelum tampil di pencarian, serta menangani laporan masalah.

## 5. Role dan hak akses

| Kemampuan                                                          | Pengunjung | Penyewa (pencari) | Penyewa (penghuni) |     Pemilik Kos      | Admin Platform |
| ------------------------------------------------------------------ | :--------: | :---------------: | :----------------: | :------------------: | :------------: |
| Mencari dan melihat detail kos                                     |     ✓      |         ✓         |         ✓          |          ✓           |       ✓        |
| Menyimpan kos favorit                                              |            |         ✓         |         ✓          |                      |                |
| Mengajukan sewa                                                    |            |         ✓         |         ✓          |                      |                |
| Membayar tagihan lewat link bayar                                  |     ✓*     |         ✓         |         ✓          |                      |                |
| Melihat info kamar, tagihan, riwayat                               |            |                   |         ✓          |                      |                |
| Membuat dan melacak keluhan                                        |            |                   |         ✓          |                      |                |
| Mengelola properti, kamar, penghuni, tagihan, pengeluaran, laporan |            |                   |                    | ✓ (miliknya sendiri) |                |
| Verifikasi pemilik dan properti, moderasi                          |            |                   |                    |                      |       ✓        |

\* Siapa pun yang memegang link bayar yang masih berlaku dapat membayar tagihan tersebut. Halamannya hanya menampilkan data minimum (lihat 8.6).

Catatan:

- **Penyewa** dan **penghuni** adalah satu jenis akun. Seseorang disebut penghuni selama memiliki penghunian yang aktif atau akan datang.
- Satu akun hanya memiliki satu jenis: penyewa, pemilik, atau admin. Pemilik yang juga ngekos di tempat lain memakai akun terpisah.
- Penghuni tidak perlu mendaftar sendiri jika ditambahkan oleh pemilik. Akun dibuat otomatis dan penghuni menerima undangan lewat WhatsApp.

## 6. Cakupan MVP

| Modul                                 | Fitur                                                                                                                                | Prioritas |
| ------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ | --------- |
| **Akun**                              | Daftar (penyewa/pemilik), masuk dengan kata sandi atau Google, verifikasi WhatsApp/email, lupa kata sandi, undangan penghuni, profil | P0        |
| **Publik**                            | Landing page, pencarian (daftar + peta), detail kos, area/kampus populer, halaman untuk pemilik, FAQ                                 | P0        |
| **Pengajuan sewa**                    | Ajukan sewa, persetujuan/penolakan pemilik, pembayaran tagihan pertama, konversi menjadi penghuni                                    | P0        |
| **Pemilik: Dashboard**                | Ringkasan kamar, penghuni, tagihan pending, keluhan aktif, grafik pemasukan                                                          | P0        |
| **Pemilik: Properti & Kamar**         | CRUD properti, tipe kamar, kamar, tarif, fasilitas, foto, status unit                                                                | P0        |
| **Pemilik: Penghuni**                 | CRUD penghuni, penempatan kamar, tanggal sewa, histori hunian, akhiri sewa, pindah kamar                                             | P0        |
| **Pemilik: Tagihan**                  | Tagihan bulanan otomatis dan manual, nominal dan rincian, jatuh tempo, pemantauan status, kirim ulang link bayar                     | P0        |
| **Pembayaran**                        | QRIS, Virtual Account, e-wallet via Xendit, link bayar tanpa login, webhook, bukti bayar otomatis                                    | P0        |
| **Pemilik: Pengeluaran**              | Catat biaya operasional per kategori, lampiran nota                                                                                  | P0        |
| **Pemilik: Laporan**                  | Rekap bulanan pemasukan, pengeluaran per kategori, okupansi, status tagihan, ekspor Excel                                            | P0        |
| **Pemilik: Keluhan**                  | Daftar keluhan, ubah status, beri tanggapan                                                                                          | P0        |
| **Penghuni: Beranda**                 | Info kamar, harga sewa, status pembayaran, tagihan aktif, status keluhan                                                             | P0        |
| **Penghuni: Kamar, Tagihan, Keluhan** | Detail kamar dan masa sewa, daftar tagihan, Bayar Sekarang, riwayat transaksi, buat dan lacak keluhan                                | P0        |
| **Notifikasi**                        | WhatsApp, email, dan notifikasi di dalam aplikasi untuk tagihan, pembayaran, pengajuan, keluhan                                      | P0        |
| **Admin Platform**                    | Verifikasi pemilik dan properti, kelola fasilitas dan area, lihat log pembayaran                                                     | P1        |
| **PWA**                               | Bisa dipasang di layar utama HP                                                                                                      | P1        |
| **Laporan PDF**                       | Ekspor laporan bulanan ke PDF                                                                                                        | P2        |
| **Denda keterlambatan**               | Denda otomatis setelah masa tenggang                                                                                                 | P2        |

P0 = wajib ada saat peluncuran · P1 = sebaiknya ada saat peluncuran · P2 = setelah peluncuran.

## 7. User story dan kriteria penerimaan

Format: **Sebagai [role], saya ingin [kebutuhan], agar [manfaat].** Kriteria penerimaan (KP) harus terpenuhi sebelum fitur dianggap selesai.

### 7.1 Akun dan autentikasi

**AUTH-01 · Daftar akun**
Sebagai pengunjung, saya ingin membuat akun sebagai Pencari Kos atau Pemilik Kos agar dapat memakai fitur sesuai kebutuhan saya.

- KP1: Formulir berisi pilihan peran, nama lengkap, email atau nomor WhatsApp, kata sandi, dan konfirmasi kata sandi.
- KP2: Kata sandi minimal 8 karakter (maksimal 72) dan wajib berisi huruf besar, huruf kecil, angka, dan simbol. Pendaftaran baru wajib verifikasi kode OTP ke email atau WhatsApp sebelum akun bisa dipakai masuk.
- KP3: Jika memakai nomor WhatsApp, pengguna menerima OTP 6 digit yang berlaku 5 menit. Jika memakai email, pengguna menerima link verifikasi yang berlaku 24 jam.
- KP4: Akun belum terverifikasi masih bisa menjelajah, tetapi tidak bisa mengajukan sewa (penyewa) atau mempublikasikan properti (pemilik).
- KP5: Email dan nomor WhatsApp harus unik. Pesan galat tidak boleh membocorkan apakah sebuah akun sudah terdaftar; gunakan "Jika data ini belum terdaftar, kode verifikasi akan dikirim."
- KP6: Daftar dengan Google langsung terverifikasi untuk email. Pemilik tetap wajib memverifikasi nomor WhatsApp.

**AUTH-02 · Masuk**
Sebagai pengguna, saya ingin masuk dengan email/nomor WhatsApp dan kata sandi, atau dengan Google.

- KP1: Setelah masuk, pengguna diarahkan sesuai jenis akun: pemilik ke `/pemilik`, penyewa ke `/akun`, admin ke `/admin`. Jika pengguna datang dari halaman tertentu (contoh: tombol Ajukan Sewa), ia dikembalikan ke halaman tersebut.
- KP2: Opsi "Ingat saya di perangkat ini" menjaga sesi selama 90 hari. Tanpa opsi ini, sesi berakhir saat browser ditutup.
- KP3: Setelah 5 kali gagal dalam 15 menit, percobaan masuk dari akun dan IP tersebut ditahan selama 15 menit.
- KP4: Pemilik kos yang masuk dari perangkat baru wajib memasukkan OTP WhatsApp.

**AUTH-03 · Lupa kata sandi**

- KP1: Pengguna memasukkan email atau nomor WhatsApp, lalu menerima link reset (email) atau OTP (WhatsApp).
- KP2: Setelah kata sandi diganti, semua sesi lain di perangkat lain diakhiri.

**AUTH-04 · Undangan penghuni**
Sebagai penghuni yang ditambahkan oleh pemilik, saya ingin mengaktifkan akun tanpa mengisi formulir pendaftaran.

- KP1: Saat pemilik menambahkan penghuni dengan nomor WhatsApp, sistem membuat akun berstatus _diundang_ dan mengirim link undangan yang berlaku 7 hari.
- KP2: Link undangan membuka halaman berisi nama kos dan nomor kamar. Penghuni cukup memverifikasi OTP lalu membuat kata sandi atau menyambungkan Google.
- KP3: Jika nomor tersebut sudah memiliki akun penyewa, penghunian langsung ditautkan ke akun tersebut dan penghuni menerima notifikasi.
- KP4: Pemilik dapat mengirim ulang undangan.

### 7.2 Publik: pencarian dan detail kos

**PUB-01 · Cari kos**
Sebagai pencari kos, saya ingin mencari kos berdasarkan lokasi, tipe, harga, dan fasilitas.

- KP1: Kolom lokasi menerima nama area, kampus, kantor, atau alamat, dengan saran otomatis dari data area Seatap dan layanan geocoding.
- KP2: Filter: tipe (Semua/Putra/Putri/Campur), rentang harga per bulan, durasi sewa (bulanan/tahunan), fasilitas kamar, fasilitas umum, dan jarak maksimum dari titik lokasi (1, 2, 5, 10 km).
- KP3: Urutan: Paling relevan, Harga termurah, Harga termahal, Terdekat, Terbaru.
- KP4: Hasil ditampilkan sebagai daftar kartu dan peta yang tersinkron. Menggeser peta memunculkan tombol "Cari di area ini".
- KP5: **Hanya properti berstatus aktif dengan minimal satu kamar tersedia** yang tampil secara default. Opsi "Tampilkan juga yang penuh" bisa dinyalakan.
- KP6: Hasil pencarian tampil dalam waktu kurang dari 1 detik (p95) untuk 10.000 properti.
- KP7: Filter tersimpan di URL agar hasil pencarian bisa dibagikan.

**PUB-02 · Kartu kos**

- KP1: Kartu berisi foto utama, label tipe, nama kos, area, jarak ke titik pencarian, hingga 4 fasilitas utama, harga mulai per bulan, dan label sisa kamar (contoh: "3 kamar tersedia").
- KP2: Jika sisa kamar 1–2, label berubah menjadi "Sisa 1 kamar".
- KP3: Tombol favorit. Jika belum login, pengguna diminta masuk lalu dikembalikan ke posisi semula.

**PUB-03 · Detail kos**

- KP1: Berisi galeri foto, nama, tipe, alamat (disamarkan hingga tingkat jalan/kelurahan sebelum pengajuan disetujui), peta lokasi perkiraan, deskripsi, peraturan kos, fasilitas umum, daftar tipe kamar (harga bulanan dan tahunan, fasilitas, ukuran, foto, jumlah tersedia), deposit, dan info pemilik (nama depan, lama bergabung, status terverifikasi).
- KP2: Tombol **Ajukan Sewa** di setiap tipe kamar yang masih tersedia.
- KP3: Tombol **Tanya via WhatsApp** tampil hanya jika pemilik mengaktifkannya; pesan awal sudah terisi otomatis dengan nama kos dan tipe kamar.
- KP4: Halaman memiliki metadata SEO (judul, deskripsi, gambar Open Graph) dan data terstruktur.

**PUB-04 · Area dan kampus populer**

- KP1: Halaman area (contoh: `/area/sekitar-ui-depok`) menampilkan kos dalam radius bawaan 3 km dari titik area.
- KP2: Jumlah kos yang ditampilkan di kartu area adalah jumlah nyata properti aktif dengan kamar tersedia.

### 7.3 Pengajuan sewa

**SEWA-01 · Ajukan sewa**
Sebagai pencari kos, saya ingin mengajukan sewa untuk tipe kamar tertentu.

- KP1: Hanya untuk akun penyewa yang sudah terverifikasi. Jika belum lengkap, pengguna diminta melengkapi profil: nama sesuai identitas, jenis kelamin, pekerjaan/status (mahasiswa/pekerja/lainnya), dan kontak darurat.
- KP2: Formulir berisi tanggal mulai sewa (minimal besok, maksimal 60 hari ke depan), durasi pembayaran (1, 3, 6, atau 12 bulan sesuai yang diizinkan properti), dan catatan untuk pemilik.
- KP3: Sistem menolak pengajuan jika jenis kelamin tidak sesuai tipe kos (putra/putri), dengan pesan yang sopan.
- KP4: Satu penyewa hanya boleh memiliki satu pengajuan aktif per properti, dan maksimal 3 pengajuan aktif secara bersamaan.
- KP5: Pemilik menerima notifikasi WhatsApp dan di dalam aplikasi.

**SEWA-02 · Tanggapi pengajuan**
Sebagai pemilik, saya ingin menyetujui atau menolak pengajuan.

- KP1: Pemilik melihat profil singkat pemohon, tipe kamar, tanggal mulai, dan durasi.
- KP2: Saat menyetujui, pemilik **wajib memilih nomor kamar** dari kamar yang tersedia pada tipe tersebut. Kamar tersebut berubah menjadi **Dipesan**.
- KP3: Sistem membuat **tagihan pertama** (sewa sesuai durasi + deposit jika ada) dengan batas bayar 24 jam (bisa diatur pemilik, 6–72 jam), lalu mengirim link bayar ke pemohon.
- KP4: Saat menolak, pemilik memilih alasan (Kamar sudah tidak tersedia, Tidak sesuai kriteria, Lainnya) dan bisa menambahkan catatan.
- KP5: Pengajuan yang tidak ditanggapi dalam 3 × 24 jam otomatis kedaluwarsa, dan pemohon diberi tahu.

**SEWA-03 · Bayar tagihan pertama**

- KP1: Jika tagihan pertama lunas sebelum batas bayar, sistem membuat **penghunian** berstatus _akan datang_ (atau _aktif_ jika tanggal mulai adalah hari ini), status kamar menjadi **Terisi**, dan akun penyewa mendapatkan menu penghuni.
- KP2: Jika tidak dibayar sampai batas waktu, tagihan menjadi _kedaluwarsa_, pengajuan menjadi _kedaluwarsa_, dan kamar kembali **Tersedia**.
- KP3: Penyewa dapat membatalkan pengajuan sebelum membayar.
- KP4: Pembatalan setelah membayar diproses di luar sistem antara penghuni dan pemilik. Sistem menyediakan tombol "Akhiri sewa" di sisi pemilik dan pencatatan pengembalian dana secara manual.

### 7.4 Pemilik: Dashboard

**OWN-DASH-01 · Ringkasan**

- KP1: Kartu ringkasan: total kamar, kamar terisi, kamar tersedia, kamar maintenance, total penghuni aktif, tagihan pending (belum dibayar + pending + terlambat) beserta nominalnya, dan keluhan aktif (menunggu + diproses).
- KP2: Grafik batang (Chart.js) **pemasukan vs pengeluaran** 6 atau 12 bulan terakhir. Pemasukan dihitung dari pembayaran berhasil berdasarkan tanggal bayar.
- KP3: Daftar "Perlu tindakan": pengajuan sewa baru, tagihan terlambat, keluhan menunggu, dan masa sewa yang berakhir dalam 30 hari.
- KP4: Filter properti (Semua properti atau satu properti) berlaku untuk seluruh isi dashboard.
- KP5: Setiap kartu bisa diklik dan membuka daftar terkait yang sudah terfilter.

### 7.5 Pemilik: Properti dan Kamar

**OWN-PROP-01 · Kelola properti**

- KP1: Data properti: nama, tipe (putra/putri/campur), alamat lengkap, titik peta (pin), deskripsi, peraturan, fasilitas umum, foto (minimal 3, maksimal 20; JPG/PNG/WebP; maksimal 5 MB per foto), deposit standar, durasi pembayaran yang diizinkan, tanggal jatuh tempo, dan masa tenggang.
- KP2: Status properti: _Draf_ → _Menunggu verifikasi_ → _Aktif_ / _Ditolak_, dan pemilik dapat _Menonaktifkan_ properti aktif. Hanya properti aktif yang tampil di pencarian.
- KP3: Properti hanya bisa diajukan untuk verifikasi jika data wajib lengkap, minimal ada satu tipe kamar, satu kamar, dan **sub-akun pembayaran pemilik sudah aktif**.
- KP4: Perubahan nama, alamat, atau titik peta pada properti aktif memerlukan verifikasi ulang, tetapi properti tetap tampil dengan data lama sampai disetujui.

**OWN-ROOM-01 · Kelola tipe kamar dan kamar**

- KP1: Tipe kamar: nama, ukuran (m²), harga bulanan, harga tahunan (opsional), fasilitas kamar, foto, dan deskripsi.
- KP2: Kamar: nomor (unik dalam satu properti), lantai, tipe kamar, status, harga khusus (opsional, menimpa harga tipe), dan catatan.
- KP3: Status kamar: **Tersedia**, **Dipesan**, **Terisi**, **Maintenance**.
    - _Dipesan_ dan _Terisi_ diatur otomatis oleh sistem berdasarkan pengajuan dan penghunian. Pemilik tidak dapat mengubahnya secara manual.
    - Pemilik dapat mengubah _Tersedia_ ↔ _Maintenance_. Kamar _Terisi_ tidak bisa dijadikan _Maintenance_. Selama ada penghuni, perbaikan dicatat melalui keluhan.
- KP4: Tambah kamar secara massal: contoh nomor 101–110 sekaligus untuk satu tipe.
- KP5: Kamar dengan riwayat penghunian tidak bisa dihapus, hanya diarsipkan.
- KP6: Perubahan harga tipe kamar **tidak mengubah** tarif penghunian yang sudah berjalan. Pemilik dapat mengubah tarif per penghunian dan memilih periode tagihan mulai berlakunya.

### 7.6 Pemilik: Penghuni

**OWN-TEN-01 · Tambah penghuni manual**
Untuk penghuni lama yang sudah tinggal sebelum memakai Seatap.

- KP1: Data: nama, nomor WhatsApp (wajib), email (opsional), jenis kelamin, kamar, tanggal mulai sewa, tarif sewa, durasi pembayaran, deposit (nominal dan status: belum dibayar/sudah dibayar di luar sistem), dan kontak darurat.
- KP2: Tanggal mulai boleh di masa lalu. Sistem **tidak membuat tagihan mundur**. Pemilik memilih periode tagihan pertama yang ditagihkan lewat Seatap.
- KP3: Setelah disimpan, kamar menjadi **Terisi** dan undangan dikirim ke penghuni (lihat AUTH-04).
- KP4: Pemilik dapat mengimpor penghuni dari file Excel/CSV berdasarkan template (P1).

**OWN-TEN-02 · Kelola penghunian**

- KP1: Daftar penghuni dengan filter properti, status (akan datang, aktif, berakhir), dan pencarian nama/nomor kamar.
- KP2: Detail penghuni: profil, kamar, masa sewa, tarif, deposit, tagihan, keluhan, dan **histori hunian** (seluruh penghunian sebelumnya di properti milik pemilik tersebut).
- KP3: **Akhiri sewa**: pemilik memilih tanggal berakhir dan alasan. Tagihan yang belum dibayar untuk periode setelah tanggal berakhir otomatis dibatalkan. Kamar menjadi **Tersedia** pada tanggal berakhir.
- KP4: **Pindah kamar**: sistem mengakhiri penghunian lama dan membuat penghunian baru di kamar tujuan pada tanggal yang sama, dengan histori tetap tersambung.
- KP5: **Perpanjang sewa** atau ubah tanggal berakhir.
- KP6: Data pribadi penghuni hanya bisa dilihat pemilik selama penghunian aktif dan 12 bulan setelah berakhir. Setelah itu hanya nama dan riwayat yang tersisa.

### 7.7 Pemilik: Tagihan

**OWN-INV-01 · Tagihan otomatis**

- KP1: Setiap penghunian aktif memiliki **tanggal tagihan** (default: tanggal mulai sewa; bisa diatur per properti menjadi tanggal tetap 1–28).
- KP2: Sistem membuat tagihan periode berikutnya **7 hari sebelum awal periode**, berisi item sewa sesuai tarif dan durasi pembayaran (1, 3, 6, atau 12 bulan).
- KP3: Jatuh tempo = awal periode + masa tenggang properti (default 0 hari).
- KP4: Tagihan baru langsung dikirim ke penghuni lewat WhatsApp dan email, berisi link bayar.
- KP5: Sistem tidak pernah membuat dua tagihan sewa untuk periode yang sama pada satu penghunian.

**OWN-INV-02 · Tagihan manual**

- KP1: Pemilik dapat membuat tagihan tambahan untuk satu penghuni (contoh: listrik token, perbaikan karena kelalaian) dengan satu atau beberapa item, nominal, dan jatuh tempo.
- KP2: Pemilik dapat mengubah tagihan yang berstatus _Belum dibayar_. Tagihan _Pending_ tidak bisa diubah sampai percobaan pembayaran berakhir.
- KP3: Pemilik dapat **membatalkan** tagihan yang belum lunas dengan alasan.
- KP4: Pemilik dapat menandai **Lunas (dibayar di luar sistem)** untuk pembayaran tunai, dengan catatan wajib. Pembayaran ini dihitung dalam laporan dan diberi label "manual".

**OWN-INV-03 · Pantau status tagihan**

- KP1: Status tagihan:

| Status            | Arti                                                                                                                                         |
| ----------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| **Belum dibayar** | Tagihan terbit, belum ada percobaan pembayaran yang aktif.                                                                                   |
| **Pending**       | Penghuni sudah memilih metode dan sistem menunggu pembayaran diterima (contoh: nomor VA sudah dibuat).                                       |
| **Lunas**         | Pembayaran diterima dan dikonfirmasi payment gateway, atau ditandai lunas manual.                                                            |
| **Gagal**         | Percobaan pembayaran terakhir gagal (contoh: ditolak penyedia e-wallet). Tagihan masih bisa dibayar ulang.                                   |
| **Kedaluwarsa**   | Batas bayar terlewati tanpa pembayaran. Untuk tagihan rutin, link bayar bisa dibuat ulang. Untuk tagihan pertama pengajuan, tagihan ditutup. |
| **Dibatalkan**    | Dibatalkan oleh pemilik atau sistem.                                                                                                         |

- KP2: Penanda **Terlambat** tampil pada tagihan yang melewati jatuh tempo tetapi belum lunas. Ini penanda tambahan, bukan status.
- KP3: Daftar tagihan dapat difilter berdasarkan properti, periode, status, dan penanda terlambat, serta menampilkan total nominal per status.
- KP4: Tombol **Kirim ulang link bayar** maksimal 3 kali per hari per tagihan.

**OWN-INV-04 · Pengingat otomatis**

- KP1: Pengingat WhatsApp dikirim H-3 dan H-1 sebelum jatuh tempo, pada hari jatuh tempo, serta H+1 dan H+3 jika belum lunas. Waktu pengiriman 09.00 WIB (mengikuti zona waktu properti).
- KP2: Pemilik dapat mematikan pengingat per properti.

### 7.8 Pembayaran

**PAY-01 · Bayar sekarang**
Sebagai penghuni, saya ingin membayar tagihan secara online.

- KP1: Tombol **Bayar Sekarang** membuka halaman checkout Xendit dengan pilihan QRIS, Virtual Account (minimal BCA, BNI, BRI, Mandiri, Permata), dan e-wallet (minimal OVO, DANA, ShopeePay, LinkAja) sesuai yang aktif di sub-akun pemilik.
- KP2: Nominal tidak bisa diubah oleh penghuni. Pembayaran sebagian tidak didukung di MVP.
- KP3: Status tagihan hanya berubah berdasarkan **notifikasi (webhook) dari Xendit** yang terverifikasi, bukan dari halaman redirect.
- KP4: Setelah lunas, penghuni dan pemilik menerima notifikasi. Bukti bayar (nomor tagihan, periode, metode, waktu bayar, nominal) dapat dilihat dan diunduh.
- KP5: Jika penghuni menekan Bayar Sekarang lagi saat ada pembayaran pending, sistem membuka pembayaran yang sama, bukan membuat yang baru.

**PAY-02 · Link bayar tanpa login**

- KP1: Setiap tagihan memiliki link bayar unik `seatap.id/bayar/{token}`. Token acak minimal 128 bit dan tidak dapat ditebak.
- KP2: Halaman link bayar hanya menampilkan nama depan penghuni, nama kos, nomor kamar, periode, rincian item, nominal, jatuh tempo, dan tombol Bayar Sekarang.
- KP3: Link tidak berlaku lagi setelah tagihan lunas atau dibatalkan, dan otomatis berakhir 30 hari setelah jatuh tempo. Halaman yang tidak berlaku menampilkan status terakhir tanpa data pribadi.
- KP4: Halaman diberi `noindex` dan dibatasi rate limit.

**PAY-03 · Alur dana**

- KP1: Setiap pemilik memiliki **sub-akun Xendit (xenPlatform)**. Semua pembayaran tagihan dibuat atas nama sub-akun tersebut sehingga dana masuk ke saldo pemilik.
- KP2: Pemilik menyelesaikan verifikasi sub-akun (data diri/usaha dan rekening pencairan) melalui alur onboarding.
- KP3: Biaya transaksi payment gateway **ditanggung pemilik** secara default (dipotong dari dana yang diterima). Lihat Pertanyaan Terbuka Q1.
- KP4: Seatap tidak menyimpan data kartu, nomor rekening lengkap, atau kredensial e-wallet pengguna.

### 7.9 Pemilik: Pengeluaran

**OWN-EXP-01 · Catat pengeluaran**

- KP1: Data: properti, kategori (Listrik, Air, Internet, Maintenance, Kebersihan, Keamanan, Lainnya), tanggal, nominal, keterangan, dan foto nota (opsional).
- KP2: Pengeluaran rutin dapat diduplikasi dari bulan sebelumnya dengan satu klik.
- KP3: Daftar pengeluaran dengan filter properti, kategori, dan rentang tanggal, beserta total.

### 7.10 Pemilik: Laporan

**OWN-REP-01 · Laporan bulanan**

- KP1: Pemilik memilih bulan dan properti.
- KP2: Isi laporan:
    - Pemasukan: total pembayaran berhasil di bulan tersebut, dirinci per metode (online/manual) dan per properti.
    - Pengeluaran: total per kategori.
    - **Laba bersih** = pemasukan − pengeluaran.
    - Okupansi: rata-rata persentase kamar terisi pada bulan tersebut, serta jumlah kamar terisi di akhir bulan.
    - Status tagihan untuk periode bulan tersebut: jumlah dan nominal lunas, belum lunas, terlambat, dibatalkan.
    - Perbandingan dengan bulan sebelumnya.
- KP3: Ekspor ke Excel (.xlsx). Ekspor PDF di fase berikutnya.
- KP4: Angka laporan bulan yang sudah lewat tidak berubah kecuali ada transaksi yang tercatat mundur, dan perubahan seperti itu tercatat di log audit.

### 7.11 Keluhan

**CMP-01 · Buat keluhan (penghuni)**

- KP1: Formulir berisi judul, kategori (Listrik, Air, AC, Internet, Furnitur, Kamar mandi, Kebersihan, Keamanan, Lainnya), deskripsi, dan foto kerusakan (maksimal 3 foto, masing-masing maksimal 5 MB).
- KP2: Keluhan otomatis terhubung ke kamar dan penghunian aktif penghuni.
- KP3: Pemilik menerima notifikasi.

**CMP-02 · Tangani keluhan (pemilik)**

- KP1: Status: **Menunggu** → **Diproses** → **Selesai**. Penghuni dapat **membatalkan** keluhan yang masih _Menunggu_.
- KP2: Setiap perubahan status bisa disertai tanggapan tertulis dan foto. Semua perubahan tampil sebagai linimasa di sisi penghuni dan pemilik.
- KP3: Penghuni menerima notifikasi setiap kali status berubah.
- KP4: Pemilik dapat menandai kamar menjadi _Maintenance_ dari keluhan hanya jika kamar tidak berpenghuni.

### 7.12 Penghuni

**TEN-01 · Beranda penghuni**

- KP1: Menampilkan nama kos dan nomor kamar, harga sewa, masa sewa (mulai–berakhir/sisa hari), status pembayaran periode berjalan, kartu **tagihan aktif** dengan tombol Bayar Sekarang, dan status keluhan terbaru.
- KP2: Jika tidak ada tagihan aktif, tampil "Tidak ada tagihan. Tagihan berikutnya terbit pada [tanggal]."

**TEN-02 · Informasi kamar**

- KP1: Nomor kamar, tipe kamar, harga, fasilitas kamar dan umum, tanggal mulai sewa, masa berlaku (tanggal berakhir atau "Berjalan, diperpanjang otomatis per [durasi]"), deposit, peraturan kos, dan kontak pemilik.

**TEN-03 · Tagihan dan riwayat**

- KP1: Daftar tagihan dengan status, rincian nominal, jatuh tempo, dan tombol Bayar Sekarang untuk tagihan yang belum lunas.
- KP2: Riwayat transaksi: pembayaran berhasil dan gagal beserta metode dan waktu, serta tombol unduh bukti bayar.

**TEN-04 · Pengguna dengan beberapa penghunian**

- KP1: Jika penyewa pernah ngekos di beberapa tempat, riwayat penghunian lama tetap bisa dilihat (hanya baca).

### 7.13 Notifikasi

| Peristiwa                               | Penerima          | WhatsApp | Email | Di aplikasi |
| --------------------------------------- | ----------------- | :------: | :---: | :---------: |
| OTP verifikasi / reset                  | Pengguna          |    ✓     |       |             |
| Undangan penghuni                       | Penghuni          |    ✓     |   ✓   |             |
| Pengajuan sewa baru                     | Pemilik           |    ✓     |       |      ✓      |
| Pengajuan disetujui (berisi link bayar) | Penyewa           |    ✓     |   ✓   |      ✓      |
| Pengajuan ditolak / kedaluwarsa         | Penyewa           |    ✓     |       |      ✓      |
| Tagihan terbit                          | Penghuni          |    ✓     |   ✓   |      ✓      |
| Pengingat tagihan                       | Penghuni          |    ✓     |       |             |
| Pembayaran berhasil                     | Penghuni, Pemilik |    ✓     |   ✓   |      ✓      |
| Keluhan baru                            | Pemilik           |    ✓     |       |      ✓      |
| Status keluhan berubah                  | Penghuni          |    ✓     |       |      ✓      |
| Masa sewa berakhir dalam 30/7 hari      | Pemilik, Penghuni |    ✓     |       |      ✓      |

Pengguna dapat mematikan email. WhatsApp untuk tagihan dan OTP tidak dapat dimatikan, tetapi pengingat bisa dimatikan oleh pemilik per properti.

### 7.14 Admin Platform

- ADM-01: Meninjau properti berstatus _Menunggu verifikasi_: cek foto, alamat, dan kewajaran data, lalu menyetujui atau menolak dengan alasan.
- ADM-02: Melihat status verifikasi sub-akun pemilik.
- ADM-03: Mengelola master data: fasilitas, area/kampus populer.
- ADM-04: Memblokir akun yang melanggar ketentuan.
- ADM-05: Melihat log webhook pembayaran dan mengirim ulang pemrosesan event yang gagal.

## 8. Aturan bisnis penting

1. **Ketersediaan kamar** dihitung dari kamar berstatus _Tersedia_. Jumlah di kartu pencarian = jumlah kamar _Tersedia_ pada tipe/properti tersebut.
2. **Satu kamar, satu penghunian aktif.** Sistem menolak penghunian baru pada kamar yang sudah memiliki penghunian _akan datang_ atau _aktif_ yang tanggalnya tumpang tindih.
3. **Kamar dipesan** saat pengajuan disetujui dan kembali _Tersedia_ jika tagihan pertama kedaluwarsa atau pengajuan dibatalkan.
4. **Nominal uang** disimpan dalam rupiah bulat tanpa desimal.
5. **Zona waktu** mengikuti properti (default Asia/Jakarta). Semua tanggal jatuh tempo dihitung di zona waktu properti.
6. **Periode tagihan** dengan tanggal tagihan 29–31 disesuaikan ke tanggal terakhir bulan yang lebih pendek.
7. **Data pribadi** (nomor identitas, kontak darurat) disimpan terenkripsi dan hanya bisa dilihat pemilik kos terkait dan pemiliknya sendiri. Lihat TRD bagian Keamanan.
8. **Pemasukan** di laporan diakui pada tanggal pembayaran berhasil, bukan tanggal tagihan.
9. Pemilik hanya dapat melihat dan mengubah data milik propertinya sendiri. Tidak ada data yang bocor antarpemilik.

## 9. Metrik keberhasilan

| Metrik                                                                | Target 3 bulan setelah peluncuran |
| --------------------------------------------------------------------- | --------------------------------- |
| Pemilik aktif (minimal 1 tagihan lunas per bulan)                     | 50 pemilik                        |
| Kamar terdaftar                                                       | 1.000 kamar                       |
| Persentase tagihan dibayar online melalui Seatap                      | ≥ 70%                             |
| Persentase tagihan lunas sebelum atau pada jatuh tempo                | ≥ 80%                             |
| Waktu median dari tagihan terbit hingga lunas                         | ≤ 3 hari                          |
| Konversi pengajuan sewa → penghuni                                    | ≥ 30%                             |
| Waktu median penanganan keluhan (Menunggu → Selesai)                  | ≤ 3 hari                          |
| Retensi pemilik bulan ke-3                                            | ≥ 70%                             |
| Galat pencatatan pembayaran (lunas di gateway tetapi tidak di Seatap) | 0                                 |

## 10. Monetisasi

- **MVP: gratis** untuk pemilik dan penyewa. Biaya transaksi payment gateway ditanggung sesuai keputusan Q1.
- **Fase berikutnya:** paket langganan bulanan berdasarkan jumlah kamar (contoh: Gratis hingga 5 kamar, Basic, Pro). Fitur premium: laporan PDF, denda otomatis, beberapa akun staf, prioritas di pencarian.
- Opsi tambahan yang sudah dimungkinkan secara teknis: biaya platform kecil per transaksi melalui _split rule_ Xendit.
- Skema database sudah menyiapkan tabel paket dan langganan agar penerapannya tidak memerlukan migrasi besar.

## 11. Asumsi

1. Pemilik kos bersedia membuat sub-akun Xendit dan melengkapi verifikasinya.
2. Mayoritas penyewa memakai HP; minimal 80% kunjungan dari perangkat seluler.
3. Peluncuran dimulai di satu kota/area (rekomendasi: sekitar kampus besar di Depok atau Yogyakarta) untuk memastikan kepadatan listing.
4. WhatsApp adalah kanal komunikasi utama pemilik dan penghuni.

## 12. Risiko

| Risiko                             | Dampak                                        | Mitigasi                                                                            |
| ---------------------------------- | --------------------------------------------- | ----------------------------------------------------------------------------------- |
| Listing sedikit saat peluncuran    | Pencari tidak menemukan kos dan tidak kembali | Fokus satu area, rekrut pemilik lebih dulu, jangan tampilkan angka yang belum nyata |
| Pemilik enggan verifikasi sub-akun | Pembayaran online tidak bisa dipakai          | Pendampingan onboarding, tandai lunas manual sebagai jalan sementara                |
| Template WhatsApp ditolak Meta     | OTP dan pengingat tidak terkirim              | Ajukan template sejak sprint pertama, siapkan email dan SMS sebagai cadangan        |
| Selisih status pembayaran          | Kepercayaan hilang                            | Webhook idempoten, rekonsiliasi harian otomatis dengan API Xendit                   |
| Kebocoran data pribadi             | Pelanggaran UU PDP                            | Enkripsi, kontrol akses ketat, log audit, minimisasi data                           |
| Iklan kos palsu                    | Pencari tertipu                               | Verifikasi properti oleh admin, pemilik terverifikasi KYC                           |

## 13. Pertanyaan terbuka

| No  | Pertanyaan                                                                                                                                                                                                   | Default sementara                                             |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------- |
| Q1  | Siapa yang menanggung biaya transaksi payment gateway?                                                                                                                                                       | Pemilik                                                       |
| Q2  | Apakah pemilik kos perorangan (tanpa badan usaha) dapat membuat sub-akun Xendit dengan proses verifikasi yang ringan? Perlu dikonfirmasi dengan Xendit, termasuk tanggung jawab hukum atas dana di sub-akun. | Diasumsikan bisa                                              |
| Q3  | Apakah Seatap perlu menyimpan foto KTP penghuni?                                                                                                                                                             | Tidak di MVP (minimisasi data)                                |
| Q4  | Kota/area peluncuran pertama                                                                                                                                                                                 | Belum ditentukan                                              |
| Q5  | Penyedia WhatsApp Business API (BSP)                                                                                                                                                                         | Belum ditentukan                                              |
| Q6  | Apakah pemilik butuh akun staf (penjaga kos) di MVP?                                                                                                                                                         | Tidak, fase berikutnya                                        |
| Q7  | Kebijakan pengembalian dana jika penghuni batal setelah membayar tagihan pertama                                                                                                                             | Diatur oleh pemilik di peraturan kos; diproses di luar sistem |
