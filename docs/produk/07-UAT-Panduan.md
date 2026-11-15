# 07 · Panduan UAT (Uji Penerimaan Pengguna) Seatap

> Dokumen ini dipakai saat pemilik kos pilot dan calon penyewa mencoba Seatap **sendiri di staging, tanpa dipandu developer** (Implementation Plan bagian 6, lapisan _Manual_).
> Tujuannya bukan mencari bug teknis (itu sudah dicakup tes otomatis), tetapi memastikan orang sungguhan bisa menyelesaikan pekerjaannya, memahami bahasanya, dan merasa yakin dengan uangnya.

---

## 1. Sebelum UAT dimulai (tugas tim)

**Lingkungan staging**

- [ ] Staging terpasang di domain sendiri (mis. `staging.seatap.id`) dengan HTTPS.
- [ ] Database staging **kosong dari data demo**, hanya berisi data area/kampus. Setiap peserta membuat akunnya sendiri.
- [ ] Cron `* * * * * php artisan schedule:run` dan _queue worker_ (antrean `payments` dan `default`) berjalan.
- [ ] Xendit **sandbox** terpasang (`XENDIT_SECRET_KEY`, `XENDIT_CALLBACK_TOKEN`), webhook staging terdaftar di dashboard Xendit. Kalau belum siap, gateway simulasi dipakai dan peserta diberi tahu.
- [ ] Email staging diarahkan ke kotak surat uji (mis. Mailpit) agar tidak terkirim ke orang lain.
- [ ] `APP_ENV=staging`, `APP_DEBUG=false`, dan login cepat akun demo **tidak** aktif.

**Peserta**

- 3–5 pemilik kos pilot, idealnya campuran: satu yang terbiasa aplikasi, satu yang masih mencatat di buku.
- 3–5 calon penyewa (mahasiswa/pekerja), minimal dua memakai HP Android kelas menengah dan satu iPhone.
- Satu pengamat per sesi untuk mencatat. **Pengamat tidak boleh membantu**, kecuali peserta benar-benar buntu lebih dari 3 menit; catat titik buntunya.

**Yang perlu disampaikan ke peserta**

- Ini versi uji coba; data dan uang tidak sungguhan (saldo sandbox).
- Silakan berpikir keras sambil mencoba ("saya cari tombol bayar… kok tidak ada ya").
- Tidak ada jawaban salah; kalau bingung, itu kesalahan aplikasinya.

**Fitur yang belum tersedia di versi ini** (beri tahu peserta agar tidak dianggap rusak)

- Masuk dengan Google, verifikasi OTP WhatsApp, dan pengiriman pesan WhatsApp otomatis.
- Unggah foto properti, foto keluhan, dan lampiran nota pengeluaran.
- Menambah penghuni lama secara manual (penghuni baru masuk lewat pengajuan sewa) dan pindah kamar.
- Ekspor laporan ke Excel.
- Pembayaran memakai sandbox Xendit (atau halaman simulasi bila sandbox belum terpasang).

---

## 2. Kartu tugas pemilik kos

Berikan satu kartu per tugas. Peserta mengerjakan di HP atau laptop miliknya sendiri.

| #   | Tugas (dibacakan apa adanya)                                                                | Berhasil bila                                                                              |
| --- | ------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| P1  | "Daftar sebagai pemilik kos memakai email atau nomor WhatsApp Anda."                        | Masuk ke dashboard tanpa bantuan.                                                          |
| P2  | "Daftarkan kos Anda: nama, alamat, titik di peta, fasilitas, dan satu tipe kamar."          | Properti tersimpan dengan alamat dan pin peta yang benar.                                  |
| P3  | "Tambahkan kamar sesuai jumlah kamar sebenarnya, lalu tandai satu kamar sedang diperbaiki." | Jumlah kamar dan status Maintenance tampil benar di denah.                                 |
| P4  | "Seorang calon penyewa mengajukan sewa. Tinjau dan setujui."                                | Pemilik menemukan pengajuan, memilih kamar, dan paham bahwa tagihan pertama terkirim.      |
| P5  | "Penghuni Anda bayar tunai minggu lalu. Catat bahwa tagihannya sudah lunas."                | Tagihan berubah Lunas dengan catatan.                                                      |
| P6  | "Catat pengeluaran listrik bulan ini."                                                      | Pengeluaran tampil dan laba bersih di laporan berubah.                                     |
| P7  | "Ada keluhan masuk. Tanggapi dan ubah statusnya menjadi diproses."                          | Status keluhan berubah dan tanggapan tersimpan.                                            |
| P8  | "Lihat berapa pemasukan bersih Anda bulan lalu."                                            | Pemilik bisa menyebut angkanya dari halaman Laporan.                                       |
| P9  | "Salah satu penghuni pindah akhir bulan ini. Akhiri sewanya."                               | Sewa berakhir pada tanggal yang dipilih; tagihan setelahnya batal; kamar kembali tersedia. |

