#!/usr/bin/env bash
set -euo pipefail

echo "==> Running migrations..."
php artisan migrate --force

echo "==> Seeding clean production essentials (Roles, Chart of Accounts, Print Presets — NO demo data)..."
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=ChartOfAccountsSeeder --force
php artisan db:seed --class=PrintFormatSeeder --force

echo "==> Clean production DB ready. Open /setup in browser to run the First-Run Company Wizard."
