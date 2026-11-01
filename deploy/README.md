# Deploy Seatap

Panduan langkah demi langkah (bahasa awam, dengan penjelasan) ada di **Buku Panduan Seatap, Bab 19 "Deploy ke server"**.
Folder ini berisi berkas yang dipakai di panduan tersebut.

| Berkas                             | Dipasang di server                                        | Fungsi                                                                                                         |
| ---------------------------------- | --------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| `scripts/provision.sh`             | dijalankan sekali sebagai root                            | Menyiapkan Ubuntu 24.04: PHP 8.4, Nginx, PostgreSQL 17, Node 22, Composer, Supervisor, firewall, user `deploy` |
| `.env.production.example`          | `/var/www/seatap/shared/.env`                             | Template konfigurasi produksi (baris `[WAJIB]` harus diisi)                                                    |
| `scripts/deploy.sh`                | dijalankan setiap rilis (manual atau GitHub Actions)      | Deploy tanpa downtime + health check + rollback otomatis                                                       |
| `scripts/rollback.sh`              | saat darurat                                              | Kembali ke rilis sebelumnya dalam hitungan detik                                                               |
| `nginx/seatap.conf`                | `/etc/nginx/sites-available/seatap`                       | Situs HTTPS di belakang Cloudflare, cache aset, batas unggahan                                                 |
| `nginx/cloudflare-realip.conf`     | `/etc/nginx/conf.d/`                                      | IP asli pengunjung (untuk batas percobaan login & log)                                                         |
| `scripts/update-cloudflare-ips.sh` | bulanan                                                   | Memperbarui daftar IP Cloudflare                                                                               |
| `php/99-seatap.ini`                | `/etc/php/8.4/fpm/conf.d/` dan `/etc/php/8.4/cli/conf.d/` | Batas unggahan, OPcache, zona waktu                                                                            |
| `php/fpm-pool-seatap.conf`         | `/etc/php/8.4/fpm/pool.d/seatap.conf`                     | Pool PHP-FPM sebagai user `deploy`                                                                             |
| `supervisor/seatap.conf`           | `/etc/supervisor/conf.d/`                                 | Worker antrean (2 proses) + server SSR, dinyalakan ulang otomatis                                              |
| `cron/seatap`                      | `/etc/cron.d/seatap`                                      | Penjadwal Laravel tiap menit                                                                                   |
| `../.github/workflows/deploy.yml`  | GitHub                                                    | `main` → staging otomatis; tag `v*` → produksi setelah disetujui                                               |

## Struktur di server

```
/var/www/seatap/
├── current -> releases/20261101083000   ← yang dilayani Nginx, worker, SSR, cron
├── releases/                             ← 5 rilis terakhir (rollback)
└── shared/
    ├── .env
    └── storage/                          ← log, sesi, unggahan lokal, cadangan lokal
```

## Sudah diuji di laptop (1 Nov 2026)

- Seluruh tes (120) lolos di **PostgreSQL 17**, dan CI kini menjalankan tes di PostgreSQL.
- `deploy.sh` dijalankan penuh dalam mode produksi (PostgreSQL, `--no-dev`, build SSR): deploy sukses, **rollback otomatis** saat health check gagal, `rollback.sh` manual, `.env`/storage bersama antarrilis.
- Data awal produksi (`db:seed --force`) hanya mengisi fasilitas, area, dan admin; data demo tidak ikut.
- Cadangan PostgreSQL terenkripsi AES-256 bisa dibuka kembali dengan kata sandinya.
- `nginx -t` lolos.

**Belum diuji:** `provision.sh` di VPS sungguhan (hanya diperiksa sintaksnya). Jalankan di server baru dan perhatikan keluarannya.

## Perintah yang sering dipakai (sebagai user `deploy`)

```bash
cd /var/www/seatap/current
php artisan about                      # ringkasan konfigurasi yang aktif
tail -f storage/logs/laravel-*.log     # log aplikasi
sudo supervisorctl status              # worker & SSR (perlu akses root)
php artisan queue:failed               # job gagal; kirim ulang: php artisan queue:retry all
php artisan backup:list                # daftar cadangan
php artisan down --secret="kata-rahasia"   # mode perawatan; buka: https://seatap.id/kata-rahasia
php artisan up
```

Setelah mengubah `shared/.env`: `php artisan optimize && sudo systemctl reload php8.4-fpm && php artisan queue:restart`.

## Memulihkan cadangan

```bash
php artisan backup:list
# unduh arsip dari bucket backups (Cloudflare R2), lalu:
7z x 2026-11-01-01-00-00.zip            # minta BACKUP_ARCHIVE_PASSWORD (arsip AES-256; unzip biasa tidak bisa)
psql -U seatap -d seatap_pemulihan < db-dumps/postgresql-seatap.sql
```

Uji pemulihan ke database terpisah setiap bulan (TRD 12.4), jangan langsung menimpa database produksi.
