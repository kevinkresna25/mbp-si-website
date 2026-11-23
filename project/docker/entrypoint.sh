#!/bin/sh
set -e

touch /data/database.sqlite

php artisan package:discover --ansi
php artisan migrate --force
php artisan storage:link || true

chown -R www-data:www-data storage bootstrap/cache /data

exec "$@"
