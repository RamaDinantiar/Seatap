#!/usr/bin/env bash
# Perbarui daftar IP Cloudflare untuk Nginx (real IP pengunjung). Jalankan dengan sudo, mis. sebulan sekali.
set -Eeuo pipefail
TARGET=/etc/nginx/conf.d/cloudflare-realip.conf
TMP=$(mktemp)
{
    echo "# Dibuat otomatis $(date -u +%F) dari https://www.cloudflare.com/ips"
    for ip in $(curl -fsS https://www.cloudflare.com/ips-v4) $(curl -fsS https://www.cloudflare.com/ips-v6); do
        echo "set_real_ip_from ${ip};"
    done
    echo "real_ip_header CF-Connecting-IP;"
} > "$TMP"
grep -q "set_real_ip_from" "$TMP" || { echo "Gagal mengambil daftar IP Cloudflare" >&2; exit 1; }
install -m 644 "$TMP" "$TARGET"
nginx -t && systemctl reload nginx
echo "Daftar IP Cloudflare diperbarui."
