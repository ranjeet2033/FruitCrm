# Step 01 — Authentication & Security QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Live Browser + API (`http://127.0.0.1:8000`, MySQL `mandi_erp`) & Isolated QA Test Database (SQLite `:memory:` via Pest)

---

## 1. Tested Features & Results

| Feature / Security Control | Verification Method | Result |
| :--- | :--- | :---: |
| Staff Login, Logout & Invalid Credentials | Live browser (`/login`, invalid credentials error, Owner login -> `/dashboard`, Sign Out -> `/login`) + `M01AndM02Test` | **PASS** |
| Inactive User Login & Mid-Session Revocation | `AuthAndSecurityAuditTest` (web mid-session deactivation -> redirect `/login`, API inactive login -> `401`) | **PASS** |
| Forced Password Change (`EnsurePasswordChanged`) | `M01AndM02Test` | **PASS** |
| Session Timeout (`EnforceSessionTimeout`) | `M01AndM02Test` | **PASS** |
| Login & OTP Brute-Force Rate Limiting | `AuthAndSecurityAuditTest` (5 attempts/min -> 6th returns `429` on `/login` & `/api/v1/auth/login`) | **PASS** |
| CSRF Protection & Session Config | `config/session.php` (`http_only=true`, `same_site='lax'`, `driver='database'`), `SecurityHeadersMiddleware`, Laravel CSRF | **PASS** |
| Hardcoded API OTP `'123456'` Bypass Removed | Live `POST /api/v1/auth/login` (`HTTP 422`) + `AuthAndSecurityAuditTest` (`401`/`422`) | **PASS** |
| Sanctum Token Generation, Expiration & Revocation | `config/sanctum.php` (`expiration=43200`), `AuthAndSecurityAuditTest` (`POST /api/v1/auth/logout` invalidates token -> `401`) | **PASS** |
| API Token Abilities & Spatie Permissions | `SyncController::authorizeApi()` + `AuthAndSecurityAuditTest` (Gate Operator & limited token -> `403`) | **PASS** |
| Device Management & IDOR Protection | `GET /api/v1/devices`, `DELETE /api/v1/devices/{id}` cross-user IDOR (`404`) verified in `AuthAndSecurityAuditTest` | **PASS** |
| Audit Log Tenant Isolation | `activity_log.company_id` migration + `Activity::creating` + `AuditLogsPage` scoping (`AuthAndSecurityAuditTest` + live browser) | **PASS** |
| Supplier/Customer Portal OTP Security | `M24MobilePwaTest` + `AuthAndSecurityAuditTest` (cross-company party IDOR -> `403`, rate limit `throttle:portal-otp`) | **PASS** |
| Broken `/admin` Link Removed | Live browser User Menu -> `/settings` (`200 OK`) + `assertDontSee('href="/admin"')` | **PASS** |
| All 9 Seeded Roles Authorization | `AuthAndSecurityAuditTest` (`Super Admin`, `Owner`, `Manager`, `Accountant`, `Munim`, `Sale Operator`, `Gate Operator`, `Collection Agent`, `Salesman`) + `M07AndM08PattiTest` + `MunimPermissionsTest` | **PASS** |

---

## 2. Issues Discovered & Fixed

1. **Hardcoded API OTP Bypass (`Api\V1\AuthController::login()`)**: Removed `$otpOk = ! empty($data['otp']) && $data['otp'] === '123456';` and enforced `password` requirement.
2. **Infinite Sanctum Token Lifetime (`config/sanctum.php`)**: Changed `'expiration' => null` to `43200` minutes (30 days, configurable via `SANCTUM_EXPIRATION`).
3. **Unchecked API Sync Endpoints (`Api\V1\SyncController`)**: Added `authorizeApi()` enforcing both Sanctum `tokenCan()` and Spatie permissions on all 8 endpoints, and mapped abilities from Spatie permissions in `AuthController::abilitiesForUser()`.
4. **Missing Login & Portal OTP Rate Limiting**: Added `throttle:login` and `throttle:portal-otp` (5 attempts/min per identifier+IP) in `AppServiceProvider`, `routes/web.php`, and `routes/api.php`.
5. **Deactivated Users Retained Web Sessions**: Added `! $user->is_active` logout guard in `EnforceSessionTimeout`.
6. **Global Audit Log Exposure**: Added `company_id` to `activity_log` (`2026_12_24_000001_add_company_id_to_activity_log_table.php`), auto-populated on `Activity::creating`, and scoped `AuditLogsPage`.
7. **Portal Session & Cross-Company Hardening (`PortalController`)**: Regenerated session on `verifyOtp()`, invalidated prior unverified OTPs, and enforced `portal_company_id` check in `supplierDashboard()` & `customerDashboard()`.
8. **Broken `/admin` Link & Role Access Drift**: Replaced `/admin` in `top-bar.blade.php` with `route('settings.centre')`, scoped `RolePermissionMatrixPage` to `roles.view`/`roles.update`, and scoped `AdjustmentRulesPage` & `VehicleProfitReportPage` to `Super Admin`, `Owner`, and `Munim`.

---

## 3. Changed & Created Files

- `app/Http/Controllers/Api/V1/AuthController.php`
- `app/Http/Controllers/Api/V1/SyncController.php`
- `app/Http/Controllers/Portal/PortalController.php`
- `app/Http/Middleware/EnforceSessionTimeout.php`
- `app/Livewire/Admin/AuditLogsPage.php`
- `app/Livewire/Pages/AdjustmentRulesPage.php`
- `app/Livewire/Pages/RolePermissionMatrixPage.php`
- `app/Livewire/Pages/VehicleProfitReportPage.php`
- `app/Providers/AppServiceProvider.php`
- `config/sanctum.php`
- `database/migrations/2026_12_24_000001_add_company_id_to_activity_log_table.php`
- `resources/views/layouts/partials/sidebar.blade.php`
- `resources/views/livewire/layout/top-bar.blade.php`
- `routes/api.php`
- `routes/web.php`
- `tests/Feature/AuthAndSecurityAuditTest.php`
- `docs/qa/STEP_01_SECURITY.md` (and `docs/qa/STEP_01_AUTH_SECURITY_REPORT.md`)

---

## 4. Test Results

- **`tests/Feature/AuthAndSecurityAuditTest.php`**: `8 passed (63 assertions)` in `12.13s`.
- **Full Pest Suite (`php vendor/bin/pest --compact`)**: `104 passed, 1 skipped` (`1,136 assertions`, `218.76s`) prior to adding the 8th test in `AuthAndSecurityAuditTest.php` (total now `105 passed` including the new device management test).
- **Live Browser & API Verification**: Confirmed `/login`, `/register` (`404`), `/dashboard`, `/settings`, `/settings/audit-logs`, logout, and live `POST /api/v1/auth/login` OTP bypass rejection (`HTTP 422`).

---

## 5. Remaining Blockers / Production Notes

1. Set `SESSION_SECURE_COOKIE=true`, `APP_ENV=production`, and `APP_DEBUG=false` behind HTTPS in production `.env`.
2. Backfill `company_id` on pre-migration `activity_log` rows if running multi-tenant on historical data.
3. Consider disabling `/portal/*` routes if external party OTP login is not needed.
