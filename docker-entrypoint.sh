#!/bin/sh
set -e

# Asegurar permisos de almacenamiento y cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Enlace simbolico para storage publico
php artisan storage:link --no-interaction || true

# Cache en produccion si APP_ENV es production
if [ "$APP_ENV" = "production" ]; then
    php artisan config:cache --no-interaction || true
    php artisan route:cache --no-interaction || true
    php artisan view:cache --no-interaction || true
fi

exec "$@"
