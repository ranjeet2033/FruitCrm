# 13 — Known Issues, Bugs & Production Readiness Gaps

## 1. Critical / High Severity Issues

1. **API OTP Backdoor Without Environment Guard (`app/Http/Controllers/Api/V1/AuthController.php:32`)**
   - `AuthController::login()` accepts `otp = '123456'` unconditionally in all environments, allowing passwordless API token issuance for any active user if deployed to production without fixing.
2. **Failing Automated Test — Patti Adjustment/Margin Access Conflict (`tests/Feature/M07AndM08PattiTest.php:297`)**
   - `AdjustmentRulesPage::canAccess()` and `VehicleProfitReportPage::canAccess()` allow `patti.view` / `reports.view`, which grants `Accountant` and `Munim` access (`200 OK`). `M07AndM08PattiTest` explicitly asserts `403 Forbidden` for `Accountant`, causing the suite to report `1 failed` (`96 passed, 1 failed, 1 skipped`). Product decision needed: either restrict these two screens to `Owner`/`Super Admin`/`Munim` (excluding `Accountant`) or update the test policy expectation.
3. **Mock GST E-Invoice & E-Way Bill Client (`app/Services/Tax/FakeGspClient.php`)**
   - `GspClientInterface` is hard-bound to `FakeGspClient` in `AppServiceProvider::register()`. Live GSTN/NIC E-Invoice & E-Way Bill generation is **not** connected to a real GSP.

---

## 2. Medium Severity Issues & Functional Gaps

4. **API Sync Endpoints Do Not Enforce Sanctum Token Abilities (`app/Http/Controllers/Api/V1/SyncController.php`)**
   - Tokens are issued with abilities (`challan:create`, `sale:create`, `receipt:create`, `masters:read`, `reports:read`), but `SyncController` only checks `auth:sanctum` and `api.tenant`. Any authenticated user role can invoke any sync endpoint for their company.
5. **Broken `/admin` Link in User Dropdown (`resources/views/livewire/layout/top-bar.blade.php:184`)**
   - Users with `admin.access` see a link to `/admin` (legacy Filament URL) which returns `404 Not Found` because Filament was removed.
6. **`activity_log` Table Lacks `company_id` Isolation (`app/Livewire/Admin/AuditLogsPage.php`)**
   - Spatie's `activity_log` table has no `company_id` column; in a multi-tenant deployment, `AuditLogsPage` exposes logs across all companies.
7. **Push Notification Sender Not Implemented (`POST /api/v1/push/register`)**
   - `device_tokens` stores `push_token`, but no FCM/WebPush dispatch service sends push notifications.
8. **Product Licence Limits Not Enforced at Runtime (`LicenceService` / `product_licences`)**
   - `max_users` and `max_devices` are stored in `product_licences`, but `UsersPage` and `AuthController` do not actively block exceeding those counts.

---

## 3. Low Severity & Configuration Gaps

9. **Messaging Drivers Default to `log` (`config/mandi.php`)**:
   - `WhatsAppBusinessCloudProvider` and `SmsGatewayProvider` require `.env` credentials; WhatsApp provider sends plain text only (no Meta approved template JSON structure).
10. **Web Login Route Lacks Explicit `throttle` Middleware (`routes/web.php:81`)**:
    - `POST /login` has no route-level rate limiter (unlike `/api/v1`).
11. **SQLite In-Memory Tests vs MySQL Production**:
    - Pest runs on SQLite `:memory:`, so MySQL strict-mode string length/type errors are not caught by CI unless tested on MySQL.
12. **Portal Routes Remain Active (`routes/web.php:71-78`)**:
    - `/portal/login` is unlinked from the staff login page for private ERP use, but its routes remain accessible if navigated to directly.
13. **Features Requiring Live Browser / Hardware Testing**:
    - WebSerial Weighing Scale (`MANDI_WEBSERIAL_ENABLED=true`) with physical serial kanta hardware.
    - Keyboard-first entry shortcuts (`Enter`, `F2`, `F3`, `F4`, `F5`, `Ctrl+K`) across `ChallanEntry`, `QuickSaleEntry`, and `RetailPosPage`.
    - Thermal `80mm` / `A5` / `A4` print layout alignment and Cheque calibration (`PrintDesignerPage`) on physical printers.
    - Mobile/tablet (`375px`–`768px`) visual QA across wide POS/register tables.
