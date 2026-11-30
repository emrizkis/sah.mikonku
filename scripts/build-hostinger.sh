#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST_DIR="$PROJECT_DIR/dist"
APP_CONTAINER="sah_mikonku_app"
DB_CONTAINER="sah_mikonku_db"

echo ">>> [1/5] Preparing dist/ directory..."
rm -rf "$DIST_DIR"
mkdir -p "$DIST_DIR"

echo ">>> [2/5] Building production Tailwind CSS & Vite assets..."
bash "$PROJECT_DIR/scripts/podman.sh" npm run build

echo ">>> [3/5] Exporting MariaDB-compatible SQL dump from MySQL..."
podman exec -i "$DB_CONTAINER" mysqldump \
    -umikonku -psecret \
    --single-transaction \
    --no-tablespaces \
    --routines \
    --triggers \
    --ignore-table=sah_mikonku.sessions \
    --ignore-table=sah_mikonku.cache \
    --ignore-table=sah_mikonku.cache_locks \
    sah_mikonku > "$DIST_DIR/sah_mikonku_database.raw.sql"

# Append empty table schemas for sessions, cache, cache_locks (no dev session data)
podman exec -i "$DB_CONTAINER" mysqldump \
    -umikonku -psecret \
    --no-data \
    --no-tablespaces \
    sah_mikonku sessions cache cache_locks >> "$DIST_DIR/sah_mikonku_database.raw.sql"

# Convert MySQL 8.0-only collation to MariaDB 10.x / Hostinger-compatible utf8mb4_unicode_ci
sed \
    -e 's/utf8mb4_0900_ai_ci/utf8mb4_unicode_ci/g' \
    -e '/^\/\*!999999/d' \
    -e '/^\/\*M!999999/d' \
    "$DIST_DIR/sah_mikonku_database.raw.sql" > "$DIST_DIR/sah_mikonku_database.sql"
rm -f "$DIST_DIR/sah_mikonku_database.raw.sql"

echo ">>> [4/5] Building production-only Laravel app bundle (sah_mikonku_app.zip)..."
podman exec -i "$APP_CONTAINER" bash -s <<'CONTAINER_EOF'
set -euo pipefail
STAGE="/tmp/hostinger_stage"
rm -rf "$STAGE"
mkdir -p "$STAGE/app_pkg"

cp -a /var/www/html/app "$STAGE/app_pkg/"
cp -a /var/www/html/bootstrap "$STAGE/app_pkg/"
cp -a /var/www/html/config "$STAGE/app_pkg/"
cp -a /var/www/html/database "$STAGE/app_pkg/"
cp -a /var/www/html/resources "$STAGE/app_pkg/"
cp -a /var/www/html/routes "$STAGE/app_pkg/"
cp -a /var/www/html/artisan "$STAGE/app_pkg/"
cp -a /var/www/html/composer.json "$STAGE/app_pkg/"
cp -a /var/www/html/composer.lock "$STAGE/app_pkg/"
cp -a /var/www/html/.env.production.example "$STAGE/app_pkg/.env.production.example"

mkdir -p "$STAGE/app_pkg/storage/app/private/exports" \
         "$STAGE/app_pkg/storage/app/public" \
         "$STAGE/app_pkg/storage/framework/cache/data" \
         "$STAGE/app_pkg/storage/framework/sessions" \
         "$STAGE/app_pkg/storage/framework/testing" \
         "$STAGE/app_pkg/storage/framework/views" \
         "$STAGE/app_pkg/storage/logs"

if [ -d /var/www/html/storage/app/public ]; then
    cp -a /var/www/html/storage/app/public/. "$STAGE/app_pkg/storage/app/public/"
fi

rm -f "$STAGE/app_pkg/bootstrap/cache/"*.php
touch "$STAGE/app_pkg/storage/logs/.gitignore"

cd "$STAGE/app_pkg"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

PROD_KEY=$(php -r 'echo "base64:" . base64_encode(random_bytes(32));')
sed "s|APP_KEY=base64:GANTI_DENGAN_KEY_PRODUKSI_ANDA|APP_KEY=${PROD_KEY}|" \
    "$STAGE/app_pkg/.env.production.example" > /var/www/html/dist/.env.production.ready

php -r '
$zip = new ZipArchive();
$zip->open("/var/www/html/dist/sah_mikonku_app.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE);
$root = "/tmp/hostinger_stage/app_pkg";
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    $local = substr($file->getPathname(), strlen($root) + 1);
    $zip->addFile($file->getPathname(), $local);
}
$zip->close();
'
rm -rf "$STAGE"
CONTAINER_EOF

