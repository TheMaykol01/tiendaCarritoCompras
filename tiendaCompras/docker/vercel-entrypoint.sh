#!/bin/sh
set -eu

puerto="${PORT:-80}"
if [ "$puerto" != "80" ]; then
    sed -i "s/Listen 80/Listen ${puerto}/" /etc/apache2/ports.conf
    sed -i "s/:80/:${puerto}/" /etc/apache2/sites-available/000-default.conf
fi

if [ -n "${DATABASE_URL:-}" ] || [ -n "${POSTGRES_URL:-}" ]; then
    export DB_CONNECTION="${DB_CONNECTION:-pgsql}"
    url_migracion="${DATABASE_URL_UNPOOLED:-${POSTGRES_URL_NON_POOLING:-${DATABASE_URL:-${POSTGRES_URL:-}}}}"

    if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
        DB_URL="$url_migracion" php artisan migrate --force
        tiene_categorias="$(DB_URL="$url_migracion" php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (\App\Models\Category::query()->exists()) { echo "1"; } else { echo "0"; }' 2>/dev/null || echo "0")"
        if [ "$tiene_categorias" = "0" ]; then
            DB_URL="$url_migracion" php artisan db:seed --force
        fi
        chown -R www-data:www-data /var/www/html/storage/logs || true
    fi
fi

exec apache2-foreground
