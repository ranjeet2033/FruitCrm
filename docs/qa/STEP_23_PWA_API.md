# Step 23: Mobile PWA & REST API QA Report

**Date:** 2026-12-24  
**Modules:** REST API v1 (`/api/v1/*` — 14 endpoints), Sanctum Auth & Device Management (`AuthController`), Master Sync & Transactions (`SyncController`), Tenant & Idempotency Middleware (`SetApiTenantContextMiddleware`, `IdempotencyKeyMiddleware`), Mobile PWA (`/pwa`, `public/manifest.json`, `public/sw.js`)  
**Status:** Verified via Pest Automated Tests (Live Browser PWA Install/Offline UI: `NOT TESTED` due to `429 RESOURCE_EXHAUSTED` on browser subagent)

---

## 1. All 14 API Endpoints Audited

1. `GET /api/v1/openapi.json` — OpenAPI 3.0.3 spec (updated to document all 14 endpoints)
2. `POST /api/v1/auth/login` — Mobile/email + password login, Sanctum token + `abilities` + `DeviceToken` creation, rate-limited (`throttle:login`)
3. `POST /api/v1/auth/logout` — Revokes current Sanctum token and deactivates `DeviceToken`
4. `GET /api/v1/devices` — Lists authenticated user's `DeviceToken` records
5. `DELETE /api/v1/devices/{id}` — Revokes device and deletes its Sanctum token (user-scoped)
6. `POST /api/v1/push/register` — Registers `push_token` in `device_tokens`
7. `GET /api/v1/masters/{type}` — Incremental sync (`items`, `parties`, `areas`, `vehicles`) with `?updated_since=`, `404` on unknown type
8. `GET /api/v1/dashboard/summary` — Company-scoped daily KPIs
9. `GET /api/v1/stock/lots` — Open lots with `balance_weight > 0`
10. `GET /api/v1/customers/{party}/ledger` — Party outstanding & crate balance (`404` cross-company via `BelongsToCompany`)
11. `GET /api/v1/pattis/{patti}` — Supplier Patti details (`404` cross-company)
12. `POST /api/v1/challans` — Idempotent challan creation
13. `POST /api/v1/sales` — Idempotent sale creation
14. `POST /api/v1/receipts` — Idempotent receipt creation

---

## 2. Issues Found & Fixes Implemented

### Issue 1: `SyncController::createChallan()` Stripped Line Fields During Validation
- **File:** [SyncController.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Controllers/Api/V1/SyncController.php)
- **Root Cause:** Adding nested `lines.*.supplier_id` / `item_id` / `store_id` rules and passing `$data['lines']` to `ChallanService::saveChallan()` caused Laravel's `$request->validate()` to strip unvalidated line keys (`qty_units`, `gross_weight`, `tare_weight`, `purchase_mode`, etc.), resulting in `422` errors.
- **Fix:** Passed `$request->input('lines', [])` after validating company-scoped foreign keys (`supplier_id`, `item_id`, `store_id`, `vehicle_id`) and `customer_id`/`party_id` in `createSale()` and `createReceipt()`.

### Issue 2: `IdempotencyKeyMiddleware` Endpoint Collision & `500` Unique Constraint Crash
- **File:** [IdempotencyKeyMiddleware.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Middleware/IdempotencyKeyMiddleware.php)
- **Root Cause:** Looking up `api_idempotency_keys` by `(company_id, idempotency_key)` without checking `endpoint` returned the cached response of one endpoint (e.g. `/sales`) when the same key was sent to another endpoint (e.g. `/receipts`), or threw a `500` unique constraint violation.
- **Fix:** Added an endpoint check returning `409 Conflict` (`Idempotency key already used for a different endpoint.`) when mismatched, and used `ApiIdempotencyKey::firstOrCreate()` to handle concurrent duplicate writes safely.

### Issue 3: `PeriodLockedException` Returned HTTP `500` in JSON API
- **File:** [PeriodLockedException.php](file:///c:/xampp/htdocs/FruitCrm/app/Exceptions/PeriodLockedException.php)
- **Root Cause:** `PeriodLockedException` lacked a `render()` method, causing locked-date / closed-FY API requests to return `500` instead of `422`.
- **Fix:** Added `render(Request $request)` returning `422` JSON (`status: 'error'`, `message`) for `api/*` and JSON requests.

### Issue 4: Outdated OpenAPI Specification (`SyncController::openApi()`)
- **File:** [SyncController.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Controllers/Api/V1/SyncController.php)
- **Root Cause:** `/api/v1/openapi.json` documented only 10 of 14 endpoints and still referenced removed `/OTP` login.
- **Fix:** Updated `openApi()` to document all 14 endpoints accurately (`Login with mobile/email + password`).

---

## 3. Automated Test Verification

Ran `php vendor/bin/pest tests/Feature/PwaAndApiAuditTest.php tests/Feature/M24MobilePwaTest.php`:

- **Total:** `5 passed (75 assertions)` in `17.25s` (`0` failed, `0` skipped)
- **`Tests\Feature\PwaAndApiAuditTest`** (new regression suite):
  1. `all 14 API endpoints, OpenAPI spec, PWA files, and idempotency endpoint scoping work cleanly` — **PASS**
  2. `API enforces token abilities, expired tokens, cross-company IDOR, and date locks` — **PASS**
- **`Tests\Feature\M24MobilePwaTest`** (3 tests): **3 PASS** (5 offline receipts idempotency sync, supplier portal isolation, PWA shell `/pwa`, `manifest.json`, `sw.js`).

---

## 4. Browser & Offline Testing Status

- **Live Browser PWA Install & Offline Cache Testing:** `NOT TESTED` (browser subagent unavailable due to `429 RESOURCE_EXHAUSTED` quota limit). `GET /pwa` (`200 OK`), `public/manifest.json`, and `public/sw.js` were verified on disk and via HTTP test.

---

## 5. Files Created / Modified

- [SyncController.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Controllers/Api/V1/SyncController.php)
- [IdempotencyKeyMiddleware.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Middleware/IdempotencyKeyMiddleware.php)
- [PeriodLockedException.php](file:///c:/xampp/htdocs/FruitCrm/app/Exceptions/PeriodLockedException.php)
- [PwaAndApiAuditTest.php](file:///c:/xampp/htdocs/FruitCrm/tests/Feature/PwaAndApiAuditTest.php)
- [STEP_23_PWA_API.md](file:///c:/xampp/htdocs/FruitCrm/docs/qa/STEP_23_PWA_API.md)