echo ">>> [5/5] Building Hostinger public_html.zip & symlink helper..."
PUBLIC_STAGE="$DIST_DIR/_public_stage"
rm -rf "$PUBLIC_STAGE"
mkdir -p "$PUBLIC_STAGE"

cp -a "$PROJECT_DIR/public/.htaccess" "$PUBLIC_STAGE/"
cp -a "$PROJECT_DIR/public/favicon.ico" "$PUBLIC_STAGE/" 2>/dev/null || true
cp -a "$PROJECT_DIR/public/robots.txt" "$PUBLIC_STAGE/" 2>/dev/null || true
cp -a "$PROJECT_DIR/public/build" "$PUBLIC_STAGE/"

cat > "$PUBLIC_STAGE/index.php" <<'PHP'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Auto-detect Laravel app directory outside public_html on Hostinger
$candidates = [
    __DIR__.'/../../../sah_mikonku', // /home/uXXXX/domains/mikonku.com/public_html -> /home/uXXXX/sah_mikonku
    __DIR__.'/../sah_mikonku',       // /home/uXXXX/public_html -> /home/uXXXX/sah_mikonku
];

$appBasePath = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate.'/vendor/autoload.php')) {
        $appBasePath = realpath($candidate);
        break;
    }
}

if ($appBasePath === null) {
    http_response_code(500);
    exit('Application directory "sah_mikonku" not found. Check DEPLOY_HOSTINGER.md.');
}

if (file_exists($maintenance = $appBasePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appBasePath.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $appBasePath.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
PHP

# Support Hostinger default subdomain document root (/public_html/sah) out of the box!
mkdir -p "$PUBLIC_STAGE/sah"
cp -a "$PROJECT_DIR/public/.htaccess" "$PUBLIC_STAGE/sah/.htaccess"
cat > "$PUBLIC_STAGE/sah/index.php" <<'PHP'
<?php

declare(strict_types=1);

// Delegate sah.mikonku.com (/public_html/sah) to main Laravel front controller (/public_html/index.php)
require __DIR__.'/../index.php';
PHP

(cd "$PUBLIC_STAGE" && zip -rq "$DIST_DIR/public_html.zip" .)
rm -rf "$PUBLIC_STAGE"

cat > "$DIST_DIR/create_storage_link.php" <<'PHP'
<?php
/**
 * One-time helper untuk membuat symlink storage pada Hostinger Shared Hosting tanpa SSH:
 * - public_html/storage      -> sah_mikonku/storage/app/public
 * - public_html/sah/storage  -> sah_mikonku/storage/app/public
 * - public_html/sah/build    -> public_html/build
 *
 * Cara pakai:
 * 1. Upload file ini ke domains/mikonku.com/public_html/
 * 2. Buka https://mikonku.com/create_storage_link.php sekali di browser
 * 3. File ini otomatis menghapus dirinya sendiri setelah sukses.
 */
$candidates = [
    __DIR__.'/../../../sah_mikonku/storage/app/public',
    __DIR__.'/../sah_mikonku/storage/app/public',
];

$target = null;
foreach ($candidates as $path) {
    if (is_dir($path)) {
        $target = realpath($path);
        break;
    }
}

if ($target === null) {
    http_response_code(500);
    exit('Folder sah_mikonku/storage/app/public tidak ditemukan.');
}

$links = [
    __DIR__.'/storage' => $target,
];

if (is_dir(__DIR__.'/sah')) {
    $links[__DIR__.'/sah/storage'] = $target;
    if (is_dir(__DIR__.'/build')) {
        $links[__DIR__.'/sah/build'] = realpath(__DIR__.'/build');
    }
}

$messages = [];
foreach ($links as $link => $dest) {
    if (is_link($link) || file_exists($link)) {
        $messages[] = "Sudah ada: {$link}";
    } elseif (symlink($dest, $link)) {
        $messages[] = "SUKSES: {$link} -> {$dest}";
    } else {
        http_response_code(500);
        exit("Gagal membuat symlink {$link}. Jalankan via SSH: ln -s {$dest} {$link}");
    }
}

@unlink(__FILE__);
echo implode('<br>', $messages);
echo '<br><br>File helper ini sudah dihapus otomatis demi keamanan.';
PHP

echo ""
echo "============================================================"
echo "  Hostinger Production Bundle READY in dist/:"
ls -la "$DIST_DIR"
echo "============================================================"
