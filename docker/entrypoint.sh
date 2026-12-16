#!/bin/sh
set -e
cd /var/www/html

if [ "$1" = "php-fpm" ]; then
    # APP_KEY: pakai dari docker.env; bila kosong, buat sekali dan simpan di volume storage
    if [ -z "$APP_KEY" ]; then
        KEYFILE=storage/app/.app_key
        if [ ! -s "$KEYFILE" ]; then
            php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEYFILE"
        fi
        export APP_KEY="$(cat "$KEYFILE")"
    fi

    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app
    chown -R www-data:www-data storage bootstrap/cache

    # Tunggu database siap
    i=0
    until php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT")?:3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' 2>/dev/null; do
        i=$((i+1)); [ $i -gt 60 ] && { echo "Database tidak bisa dihubungi." >&2; exit 1; }
        sleep 2
    done

    # Tabel dibuat/diperbarui otomatis (tidak pernah migrate:fresh). Data awal hanya sekali.
    php artisan migrate --force
    USERS=$(php -r '$p=new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT")?:3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo (int)$p->query("SELECT COUNT(*) FROM users")->fetchColumn();')
    if [ "$USERS" = "0" ]; then
        php artisan db:seed --class=ProductionSeeder --force
    fi

    # Cache konfigurasi agar cepat
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan event:cache
fi

exec docker-php-entrypoint "$@"
