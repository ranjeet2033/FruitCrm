# Step 01 — Authentication & Security Audit Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Audit Date**: 2026-12-24  
**Scope**: Complete Authentication, Authorization, API Security, Tenant Isolation, Portal OTP Security, Session/CSRF Hardening, and All 9 Seeded Roles.

---

## 1. Executive Summary

All 13 Authentication & Security audit areas were inspected in source code, tested against isolated SQLite `:memory:` QA databases via Pest, and verified in a live browser (`http://127.0.0.1:8000`). **Eight confirmed security/authorization/navigation defects** were identified, fixed, and covered by new regression tests (`tests/Feature/AuthAndSecurityAuditTest.php`). After all fixes, the full Pest test suite passed with **0 failures** (`104 passed, 1 skipped, 1,136 assertions` in `218.76s`).

---

## 2. Audit Checklist & Tested Features

| # | Audit Area | Browser / Automated Verification | Status |
| :-: | :--- | :--- | :---: |
| 1 | Staff login, logout & invalid credentials | Live browser (`/login` empty fields, invalid login error `"These credentials do not match our records."`, Owner login -> `/dashboard`, Sign Out -> `/login`) + `M01AndM02Test` | **PASS** |
| 2 | Inactive user login restrictions | `LoginController`, `AuthController`, and updated `EnforceSessionTimeout` (terminates active session if deactivated mid-session); verified in `AuthAndSecurityAuditTest` | **PASS** |
| 3 | Session timeout & forced password change | `EnforceSessionTimeout` & `EnsurePasswordChanged`; verified in `M01AndM02Test` | **PASS** |
| 4 | Login rate limiting & brute-force protection | Added `throttle:login` (5/min per identifier+IP) on `POST /login` & `POST /api/v1/auth/login`, and `throttle:portal-otp` (5/min) on `/portal/otp/*`; verified 429 response in `AuthAndSecurityAuditTest` | **PASS** |
| 5 | Remove hardcoded API OTP `'123456'` bypass | Removed stub from `Api\V1\AuthController::login()`; password now required; verified 401/422 in `AuthAndSecurityAuditTest` | **PASS** |
| 6 | Sanctum token generation, expiration & revocation | Configured `config/sanctum.php` `expiration` to `43200` min (30 days) + `expiresAt` on `createToken()`, verified logout/device revocation in `M24MobilePwaTest` & `AuthAndSecurityAuditTest` | **PASS** |
| 7 | Enforce token abilities & Spatie permissions on API | Added `SyncController::authorizeApi()` enforcing both `tokenCan()` and Spatie permissions on all 8 sync endpoints; verified `403` for Gate Operator / limited token in `AuthAndSecurityAuditTest` | **PASS** |
| 8 | Unauthorized access, IDOR & cross-company leakage | Verified `company_id` checks in `SyncController` & `PortalController` (`portal_company_id` check added to `supplierDashboard` & `customerDashboard`) | **PASS** |
| 9 | Tenant isolation in audit logs | Added `company_id` migration to `activity_log`, auto-populated via `Activity::creating`, scoped `AuditLogsPage` by `TenantContext::companyId()`; verified in `AuthAndSecurityAuditTest` & live browser | **PASS** |
| 10 | Supplier/Customer Portal OTP security | Added `throttle:portal-otp`, session regeneration on `verifyOtp()`, invalidation of prior unverified OTPs, and `portal_company_id` guard; verified in `M24MobilePwaTest` & `AuthAndSecurityAuditTest` | **PASS** |
| 11 | Fix broken `/admin` navigation link | Replaced `/admin` in `top-bar.blade.php` with `route('settings.centre')` (`/settings`); verified in live browser (`200 OK`) & `assertDontSee('href="/admin"')` | **PASS** |
| 12 | CSRF protection & secure session configuration | Verified `web` CSRF, `http_only = true`, `same_site = 'lax'`, `database` session driver, and `SecurityHeadersMiddleware` (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `X-XSS-Protection`) | **PASS** |
| 13 | Authentication & authorization for all 9 roles | Tested `Super Admin`, `Owner`, `Manager`, `Accountant`, `Munim`, `Sale Operator`, `Gate Operator`, `Collection Agent`, `Salesman` in `AuthAndSecurityAuditTest` | **PASS** |

---

## 3. Discovered Issues & Implemented Fixes

1. **Hardcoded API OTP Authentication Bypass (`Api\V1\AuthController::login()`)**
   - *Root Cause*: Line 32 accepted `$data['otp'] === '123456'` without an environment check, bypassing password authentication in all environments.
   - *Fix*: Removed the OTP stub completely and made `password` required (`Hash::check`).
