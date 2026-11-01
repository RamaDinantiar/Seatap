#!/usr/bin/env bash
#
# Kembali ke rilis sebelumnya dalam hitungan detik (kode saja; database TIDAK dikembalikan).
#   bash rollback.sh            → rilis tepat sebelum yang sedang tayang
#   bash rollback.sh 20261101083000 → rilis tertentu (lihat: ls /var/www/seatap/releases)
#
set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/seatap}"
PHP="${PHP:-php}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.4-fpm}"
SKIP_SERVICES="${SKIP_SERVICES:-0}"

CURRENT="$(readlink "$APP_DIR/current")"
if [ -n "${1:-}" ]; then
    TARGET="$APP_DIR/releases/$1"
else
    TARGET="$(ls -1dt "$APP_DIR"/releases/*/ | sed 's:/$::' | grep -vx "$CURRENT" | head -n 1)"
fi

[ -d "$TARGET" ] || { echo "Rilis tujuan tidak ditemukan: $TARGET" >&2; exit 1; }
echo "Dari: $CURRENT"
echo "Ke  : $TARGET"

if mv --version >/dev/null 2>&1; then
    ln -sfn "$TARGET" "$APP_DIR/.current.tmp" && mv -Tf "$APP_DIR/.current.tmp" "$APP_DIR/current"
else
    ln -sfn "$TARGET" "$APP_DIR/current"
fi

if [ "$SKIP_SERVICES" != "1" ]; then
    sudo systemctl reload "$PHP_FPM_SERVICE"
    (cd "$APP_DIR/current" && "$PHP" artisan queue:restart && ("$PHP" artisan inertia:stop-ssr || true))
fi

echo "Rollback selesai. Catatan: bila rilis yang dibatalkan menjalankan migrasi, periksa apakah perlu"
echo "php artisan migrate:rollback dari rilis tersebut SEBELUM rollback kode."
