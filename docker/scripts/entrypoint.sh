#!/usr/bin/env sh
set -e

cd /var/www/html

if [ ! -f .env ] && [ -f .env.example ]; then
  cp .env.example .env
fi

if [ -f composer.json ] && [ ! -d vendor ]; then
  composer install --no-interaction --prefer-dist
fi

if [ -f artisan ]; then
  php artisan key:generate --force || true
  php artisan storage:link || true
fi

exec "$@"
