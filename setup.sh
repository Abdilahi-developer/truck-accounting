#!/usr/bin/env bash
# Truck Accounting — one-shot local setup (Mac/Linux)
set -e
echo "==> 1/7 composer install"
composer install --no-interaction --prefer-dist
echo "==> 2/7 npm install"
npm install --no-audit --no-fund
echo "==> 3/7 build assets"
npm run build
echo "==> 4/7 .env + app key"
[ -f .env ] || cp .env.example .env
php artisan key:generate --force
echo "==> 5/7 create database"
php -r '
$env = file_get_contents(".env");
if (!preg_match("/DB_DATABASE=([^\\n]+)/", $env, $m)) { echo "no DB_DATABASE found\n"; exit(1); }
$db = trim($m[1]);
if (str_contains($db, "sqlite")) {
    $file = str_replace("database/", "", $db);
    if (!str_starts_with($file, "/")) { touch("database/" . $file); }
    echo "sqlite db ready: {$file}\n";
} else {
    echo "MySQL DB: {$db}\n";
    echo "If this is your first run, execute:  CREATE DATABASE IF NOT EXISTS `".str_replace("sqlite/", "", $db)."`;\n";
    echo "(then set DB_USERNAME / DB_PASSWORD in .env)\n";
}
'
echo "==> 6/7 migrate + seed demo data"
php artisan migrate --seed --force
echo "==> 7/7 storage link"
php artisan storage:link || true
echo ""
echo "DONE. Start the server with:   php artisan serve"
echo "Then open http://localhost:8000 — login owner@example.com / password"