## 3. Kartu tugas calon penyewa / penghuni

| #   | Tugas                                                                             | Berhasil bila                                                                                |
| --- | --------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| T1  | "Cari kos putri/putra di sekitar kampus Anda dengan budget di bawah Rp1.200.000." | Menemukan kos yang cocok memakai pencarian/filter/peta.                                      |
| T2  | "Bandingkan dua kos, lalu simpan yang Anda suka."                                 | Memakai detail kos dan tombol favorit.                                                       |
| T3  | "Ajukan sewa mulai minggu depan."                                                 | Pengajuan terkirim; peserta paham harus menunggu persetujuan.                                |
| T4  | "Pengajuan Anda disetujui. Bayar tagihan pertamanya."                             | Pembayaran selesai; peserta yakin uangnya sudah diterima (melihat status Lunas/bukti bayar). |
| T5  | "Sekarang Anda penghuni. Lihat kapan tagihan berikutnya dan berapa nominalnya."   | Peserta menyebut tanggal dan nominal yang benar.                                             |
| T6  | "Lampu kamar mandi mati. Laporkan ke pemilik."                                    | Keluhan terkirim dan peserta tahu cara memantau statusnya.                                   |
| T7  | "Buka link bayar dari pesan pemilik tanpa masuk akun, lalu bayar."                | Pembayaran via link berhasil tanpa login.                                                    |
| T8  | "Anda lupa kata sandi. Masuk kembali."                                            | Peserta berhasil mengatur ulang kata sandi lewat email.                                      |

## 4. Lembar catatan temuan

Pengamat mengisi satu baris per temuan. Template spreadsheet:

| Kolom            | Isi                                                                                                                                                  |
| ---------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| Sesi / peserta   | mis. "Pemilik 2 · Bu Ani · Android Samsung A15"                                                                                                      |
| Tugas            | mis. P4                                                                                                                                              |
| Hasil            | Berhasil / Berhasil dengan kesulitan / Gagal                                                                                                         |
| Waktu            | menit sampai selesai                                                                                                                                 |
| Apa yang terjadi | kutip kata-kata peserta bila bisa                                                                                                                    |
| Tingkat          | **Kritis** (tidak bisa menyelesaikan tugas inti atau salah uang) · **Mayor** (bisa, tapi sangat bingung/butuh bantuan) · **Minor** (kosmetik/bahasa) |
| Tangkapan layar  | tautan                                                                                                                                               |

Di akhir sesi tanyakan tiga hal:

1. "Dari 1–5, seberapa yakin Anda memakai ini untuk kos/sewa sungguhan?"
2. "Bagian mana yang paling membingungkan?"
3. "Apa yang membuat Anda mau (atau tidak mau) pindah dari cara sekarang?"

## 5. Kriteria lulus UAT

UAT dinyatakan lulus dan siap peluncuran bila:

- [ ] Tidak ada temuan **Kritis** yang terbuka.
- [ ] Setiap tugas inti (P2, P4, P5, P8, T1, T3, T4, T6) diselesaikan tanpa bantuan oleh **minimal 4 dari 5** peserta.
- [ ] Rata-rata skor keyakinan ≥ 4 dari 5.
- [ ] Semua temuan **Mayor** sudah diperbaiki atau punya keputusan tertulis (perbaiki sebelum/sesudah rilis).
- [ ] Teks dan istilah diperiksa ulang bersama peserta (lihat UI/UX Brief bagian 10).
- [ ] Fitur P0 yang belum tersedia di bagian 1 sudah dibuat dan diuji ulang dengan kartu tugas tambahan.

## 6. Setelah UAT

- Gabungkan semua lembar catatan, kelompokkan temuan yang sama, urutkan dari Kritis.
- Perbaikan Kritis/Mayor diuji ulang oleh peserta yang menemukannya bila memungkinkan.
- Centang butir "Semua P0 di PRD selesai dan lolos UAT" di Implementation Plan bagian 7.
