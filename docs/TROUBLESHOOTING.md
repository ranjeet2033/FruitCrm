# Troubleshooting Guide

- **`intl` extension missing on Windows XAMPP**: Enable `extension=intl` in `C:\xampp\php\php.ini` or run `php -d extension=intl artisan ...`.
- **Queue messages staying `queued`**: Ensure `php artisan queue:work database --tries=3` is running via Supervisor or terminal.
- **Hindi text broken in PDF**: Ensure `public/build` is built (`npm run build`) and `NotoSansDevanagari` font files exist.
- **PWA not installing**: Android Chrome requires HTTPS (or `localhost`). On LAN HTTP, use Chrome's *Add to Home Screen* shortcut or serve via local reverse-proxy HTTPS.
- **403 Forbidden on Profit/Adjustment Reports**: Profit and Adjustment Margin reports are strictly restricted to the `Owner` role.
