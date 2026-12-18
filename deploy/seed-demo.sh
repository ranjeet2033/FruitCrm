#!/usr/bin/env bash
set -euo pipefail

echo "==> Running migrations & full demo seed..."
php artisan migrate --force
php artisan db:seed --force

echo "==> Demo database ready (Owner: owner@mandierp.local / password)."
