# Production Deployment Guide — Mandi ERP

## Production Security & Performance Checklist
- [ ] `APP_ENV=production` and `APP_DEBUG=false` in `.env`
- [ ] `php artisan key:generate`
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- [ ] `php artisan storage:link` and `chown -R www-data:www-data storage bootstrap/cache`
- [ ] Supervisor running `php artisan queue:work database --tries=3`
- [ ] Cron running `* * * * * cd /var/www/mandi-erp && php artisan schedule:run >> /dev/null 2>&1`
- [ ] HTTPS enabled (Certbot SSL), Security Headers active (`SecurityHeadersMiddleware`), Rate limiting active (`throttle:api`), `SESSION_LIFETIME=60`, `force_password_change` enabled for new users.

---

## Option A: Cloud VPS (Ubuntu 24.04 + Nginx + PHP 8.3-FPM + MySQL 8 + Certbot)
1. **Install stack**:
   ```bash
   sudo apt update && sudo apt install -y nginx mysql-server php8.3-fpm php8.3-mysql php8.3-intl php8.3-mbstring php8.3-xml php8.3-bcmath php8.3-zip php8.3-gd unzip git supervisor certbot python3-certbot-nginx
   ```
2. **Create MySQL DB**:
   ```sql
   CREATE DATABASE mandi_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'mandi'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD';
   GRANT ALL PRIVILEGES ON mandi_erp.* TO 'mandi'@'localhost';
   FLUSH PRIVILEGES;
   ```
3. **Clone & build**:
   ```bash
   git clone <repo-url> /var/www/mandi-erp && cd /var/www/mandi-erp
   cp .env.example .env && php artisan key:generate
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   bash deploy/seed-production.sh
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
4. **Nginx vhost** (`/etc/nginx/sites-available/mandi-erp`): point `root /var/www/mandi-erp/public;` and `fastcgi_pass unix:/run/php/php8.3-fpm.sock;`.
5. **SSL**: `sudo certbot --nginx -d erp.yourmandi.com`.
6. **Supervisor & Cron**: Configure `/etc/supervisor/conf.d/mandi-worker.conf` and `crontab -e`.

---

## Option B: Local Shop Server on LAN (Windows / Ubuntu)
1. **Static LAN IP**: Assign static IP (e.g. `192.168.1.50`) on the shop server PC in router DHCP reservation or OS network settings.
2. **Run Server**:
   - **Windows**: Enable Apache & MySQL in XAMPP Control Panel (set both to **Auto-Start as Windows Services**), point Apache `DocumentRoot` to `C:\xampp\htdocs\FruitCrm\public`, and open TCP port `80` in Windows Defender Firewall.
   - **Ubuntu**: Follow Option A without Certbot, binding Nginx to port `80`.
3. **Connect Tablets & Other PCs**: Open `http://192.168.1.50` in Chrome on any billing PC, Munim laptop, or Android tablet on the shop Wi-Fi. Install `/pwa` via Chrome -> *Add to Home Screen*.

---

## Option C: Docker Compose
```bash
docker compose up -d --build
docker compose exec app bash deploy/seed-production.sh
```

## Monitoring & Rollback
- **Health Check**: `GET /health` returns HTTP `200` with DB status, `disk_free_mb`, and `last_backup_status`.
- **Error Tracking**: Set `SENTRY_LARAVEL_DSN` in `.env` or monitor `storage/logs/laravel.log`.
- **Zero-Downtime Update**: `bash deploy/update.sh /var/www/mandi-erp`.
- **Rollback**: `git checkout <prev-tag> && php artisan migrate:rollback --step=1 && php artisan config:cache && php artisan queue:restart`.
