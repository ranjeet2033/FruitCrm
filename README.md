# Mandi ERP

Bilingual (Hindi / English) Sabzi Mandi (Adhti / Commission Agent) and Fruit Shop ERP built with Laravel 12, Filament v4, Livewire, Alpine.js, and Tailwind CSS.

## Stack
- **PHP**: 8.2+ (with `ext-intl`, `pdo_mysql`, `bcmath`)
- **Framework**: Laravel 12
- **Database**: MySQL / MariaDB (`mandi_erp`)
- **Admin Panel**: Filament v4 (`/admin`)
- **Frontend**: Livewire 3, Alpine.js, Tailwind CSS v4, local bundled `Noto Sans` & `Noto Sans Devanagari` fonts
- **Packages**: `spatie/laravel-permission`, `spatie/laravel-activitylog`, `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `spatie/laravel-backup`, `laravel/sanctum`, `pestphp/pest`

## Setup Instructions

1. **Install PHP & Node dependencies**
   ```bash
   composer install
   npm install
   npm run build
   ```
   *(If `intl` is not permanently enabled in `php.ini`, run PHP/Composer commands with `php -d extension=intl` or uncomment `extension=intl` in `php.ini`.)*

2. **Configure environment**
   - Copy `.env.example` to `.env` if needed and set your MySQL credentials (`DB_DATABASE=mandi_erp`).
   - Create the MySQL database `mandi_erp` (`utf8mb4_unicode_ci`).
   - Generate app key if blank:
     ```bash
     php artisan key:generate
     ```

3. **Run migrations & seeders**
   ```bash
   php artisan migrate --seed
   ```

4. **Run the server**
   ```bash
   php artisan serve
   ```
   *(If `extension=intl` is not enabled in your global `php.ini`, Filament table pagination requires `intl`; either uncomment `extension=intl` in `php.ini` or run `php -d extension=intl -S 127.0.0.1:8000 -t public vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`.)*
   - App Login: `http://127.0.0.1:8000/login`
   - Dashboard: `http://127.0.0.1:8000/dashboard`
   - Admin Panel: `http://127.0.0.1:8000/admin`

5. **Run tests**
   ```bash
   php -d extension=intl vendor/bin/pest
   ```

## Demo Accounts
- **Owner (Super Admin)**: `owner@mandierp.local` / `password` (English default)
- **Munim (Restricted permissions)**: `munim@mandierp.local` / `password` (Hindi default)

## Foundation Architecture
- `app/Traits/BelongsToCompany.php`: Global scope on `company_id` + auto-fill from `TenantContext`.
- `app/Traits/HasAuditFields.php`: Auto-fills `created_by` and `updated_by`.
- `app/Services/BaseService.php`: Transaction wrapper (`transaction()`), service-enforced financial year / date lock checks (`assertPeriodOpen()`), dynamic settings lookup (`getSetting()`), and activity logging.
- `app/Helpers/helpers.php`: `money()`, `weight()`, `dmy()`, `parse_dmy()`, `amountInWords()` (English & Hindi), `partyCode()`.
- `resources/views/components/mandi/*` & `app/Livewire/Components/SearchableSelect.php`: Reusable keyboard-first bilingual UI components.

## Queues & Scheduled Messaging (M23)
1. **Database Queue Worker (Development)**:
   ```bash
   php artisan queue:work database --tries=3 --backoff=10
   ```
2. **Supervisor Configuration (Production Linux)**:
   ```ini
   [program:mandi-worker]
   process_name=%(program_name)s_%(process_num)02d
   command=php /var/www/mandi-erp/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
   autostart=true
   autorestart=true
   numprocs=2
   redirect_stderr=true
   stdout_logfile=/var/www/mandi-erp/storage/logs/worker.log
   ```
3. **Laravel Scheduler (Cron)**:
   ```cron
   * * * * * cd /var/www/mandi-erp && php artisan schedule:run >> /dev/null 2>&1
   ```
   - Runs `mandi:daily-owner-summary` daily at `21:00`.
