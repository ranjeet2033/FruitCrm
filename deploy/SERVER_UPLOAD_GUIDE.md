# FruitCRM / Mandi ERP — Server Upload & Deployment Guide

## 1. Files Included for Server Upload
- **Root `.htaccess`** (`.htaccess`): Protects `.env`, `.git`, `vendor/`, `storage/`, `app/`, `config/`, etc. and routes web traffic into `public/` if your hosting DocumentRoot cannot be pointed directly to `public/`.
- **Public `.htaccess`** (`public/.htaccess`): Laravel front-controller rewrite rules, Authorization & X-XSRF-Token header forwarding, and directory listing disabled (`Options -Indexes`).
- **Production Environment Template** (`deploy/.env.production.example`): Copy to `.env` on the server and fill in `APP_URL`, `DB_*`, and run `php artisan key:generate` (if `APP_KEY` is empty).
- **Production Assets** (`public/build/*`): Pre-built Vite CSS/JS/Devanagari font bundle (`npm run build`).

## 2. Recommended Apache / Nginx DocumentRoot
- **Best Practice:** Point your domain's DocumentRoot directly to `/path/to/FruitCrm/public`.
- **Shared Hosting Fallback:** If DocumentRoot points to `/path/to/FruitCrm`, the root `.htaccess` automatically serves `public/` and blocks access to private directories.

## 3. Post-Upload Server Commands
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --force   # only on first install if APP_KEY is blank
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan storage:link
php artisan optimize
```

## 4. Folder Permissions (Linux)
```bash
chmod -R 775 storage bootstrap/cache
```

## 5. Cron & Queue Worker
- **Cron (every minute):**
  `* * * * * cd /path/to/FruitCrm && php artisan schedule:run >> /dev/null 2>&1`
- **Queue Worker (Supervisor / systemd):**
  `php /path/to/FruitCrm/artisan queue:work --sleep=3 --tries=3`
- **Health Check:** Open `https://your-domain.com/health` (expects HTTP `200 OK` with `"status":"ok"`).
