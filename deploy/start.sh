#!/bin/sh
# Arranque del contenedor en Railway
set -e

php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan config:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
