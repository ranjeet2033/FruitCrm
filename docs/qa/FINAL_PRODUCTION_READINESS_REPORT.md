# FruitCRM / Mandi ERP — Final Production Readiness Audit Report

**Date:** 2026-12-24  
**Auditor:** Antigravity QA & Security Audit  
**Repository Branch:** `master`  
**Audit Coverage:** Steps 01–28 (`docs/qa/STEP_01_*.md` through `docs/qa/STEP_28_PERFORMANCE.md`)

---

## 1. Executive Summary & Final Production Readiness Decision

> **DECISION: CONDITIONALLY PRODUCTION-READY (Core ERP, Accounting, Stock, Security & Multi-Tenancy Verified; External Third-Party Gateways & Physical Hardware Pending Configuration/Verification)**

- **Core ERP, Financial Integrity, Stock Integrity, RBAC & Multi-Tenancy:** **VERIFIED & READY**
  - All critical security, RBAC, IDOR, financial double-entry, stock reconciliation, crate reconciliation, period-lock, and multi-tenant isolation issues discovered across Steps 01–28 have been resolved and covered by regression tests.
  - Complete Pest automated suite: **`161 passed, 0 failed, 1 intentionally skipped` (`2,025 assertions`) in `620.87s`**.
  - Isolated MySQL 30-day end-to-end simulation (`mandi_erp_qa`): **Trial Balance diff = `0.00` (`Dr = Cr = 2,050,375.00`)**, **Stock diff = `0.000 kg` (`175,000.000 kg`)**, **Unbalanced vouchers = `0`**.
- **Pre-Go-Live Environment & External Configuration Gates (Must Complete Before Production Cutover):**
  1. Set `APP_ENV=production` and `APP_DEBUG=false` in production `.env` (currently `local` / `true` in dev workspace).
  2. Configure production queue worker (`php artisan queue:work --tries=3`) and cron scheduler (`* * * * * php artisan schedule:run`).
  3. Configure optional external integrations if required: Live GSP (`E-Invoice`/`E-Way`), WhatsApp Cloud (`MANDI_WA_*`), SMS Gateway (`MANDI_SMS_*`), Cloud Backup (`AWS_*`), and physical hardware (80mm thermal printer, WebSerial scale).

---

## 2. Metrics Summary

| Metric | Observed Value | Notes |
|---|---|---|
| **QA Reports Generated** | `29` files (`STEP_01`–`STEP_28`) | Stored in `docs/qa/` |
| **Livewire Components** | `54` components | Audited across Steps 01–28; `60+` routes verified in `en` & `hi` (`UiUxAllScreensAuditTest`) |
| **Registered Reports** | `84` reports | All 84 verified for pagination, totals, Excel & PDF export (`M21ReportsTest`) |
| **REST API v1 Endpoints** | `14` endpoints | Documented in `/api/v1/openapi.json` & verified (`PwaAndApiAuditTest`) |
| **Roles / Permissions** | `9` roles / `678` permissions | Verified across Steps 01, 03, and `RolePermissionsMatrixTest` |
| **Complete Pest Suite** | **`161 passed, 1 skipped, 0 failed`** | **`2,025 assertions`**, `620.87s`. Skipped: `RegisterTest` (`/register` intentionally disabled per user request). |
| **Frontend Production Build** | **PASS** (`vite build`) | `1.17s`, `62` modules transformed, `public/build/manifest.json` + Noto Sans / Devanagari fonts built |
| **Database Migrations** | `0` pending | `php artisan migrate:status` verified all migrations applied on `mandi_erp` & `mandi_erp_qa` |
| **Browser Subagent Clicking** | **Partial / Blocked (`429`)** | Browser subagent succeeded in Steps 01–02 (`final_step_8.png`, `final_step_32.png`), then hit `429 RESOURCE_EXHAUSTED` from Step 03 onward (`NOT TESTED` for live visual clicking in Steps 03–28). |

---

## 3. Security Audit Results (Steps 01, 03, 20–26)

- **Hardcoded API OTP Bypass Removed:** `/api/v1/auth/login` rejects invalid passwords and `123456` OTP bypasses; enforces `throttle:login` (`5/min`).
- **Sanctum & Device Management:** Tokens expire per `sanctum.expiration`, enforce token abilities (`masters:read`, `sales:create`, etc.) + Spatie permissions, and support revocation via `/api/v1/auth/logout` and `DELETE /api/v1/devices/{id}`.
- **Session & Inactive Users:** Web login enforces rate limiting, session regeneration, idle timeout auto-logout, `must_change_password`, and immediate logout of deactivated users on next request.
- **RBAC & Write Authorization:** Fixed missing write-permission guards (`authorizeWrite()`) on Livewire mutating actions across Masters, Compliance, Messaging, Settings, Branches, Financial Years, Date Locks, Number Series, Print Designer, Vouchers, Expenses, Payroll, and POS.
- **Audit Log & Tenant Isolation:** Added `company_id` column and global/report scoping to `activity_log`, scoped `withoutGlobalScope('company')` lookups to `TenantContext::companyId()`, prevented branch-restricted users from switching branches (`ContextService::switchBranch()`), and made API login tenant-aware for duplicate mobile numbers (`AuthController::login()`).

