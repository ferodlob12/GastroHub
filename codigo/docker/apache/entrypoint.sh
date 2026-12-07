#!/bin/bash
set -e

cd /var/www/html

if [ ! -f .env ] && [ -f .env.example ]; then
  cp .env.example .env
  sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' .env
  sed -i 's/^#\? *DB_HOST=.*/DB_HOST=db/' .env
  sed -i 's/^#\? *DB_PORT=.*/DB_PORT=3306/' .env
  sed -i 's/^#\? *DB_DATABASE=.*/DB_DATABASE=gastrohub/' .env
  sed -i 's/^#\? *DB_USERNAME=.*/DB_USERNAME=gastrohub_app/' .env
  sed -i 's/^#\? *DB_PASSWORD=.*/DB_PASSWORD=Gastro2627!/' .env
  sed -i 's/^SESSION_DRIVER=.*/SESSION_DRIVER=file/' .env
fi

if [ ! -d vendor ]; then
  composer install --no-interaction --prefer-dist --no-progress
fi

if ! grep -q "^APP_KEY=base64:" .env 2>/dev/null; then
  php artisan key:generate --force --no-interaction
fi

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
