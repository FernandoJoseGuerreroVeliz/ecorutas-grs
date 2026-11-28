#!/bin/sh
set -e

# Asegurar archivo .env dentro del contenedor
if [ ! -f /var/www/html/.env ] && [ -f /var/www/html/.env.example ]; then
    cp /var/www/html/.env.example /var/www/html/.env
    php artisan key:generate --force || true
fi

# Asegurar permisos de almacenamiento y cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Enlace simbolico para storage publico y migraciones pendientes
php artisan storage:link --no-interaction || true
php artisan migrate --force --no-interaction || true

# Cache en produccion si APP_ENV es production
if [ "$APP_ENV" = "production" ]; then
    php artisan config:cache --no-interaction || true
    php artisan route:cache --no-interaction || true
    php artisan view:cache --no-interaction || true
fi

exec "$@"
