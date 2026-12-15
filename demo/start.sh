#!/bin/sh
set -eu
export DOCTOR_DB_PASSWORD="$(cat /run/doctor/password)"
if [ ! -s /app/.app-key ]; then
    php -r 'file_put_contents("/app/.app-key", "base64:".base64_encode(random_bytes(32)));'
fi
export APP_KEY="$(cat /app/.app-key)"
if [ "$#" -gt 0 ]; then
    export APP_ENV=testing CACHE_STORE=array SESSION_DRIVER=array SENTRY_LARAVEL_DSN= GEMINI_API_KEY=
    exec "$@"
fi
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-interaction --prefer-dist --no-progress
php artisan view:clear
chown -R www-data:www-data storage bootstrap/cache
exec php-fpm -F
