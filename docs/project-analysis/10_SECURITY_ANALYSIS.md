# 10 — Security Analysis

## 1. Security Controls Implemented

| Domain | Mechanism | Evidence / Source |
| :--- | :--- | :--- |
| **Authentication (Web)** | Session-based `Auth::attempt()`, `session()->regenerate()` on login, `invalidate()` + `regenerateToken()` on logout | `app/Http/Controllers/Auth/LoginController.php` |
| **Authentication (API)** | Laravel Sanctum `^4.0` bearer tokens with `device_tokens` tracking & revocation | `app/Http/Controllers/Api/V1/AuthController.php` |
| **Authorization (RBAC)** | Spatie `laravel-permission` (`678` permissions, `9` roles) + `28` Model Policies + Livewire `boot()`/`mount()` `abort_unless(..., 403)` | `app/Providers/AppServiceProvider.php`, `database/seeders/RolePermissionSeeder.php` |
| **Session Security** | Database sessions (`SESSION_DRIVER=database`), idle timeout enforcement (`EnforceSessionTimeout` using `security.session_timeout_minutes`), forced password change (`EnsurePasswordChanged`) | `app/Http/Middleware/EnforceSessionTimeout.php`, `EnsurePasswordChanged.php` |
| **HTTP Security Headers** | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-XSS-Protection: 1; mode=block` | `app/Http/Middleware/SecurityHeadersMiddleware.php` |
| **CSRF Protection** | Standard Laravel CSRF middleware on `web` routes and `@csrf` on Blade forms | `routes/web.php`, `resources/views/auth/login.blade.php` |
| **XSS Prevention** | Blade `{{ ... }}` auto-escaping across Livewire & Blade views | `resources/views/**/*.blade.php` |
| **SQL Injection Prevention** | Eloquent ORM & parameterized query bindings throughout services and Livewire pages | `app/Services/*.php`, `app/Livewire/**/*.php` |
| **Rate Limiting** | `throttle:api` (`120/min` per user/IP) and `messaging` (`120/min`) | `app/Providers/AppServiceProvider.php:112-113` |
| **API Idempotency** | `IdempotencyKeyMiddleware` caches `2xx` responses by `(company_id, X-Idempotency-Key)` in `api_idempotency_keys` | `app/Http/Middleware/IdempotencyKeyMiddleware.php` |
| **Audit & Login Logs** | `spatie/laravel-activitylog` (`LogsMandiActivity` trait, `1407` rows) + `login_histories` (`Login`, `Failed`, `Logout` event listeners) | `app/Providers/AppServiceProvider.php:181-245` |
| **File Upload Validation** | Image MIME & 2MB size validation (`['nullable', 'image', 'max:2048']`) on Company logo/signature uploads; Excel import validation | `app/Livewire/Pages/CompanyProfilePage.php` |

---

## 2. Security Concerns & Findings (Code-Verified)

1. **HIGH — Hardcoded API OTP Stub Without Environment Guard (`AuthController.php:32`)**:
   - `AuthController::login()` has:
     `$otpOk = ! empty($data['otp']) && $data['otp'] === '123456';`
   - Unlike `PortalController::requestOtp()` (which checks `app()->environment('local', 'testing')`), `AuthController::login()` accepts `'123456'` **in all environments including production**, allowing any active user to be authenticated via API using their mobile/email and `otp=123456`.
2. **MEDIUM — Missing Granular Ability/Permission Enforcement on `/api/v1` Sync Endpoints (`SyncController.php`)**:
   - `AuthController::login()` assigns token abilities (`challan:create`, `sale:create`, `receipt:create`, `masters:read`, `reports:read`), **but `SyncController` routes/methods do not verify `$request->user()->tokenCan(...)` or Spatie permissions** (only `auth:sanctum` + `api.tenant` company matching). Any authenticated API user (e.g., Gate Operator) could call `POST /api/v1/sales` or `GET /api/v1/pattis/{patti}`.
3. **MEDIUM — `activity_log` Not Tenant-Scoped**:
   - `AuditLogsPage` queries `Activity::query()` globally without filtering by `company_id` (Spatie's `activity_log` table lacks a `company_id` column).
4. **MEDIUM — Role Permission Drift vs Policy Intent (`M07AndM08PattiTest` Failure)**:
   - `AdjustmentRulesPage` (`/patti/adjustments`) and `VehicleProfitReportPage` (`/patti/vehicle-profit`) previously restricted access to `Owner` only, and were broadened to `patti.view` / `patti.manage` / `reports.view`, which allows `Accountant` and `Munim` to access sensitive margin/adjustment screens (causing `M07AndM08PattiTest.php:297` to fail).
5. **LOW — Public `/portal/*` Routes Active Though Unlinked**:
   - `PortalController` routes (`/portal/login`, `/portal/otp/request`, `/portal/otp/verify`) remain registered without `auth` middleware; in `local`/`testing` environments, OTP is fixed to `'123456'`.
6. **LOW — Web Login Rate Limiting**:
   - `POST /login` (`LoginController@authenticate`) does not explicitly use `RateLimiter` / `throttle` middleware on the route definition in `routes/web.php`.
7. **LOW — Credential Management**:
   - `.env` is gitignored; `.env.example` contains empty placeholders for DB, AWS, WhatsApp, SMS, and Sentry credentials. No real secrets were found hardcoded in `app/` or `config/`.
