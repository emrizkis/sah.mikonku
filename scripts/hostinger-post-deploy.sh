#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

echo ">>> [1/5] Detecting PHP 8.3 & Composer..."
PHP_BIN="$(command -v php8.3 || command -v php)"
COMPOSER_BIN="$(command -v composer || echo '/usr/local/bin/composer')"
echo "    PHP     : $($PHP_BIN -v | head -n 1)"

echo ">>> [2/5] Installing production Composer dependencies..."
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --prefer-dist
"$PHP_BIN" artisan package:discover --ansi

echo ">>> [3/5] Ensuring storage folders & symlinks (public/storage + sah/storage)..."
mkdir -p storage/app/private/exports \
         storage/app/public/audio \
         storage/app/public/images \
         storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs
chmod -R 755 storage bootstrap/cache

"$PHP_BIN" artisan package:discover --ansi || true
ln -sfn ../storage/app/public public/storage
ln -sfn ../storage/app/public sah/storage

echo ">>> [4/5] Running pending database migrations..."
"$PHP_BIN" artisan migrate --force

echo ">>> [5/5] Optimizing Laravel caches for production..."
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

echo ""
echo "============================================================"
echo "  Deploy selesai!"
echo "  Admin    : https://mikonku.com"
echo "  Undangan : https://sah.mikonku.com"
echo "============================================================"
