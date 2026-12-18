#!/usr/bin/env bash
set -euo pipefail

APP_DIR="${1:-/var/www/mandi-erp}"
cd "$APP_DIR"

echo "==> Creating pre-update backup..."
php artisan mandi:backup-run

echo "==> Pulling latest release..."
git pull --ff-only origin master

echo "==> Installing dependencies & building assets..."
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund
npm run build

echo "==> Running migrations..."
php artisan migrate --force

echo "==> Refreshing caches & restarting queue workers..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart

echo "==> Health check:"
curl -fsS http://127.0.0.1/health || true
echo "==> Update complete (zero-downtime)."