2. **Sanctum Tokens Never Expired (`config/sanctum.php`)**
   - *Root Cause*: `'expiration' => null` left issued bearer tokens valid indefinitely.
   - *Fix*: Configured `'expiration' => env('SANCTUM_EXPIRATION') ? (int) env('SANCTUM_EXPIRATION') : 43200` and passed `$expiresAt` to `createToken()`.
3. **API Sync Endpoints Missing Token Ability & Permission Checks (`Api\V1\SyncController`)**
   - *Root Cause*: `/api/v1/*` endpoints only checked `auth:sanctum` and `api.tenant` without verifying `tokenCan()` or Spatie permissions.
   - *Fix*: Expanded `AuthController::abilitiesForUser()` from Spatie permissions and added `SyncController::authorizeApi()` on all 8 endpoints.
4. **Missing Login & OTP Brute-Force Rate Limiting (`AppServiceProvider`, `routes/web.php`, `routes/api.php`)**
   - *Root Cause*: `POST /login`, `POST /api/v1/auth/login`, and `/portal/otp/*` lacked strict brute-force rate limiters.
   - *Fix*: Added `RateLimiter::for('login', ...)` and `RateLimiter::for('portal-otp', ...)` (5 attempts/minute per identifier+IP).
5. **Deactivated Users Retained Active Web Sessions (`EnforceSessionTimeout`)**
   - *Root Cause*: `EnforceSessionTimeout` checked inactivity time but not `$user->is_active`.
   - *Fix*: Added immediate logout + session invalidation if `! $user->is_active`.
6. **Missing Tenant Isolation in Audit Logs (`activity_log` & `AuditLogsPage`)**
   - *Root Cause*: `activity_log` had no `company_id` column and `AuditLogsPage` queried globally.
   - *Fix*: Created migration `2026_12_24_000001_add_company_id_to_activity_log_table.php`, auto-set `company_id` in `AppServiceProvider::boot()` via `Activity::creating(...)`, and scoped `AuditLogsPage::buildQuery()` by `TenantContext::companyId()`.
7. **Broken `/admin` Link in User Dropdown (`top-bar.blade.php`)**
   - *Root Cause*: Legacy Filament `/admin` link remained after Filament removal, returning `404`.
   - *Fix*: Updated link to `route('settings.centre')` (`/settings`) gated by settings permissions/roles.
8. **Role Access Drift on `/settings/roles`, `/patti/adjustments`, and `/patti/vehicle-profit`**
   - *Root Cause*: `RolePermissionMatrixPage` allowed `staff.view`/`staff.manage` (exposing `/settings/roles` to `Manager`), while `AdjustmentRulesPage` & `VehicleProfitReportPage` allowed `patti.view`/`reports.view` (causing `M07AndM08PattiTest:297` to fail for `Accountant`).
   - *Fix*: Scoped `RolePermissionMatrixPage` strictly to `roles.view`/`roles.update` (and `Super Admin`/`Owner`), and scoped `AdjustmentRulesPage` & `VehicleProfitReportPage` to `Super Admin`, `Owner`, and `Munim` (with matching `sidebar.blade.php` filtering).
9. **Portal Session Hardening (`PortalController`)**
   - *Fix*: Added session regeneration on `verifyOtp()`, invalidated prior unverified OTPs for the party, and added `portal_company_id` verification in `supplierDashboard()` and `customerDashboard()`.

---

## 4. Changed & Created Files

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
- `docs/qa/STEP_01_AUTH_SECURITY_REPORT.md`

---

## 5. Verification Results

- **Live Browser QA (`http://127.0.0.1:8000`)**:
  - `/login` loaded (`200`), empty inputs verified, invalid credentials rejected with validation message, `/register` returned `404`, Owner login redirected to `/dashboard` (`200`), top-bar user menu showed `/settings` (no `/admin`), `/settings` and `/settings/audit-logs` loaded (`200`), and Sign Out returned cleanly to `/login` (`200`) with zero console errors.
- **Full Automated Test Suite (`php vendor/bin/pest --compact`)**:
  - **Result**: `104 passed, 1 skipped` (`1,136 assertions`, `218.76s`, exit code `0`).
  - *Skipped*: `tests/Feature/RegisterTest.php` (intentionally skipped because public `/register` is commented out).

---

## 6. Remaining Blockers / Recommendations for Production

1. **HTTPS Cookie Flag (`SESSION_SECURE_COOKIE=true`)**: Set `SESSION_SECURE_COOKIE=true` and `APP_ENV=production` / `APP_DEBUG=false` in production `.env` behind TLS.
2. **Legacy Historical `activity_log` Rows**: Existing pre-migration rows in `activity_log` have `company_id = NULL`; if deploying multi-tenant on an existing DB, backfill `company_id` before exposing historical audit logs.
3. **Public Portal Routes**: If the Supplier/Customer OTP portal (`/portal/*`) is not needed for your private ERP deployment, consider disabling those routes in `routes/web.php`.
