#!/bin/sh
# Memasang atau memperbarui TINUTUAN di VPS. Dijalankan sebagai root dari folder kode.
# Situs lain di server tidak diubah: aplikasi hanya membuka port lokal di belakang Nginx yang sudah ada.
set -eu

DOMAIN=${1:?Contoh: sh docker/pasang.sh tinutuan.poltekkes-manado.ac.id}
cd "$(dirname "$0")/.."
INDUK=$(dirname "$PWD")
export TINUTUAN_ENV="$INDUK/.env"
SITUS=/etc/nginx/sites-available/tinutuan

if ! docker compose version >/dev/null 2>&1; then
    apt-get update
    DEBIAN_FRONTEND=noninteractive apt-get install -y docker.io docker-compose-v2 docker-buildx
fi

if [ ! -f "$TINUTUAN_ENV" ]; then
    port=8088
    while ss -ltnH | grep -q ":$port "; do port=$((port + 1)); done
    umask 077
    cat > "$TINUTUAN_ENV" <<ISI
APP_NAME=TINUTUAN
APP_ENV=production
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=https://$DOMAIN
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
TRUSTED_PROXIES=*
LOG_CHANNEL=stderr
LOG_LEVEL=info
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=tinutuan
DB_USERNAME=tinutuan
DB_PASSWORD=$(openssl rand -hex 24)
DB_ROOT_PASSWORD=$(openssl rand -hex 24)
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
TINUTUAN_REALTIME=polling
BROADCAST_CONNECTION=null
PORT_LOKAL=$port
ISI
    umask 022
    echo "Konfigurasi baru dibuat di $TINUTUAN_ENV"
fi

compose() { docker compose --env-file "$TINUTUAN_ENV" "$@"; }

compose build web
compose up -d --wait db
if [ -f "$INDUK/.terpasang" ]; then
    compose run --rm web php artisan tinutuan:cadangkan
    compose run --rm web php artisan migrate --force
else
    compose run --rm web php artisan migrate --force
    compose run --rm web php artisan db:seed --force
    touch "$INDUK/.terpasang"
fi
compose up -d --wait --remove-orphans

if [ ! -f "$SITUS" ]; then
    port=$(sed -n 's/^PORT_LOKAL=//p' "$TINUTUAN_ENV")
    sed "s/@DOMAIN@/$DOMAIN/; s/@PORT@/$port/" docker/nginx.conf > "$SITUS"
    ln -s "$SITUS" /etc/nginx/sites-enabled/tinutuan
    if ! nginx -t; then
        rm -f /etc/nginx/sites-enabled/tinutuan "$SITUS"
        echo "Konfigurasi Nginx ditolak dan sudah dikembalikan. Situs lain tidak berubah." >&2
        exit 1
    fi
    systemctl reload nginx
fi
compose ps
if ! grep -q ssl_certificate "$SITUS"; then
    echo "Aplikasi berjalan. Pasang HTTPS dengan: certbot --nginx -d $DOMAIN --redirect"
fi
