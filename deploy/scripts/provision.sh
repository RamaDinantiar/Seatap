#!/usr/bin/env bash
#
# Menyiapkan VPS Ubuntu 24.04 LTS baru untuk Seatap (sekali saja, sebagai root).
# Isi: PHP 8.4-FPM, Nginx, PostgreSQL 17, Node.js 22, Composer, Supervisor, firewall, user "deploy".
#
#   scp deploy/scripts/provision.sh root@IP-SERVER:/root/
#   ssh root@IP-SERVER 'DB_PASSWORD="kata-sandi-kuat" bash /root/provision.sh'
#
# CATATAN: skrip ini sudah diperiksa sintaksnya tetapi belum dijalankan di VPS sungguhan.
# Jalankan di server baru (bukan server yang sudah berisi aplikasi lain), lalu baca keluarannya.
#
set -Eeuo pipefail

DB_NAME="${DB_NAME:-seatap}"
DB_USER="${DB_USER:-seatap}"
DB_PASSWORD="${DB_PASSWORD:?Isi DB_PASSWORD, mis. DB_PASSWORD=\"\$(openssl rand -base64 24)\"}"
APP_DIR="${APP_DIR:-/var/www/seatap}"
PHP_VERSION=8.4

log() { printf '\n\033[1m▶ %s\033[0m\n' "$*"; }
[ "$(id -u)" = "0" ] || { echo "Jalankan sebagai root." >&2; exit 1; }
. /etc/os-release
[ "${VERSION_ID:-}" = "24.04" ] || echo "Peringatan: diuji untuk Ubuntu 24.04, server ini ${PRETTY_NAME:-?}."

export DEBIAN_FRONTEND=noninteractive

log "Zona waktu & pembaruan sistem"
timedatectl set-timezone Asia/Jakarta
apt-get update -q
apt-get upgrade -yq
apt-get install -yq software-properties-common curl git unzip p7zip-full ufw fail2ban unattended-upgrades acl ca-certificates gnupg
dpkg-reconfigure -f noninteractive unattended-upgrades

log "Swap 2 GB (cadangan memori saat build frontend)"
if ! swapon --show | grep -q /swapfile; then
    fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

log "PHP ${PHP_VERSION}"
add-apt-repository -y ppa:ondrej/php
apt-get update -q
apt-get install -yq "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-pgsql" "php${PHP_VERSION}-sqlite3" \
    "php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" "php${PHP_VERSION}-zip" "php${PHP_VERSION}-gd" \
    "php${PHP_VERSION}-intl" "php${PHP_VERSION}-bcmath" "php${PHP_VERSION}-opcache" "php${PHP_VERSION}-exif" "php${PHP_VERSION}-readline"

log "Composer"
curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
rm /tmp/composer-setup.php

log "Node.js 22 (build frontend & server SSR)"
curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
apt-get install -yq nodejs

log "PostgreSQL 17"
install -d /usr/share/postgresql-common/pgdg
curl -fsSL https://www.postgresql.org/media/keys/ACCC4CF8.asc -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc
echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt ${VERSION_CODENAME}-pgdg main" > /etc/apt/sources.list.d/pgdg.list
apt-get update -q
apt-get install -yq postgresql-17 postgresql-client-17
sudo -u postgres psql -v ON_ERROR_STOP=1 <<SQL
DO \$\$ BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '${DB_USER}') THEN
    CREATE ROLE ${DB_USER} LOGIN PASSWORD '${DB_PASSWORD}';
  END IF;
END \$\$;
SELECT 'CREATE DATABASE ${DB_NAME} OWNER ${DB_USER}' WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = '${DB_NAME}')\gexec
SQL
# Ekstensi untuk constraint "kamar tidak boleh dihuni dua penghunian sekaligus" (perlu superuser).
sudo -u postgres psql -d "${DB_NAME}" -c "CREATE EXTENSION IF NOT EXISTS btree_gist;"

log "Nginx & Supervisor"
apt-get install -yq nginx supervisor apache2-utils
rm -f /etc/nginx/sites-enabled/default

log "User deploy & folder aplikasi"
id deploy >/dev/null 2>&1 || adduser --disabled-password --gecos "" deploy
usermod -aG www-data deploy
mkdir -p "$APP_DIR"/{releases,shared/storage} /etc/ssl/cloudflare
chown -R deploy:www-data "$APP_DIR"
chmod 2775 "$APP_DIR"
# deploy.sh hanya boleh me-reload PHP-FPM lewat sudo, tidak ada perintah root lain.
echo "deploy ALL=(root) NOPASSWD: /usr/bin/systemctl reload php${PHP_VERSION}-fpm" > /etc/sudoers.d/seatap-deploy
chmod 440 /etc/sudoers.d/seatap-deploy
if [ -f /root/.ssh/authorized_keys ] && [ ! -f /home/deploy/.ssh/authorized_keys ]; then
    install -d -m 700 -o deploy -g deploy /home/deploy/.ssh
    install -m 600 -o deploy -g deploy /root/.ssh/authorized_keys /home/deploy/.ssh/authorized_keys
fi

log "Firewall: hanya SSH, HTTP, HTTPS"
ufw default deny incoming
ufw default allow outgoing
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

log "SSH: matikan login kata sandi (pastikan kunci SSH Anda sudah bisa masuk sebagai deploy!)"
sed -i 's/^#\?PasswordAuthentication .*/PasswordAuthentication no/' /etc/ssh/sshd_config
systemctl reload ssh || systemctl reload sshd

cat <<EOF

Selesai. Langkah berikutnya (lihat Buku Panduan bab 19):
  1. Salin sertifikat Cloudflare Origin ke /etc/ssl/cloudflare/seatap.pem dan seatap.key
  2. Salin deploy/.env.production.example ke ${APP_DIR}/shared/.env lalu isi (DB_PASSWORD sama dengan di atas)
  3. Jalankan deploy pertama sebagai user deploy, lalu pasang konfigurasi Nginx, PHP, Supervisor, dan cron
EOF