---

## 4. Database, Accounting & Stock Integrity Results (Steps 06–19, 27)

- **Isolated 30-Day MySQL Simulation (`mandi_erp_qa`):**
  - `2` companies, `5` branches, `50` suppliers, `100` customers, `50` items, `20` vehicles, `10` employees
  - `100` inward challans, `501` wholesale sales (`500` active + `1` cancelled), `500` retail sales, `50` supplier Pattis, `300` receipts, `60` crate returns, `5` stock transfers, `10` expenses, `10` payroll runs, `1` supplier advance, `1` day close
  - **Trial Balance:** `Dr = 2,050,375.00`, `Cr = 2,050,375.00` (**Difference = `0.00`**)
  - **Stock Reconciliation:** `Lots = 175,000.000 kg`, `Stock Ledger = 175,000.000 kg` (**Difference = `0.000 kg`**)
  - **Unbalanced Vouchers:** `0`
- **5,000-Transaction Stress Test (`Integrity5000TransactionsTest`):** **PASS** (`1 passed, 7 assertions`, `75.19s`).
- **Period Locks & Year-End Closing (`PeriodClosingAuditTest`):** Negative cash denominations rejected; FY closing uses atomic `lockForUpdate()`; locked dates and closed FYs block postings in Web, Livewire, and API (`422` JSON via `PeriodLockedException::render()`).

---

## 5. Performance & Build Verification (Step 28)

- **Dashboard Optimization (`DashboardPage.php`):** Reduced render queries from `32` (`117.27 ms`) to `24` (`91.54 ms`) on `mandi_erp_qa`.
- **Peak PHP Memory:** `48 MB` | **Queue (`mandi_erp_qa`):** `0` failed jobs, `0` pending jobs.
- **Storage Writable:** `yes` (`storage/` writable).
- **Frontend Production Build:** `vite build` passed in `1.17s` (`public/build/manifest.json` + CSS/JS/Devanagari font assets).

---

## 6. Pending Configurations & Blocked / Untested Items

| Item | Status | Required Action |
|---|---|---|
| Production `.env` (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, DB credentials) | **Pending Configuration** | Update `.env` on production host and run `php artisan config:cache route:cache view:cache`. |
| Queue Worker & Cron Scheduler | **Pending Configuration** | Run Supervisor for `php artisan queue:work --tries=3` and cron for `php artisan schedule:run` (`mandi:daily-owner-summary` @ 21:00, `mandi:backup-run` @ 02:00). |
| Live NIC/IRP GSP (`E-Invoice`/`E-Way`) | **Configuration Required** | Currently `FakeGspClient` (`sandbox`, blocked in `production`). Bind live GSP client & configure `gst.gsp_client_id` / `secret`. |
| Live WhatsApp Cloud & SMS Gateway | **Configuration Required** | Currently `LogMessageProvider` (`driver=log`). Set `MANDI_MESSAGING_DRIVER` and `MANDI_WA_*` / `MANDI_SMS_*`. |
| Cloud Backup Storage (`S3` / `gdrive` / `ftp`) | **Configuration Required** | Local ZIP backups work; remote disks require credentials in `config/filesystems.php` / `.env`. |
| Email Messaging Channel & FCM/APNs Push Sender | **Incomplete** | `parties` table has no `email` column; `/api/v1/push/register` stores tokens, but no push dispatch job is wired. |
| Physical Hardware (80mm Thermal Printer, WebSerial Scale) | **Blocked (No Hardware)** | Requires physical devices attached in production/client environment. |
| Live Browser Visual Clicking (Steps 03–28) | **Not Tested (`429`)** | Browser subagent hit `429 RESOURCE_EXHAUSTED` after Step 02; verified via Livewire/HTTP/Pest tests instead. |

---

## 7. Deployment Checklist

1. Provision PHP 8.3+, MySQL 8+, Composer, Node 20+, and SSL/HTTPS.
2. Clone `master`, run `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
3. Configure `.env` (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `DB_*`, `SANCTUM_EXPIRATION`, optional `MANDI_*`).
4. Run `php artisan migrate --force`, `php artisan db:seed --class=RolePermissionSeeder --force`, `php artisan storage:link`.
5. Run `php artisan optimize` (`config:cache`, `route:cache`, `view:cache`).
6. Configure Supervisor (`queue:work`) and Cron (`schedule:run`), and verify `/health` returns HTTP `200 OK`.

---

## 8. QA Commit History (`master`)

All fixes, regression tests, and step reports (`STEP_01`–`STEP_28`) are committed on `master` (commits `88471da` through `498e984`), culminating in this final audit report.
