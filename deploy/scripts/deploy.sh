#!/usr/bin/env bash
#
# Deploy Seatap tanpa downtime (pola "release + symlink", TRD 12.3).
#
#   /var/www/seatap/
#   ├── current -> releases/20261101083000   (yang dilayani Nginx, worker, SSR, cron)
#   ├── releases/                             (5 rilis terakhir, untuk rollback cepat)
#   └── shared/.env, shared/storage/          (dipakai bersama semua rilis)
#
# Pemakaian (sebagai user deploy di server):
#   REPO=git@github.com:NAMA-ANDA/seatap.git HEALTH_URL=https://seatap.id/up bash deploy.sh v1.0.0
#   (argumen = tag atau branch; default "main")
#
# Langkah: ambil kode → pasang dependensi → build frontend → migrasi → cache → pindahkan "current"
#          → reload PHP-FPM, restart worker & SSR → cek /up → (gagal? kembali ke rilis sebelumnya).
#
set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/seatap}"
REPO="${REPO:?Isi REPO, mis. REPO=git@github.com:nama/seatap.git}"
REF="${1:-main}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
PHP="${PHP:-php}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.4-fpm}"
HEALTH_URL="${HEALTH_URL:-}"
SKIP_SERVICES="${SKIP_SERVICES:-0}" # 1 = jangan sentuh php-fpm/supervisor (untuk uji coba lokal)

RELEASE="$APP_DIR/releases/$(date +%Y%m%d%H%M%S)"
PREVIOUS="$(readlink "$APP_DIR/current" 2>/dev/null || true)"
SWITCHED=0

log() { printf '\n\033[1m▶ %s\033[0m\n' "$*"; }

# Pindahkan symlink "current" secara atomik (mv -T di Linux); di macOS (uji lokal) cukup ln -sfn.
point_current_to() {
    if mv --version >/dev/null 2>&1; then
        ln -sfn "$1" "$APP_DIR/.current.tmp"
        mv -Tf "$APP_DIR/.current.tmp" "$APP_DIR/current"
    else
        ln -sfn "$1" "$APP_DIR/current"
    fi
}

restart_services() {
    [ "$SKIP_SERVICES" = "1" ] && return 0
    # OPcache memakai validate_timestamps=0: kode baru baru terbaca setelah reload.
    sudo systemctl reload "$PHP_FPM_SERVICE"
    # Worker selesai menjalankan job saat ini lalu keluar; supervisor menyalakannya lagi dari rilis baru.
    (cd "$APP_DIR/current" && "$PHP" artisan queue:restart)
    # SSR berhenti; supervisor menyalakannya lagi dari rilis baru.
    (cd "$APP_DIR/current" && "$PHP" artisan inertia:stop-ssr) || true
}

on_error() {
    local code=$?
    if [ "$SWITCHED" = "1" ] && [ -n "$PREVIOUS" ]; then
        log "GAGAL — kembali ke rilis sebelumnya: $PREVIOUS"
        point_current_to "$PREVIOUS"
        restart_services || true
    fi
    [ -d "$RELEASE" ] && rm -rf "$RELEASE"
    echo "Deploy gagal (kode $code). Rilis yang sedang tayang tidak berubah." >&2
    exit "$code"
}
trap on_error ERR

[ -f "$APP_DIR/shared/.env" ] || { echo "Belum ada $APP_DIR/shared/.env (salin dari deploy/.env.production.example)." >&2; exit 1; }
mkdir -p "$APP_DIR/releases"
for d in app/public app/private framework/cache/data framework/sessions framework/views logs; do
    mkdir -p "$APP_DIR/shared/storage/$d"
done

log "Mengambil kode: $REF"
git clone --quiet --depth 1 --branch "$REF" "$REPO" "$RELEASE"
cd "$RELEASE"
echo "$REF $(git rev-parse --short HEAD) $(date -u +%FT%TZ)" > REVISION
rm -rf .git

log "Menghubungkan .env dan storage bersama"
ln -sfn "$APP_DIR/shared/.env" .env
rm -rf storage
ln -sfn "$APP_DIR/shared/storage" storage

log "Memasang dependensi PHP"
composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader

log "Membangun frontend (aset browser + SSR)"
npm ci --no-audit --no-fund --loglevel=error
npm run build:ssr
# SSR butuh paket produksi saat berjalan; paket pengembangan dibuang agar hemat ruang.
npm prune --omit=dev --no-audit --no-fund --loglevel=error

log "Migrasi database"
# Berjalan sebelum rilis baru tayang: migrasi harus kompatibel dengan kode lama (expand → migrate → contract).
"$PHP" artisan migrate --force

log "Cache konfigurasi, route, view, event"
"$PHP" artisan storage:link --force >/dev/null
"$PHP" artisan optimize

log "Menayangkan rilis baru"
point_current_to "$RELEASE"
SWITCHED=1
restart_services

if [ -n "$HEALTH_URL" ]; then
    log "Memeriksa $HEALTH_URL"
    ok=0
    for _ in 1 2 3 4 5 6; do
        if curl -fsS -o /dev/null --max-time 10 "$HEALTH_URL"; then ok=1; break; fi
        sleep 5
    done
    [ "$ok" = "1" ] || { echo "Health check gagal." >&2; false; }
fi
trap - ERR

log "Membersihkan rilis lama (sisakan $KEEP_RELEASES)"
ls -1dt "$APP_DIR"/releases/*/ | tail -n +"$((KEEP_RELEASES + 1))" | xargs -r rm -rf

log "Selesai: $(cat "$APP_DIR/current/REVISION")"
