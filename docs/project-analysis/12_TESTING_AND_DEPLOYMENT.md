# 12 — Existing Testing & Deployment

## 1. Automated Test Suite

- **Framework**: Pest PHP `^3.0` on PHPUnit `11.5.50`, configured in `phpunit.xml` to run against **SQLite `:memory:`** with `QUEUE_CONNECTION=sync` and `CACHE_STORE=array`.
- **Test Files**: `32` files total (`29` in `tests/Feature/`, `3` in `tests/Unit/`), including `Integrity5000TransactionsTest.php` and `ProductionReadinessTest.php`.

### Actual Observed Test Run (`php vendor/bin/pest --compact`)
Executed on `2026-12-24`:
- **Passed**: `96` tests (`1,079` assertions)
- **Failed**: `1` test
- **Skipped**: `1` test
- **Duration**: `207.76s`

#### Failing Test Detail
- `tests/Feature/M07AndM08PattiTest.php:297` — `non-owner cannot access adjustment screens or margin report and patti…`:
  - Expects `403` when an `Accountant` accesses `/patti/adjustments` and `/patti/vehicle-profit`, but receives `200` because `AdjustmentRulesPage::canAccess()` and `VehicleProfitReportPage::canAccess()` allow `patti.view` / `reports.view` (which `Accountant` has).

#### Skipped Test Detail
- `tests/Feature/RegisterTest.php:67` — Explicitly skipped (`Public /register route is commented out for private ERP use.`).

---

## 2. Build & Environment Requirements

- **PHP**: `8.2+` (observed `8.2.12`) with `pdo_mysql`, `mbstring`, `bcmath`, `gd`/`imagick` (DomPDF), `zip` (Excel & Backup ZIP), `intl` (note: earlier runtime exception noted `intl` requirement for `Illuminate\Support\Number::format()`).
- **Node / Frontend**: Vite `7.x` + Tailwind CSS `4.x` (`npm run build` outputs to `public/build/`).
- **Database**: MySQL 8+ (`mandi_erp`).

---

## 3. Production Deployment & Runtime Requirements

1. **Queue Worker**: `QUEUE_CONNECTION=database` in `.env.example` and `SendMessageJob` implements `ShouldQueue`. Production requires `php artisan queue:work` (e.g., via Supervisor).
2. **Scheduler**: `routes/console.php` defines two scheduled commands:
   - `mandi:backup-run` (`02:00` daily)
   - `mandi:daily-owner-summary` (`21:00` daily)
   Requires system cron `* * * * * php artisan schedule:run`.
3. **Storage Symlink**: `CompanyProfilePage` and `challan_photos` use the `public` disk; requires `php artisan storage:link`.
4. **Build Status**: `npm.cmd run build` passes cleanly (`vite build`, 62 modules transformed, 0 build errors).

---

## 4. Known Technical Debt

- **SQLite vs MySQL Testing Gap**: Tests run on SQLite `:memory:` while production uses MySQL; MySQL-specific column lengths, strict mode truncations, and lock behaviors are not exercised in SQLite tests.
- **Unbound `SyncController` Token Abilities**: Sanctum token abilities are generated on login but never enforced on sync endpoints.
- **Hardcoded OTP Stub**: `'123456'` in `AuthController::login()` lacks an environment guard.
- **Dead `/admin` Link**: `top-bar.blade.php:184` still links to `/admin` after Filament removal.
- **Mock GSP Client**: `FakeGspClient` is hard-bound in `AppServiceProvider` with no real GSP implementation yet.
