#!/bin/bash
set -euo pipefail

cd /var/www/html

if [ ! -f .env ]; then
  cp .env.example .env
fi

composer install --no-interaction --prefer-dist

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
fi

php artisan config:clear || true
php artisan cache:clear || true
php artisan route:clear || true

until php artisan migrate --force; do
  echo "Database not ready yet, retrying migrations..."
  sleep 2
done

php artisan db:seed --force || true

exec php artisan serve \
  --host=0.0.0.0 \
  --port=8000
