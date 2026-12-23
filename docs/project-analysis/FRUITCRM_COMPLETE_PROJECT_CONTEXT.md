# FruitCRM (Mandi ERP) — Complete AI Handoff Context

> Self-contained technical & functional context for auditing, testing, and production-readiness planning. Generated from direct inspection of `c:\xampp\htdocs\FruitCrm`.

## 1. Identity & Stack
- **App**: `mandi-erp/mandi-erp` (Sabzi Mandi Adhti + Fruit Wholesale/Retail ERP)
- **Versions**: PHP `8.2.12`, Laravel `12.77.0`, Livewire `^4.4`, Tailwind CSS `^4.0`, Vite `^7.0.7`, Sanctum `^4.0`, Spatie Permission `^6.0`, Spatie Activitylog `^4.0`, Spatie Backup `^9.0`, DomPDF `^3.0`, Maatwebsite Excel `^3.1`, Pest `^3.0`.
- **UI**: Pure Livewire + Blade + Tailwind CSS (`layouts.app`, `sidebar.blade.php`, `TopBar`). Filament was removed. Bilingual `en` / `hi`.

## 2. Core Architecture Rules
- **Thin UI, Fat Services**: 45 services in `app/Services/` own all business logic inside `DB::transaction`.
- **Precision**: `decimal(14,2)` money, `decimal(12,3)` weights, `decimal(12,2)` rates.
- **Tenancy**: `BelongsToCompany`, `BelongsToBranch`, `BelongsToFinancialYear` global scopes driven by `TenantContext` (web session or `SetApiTenantContextMiddleware`).
- **Period & Immutability**: `DateLockService` & `FinancialYearService` block edits on locked dates/closed FYs. Accounting vouchers cancel via reversal vouchers (`PostingService`).
- **Scheduled Jobs (`routes/console.php`)**: `mandi:backup-run` (`02:00`), `mandi:daily-owner-summary` (`21:00`).

## 3. Modules & Routes Summary (121 Total Routes, 124 MySQL Tables)
1. **Auth & Setup**: `/login` (`LoginController`), `/setup` (`SetupWizardController`), `/password/force-change`, `/portal/login` (unlinked), `/register` (commented out).
2. **Dashboard**: `/dashboard` (`DashboardPage`).
3. **Masters**: `/masters/{parties,items,vehicles,salesmen,charge-masters,rate-lists,import}` + 15 simple master types (`/masters/{type}`, `/accounts/{type}`).
4. **Inward**: `/inward/challans`, `/inward/challans/create`, `/inward/challans/{challan}/edit`, `/inward/challans/{challan}/print/{format?}`.
5. **Sales & Retail POS**: `/sales/pos`, `/sales`, `/pos`, `/retail/manage`, `/billing`, plus print routes (`/sales/*/print`, `/pos/receipt/*`, `/billing/*`).
6. **Patti**: `/patti`, `/patti/adjustments`, `/patti/vehicle-profit`, `/patti/{patti}/print/*`.
7. **Collection**: `/collection/receipt`, `/collection/dashboard`, `/collection/agent`.
8. **Stock**: `/stock/lots`, `/stock/transfers`, `/stock/adjustments`, `/stock/reports`.
9. **Crates**: `/crates`, `/crates/reports`, `/crates/statement/{party}/pdf`.
10. **Accounts**: `/accounts/{vouchers,ledger,day-book,statements,cheques-bank,supplier-finance,day-close,year-end}`.
11. **Expenses**: `/expenses`.
12. **Staff & Payroll**: `/staff`, `/payroll/{payroll}/payslip/pdf`.
13. **Reports, Compliance & Messaging**: `/reports`, `/compliance`, `/tax/export/*`, `/messaging`.
14. **Settings & Admin**: `/settings`, `/settings/{company,branches,financial-years,date-locks,number-series,users,roles,print-designer,audit-logs,login-histories}`.
15. **API v1 (`/api/v1/*`)**: `openapi.json`, `auth/login`, `auth/logout`, `devices`, `push/register`, `masters/{type}`, `dashboard/summary`, `stock/lots`, `customers/{party}/ledger`, `pattis/{patti}`, `challans` (idempotent), `sales` (idempotent), `receipts` (idempotent).

## 4. Roles & Permissions
- `9` roles (`Super Admin`, `Owner`, `Manager`, `Accountant`, `Munim`, `Sale Operator`, `Gate Operator`, `Collection Agent`, `Salesman`), `678` permissions (`PermissionRegistry`), `28` Policies.
- `Gate::before` bypasses checks for `Super Admin` and `Owner` (except protected deletes).

## 5. Integrations & Mocks
- **Real (Config Required)**: `WhatsAppBusinessCloudProvider`, `SmsGatewayProvider`, `s3` backup disk, WebSerial weighing scale.
- **Mock / Local**: `LogMessageProvider` (default), `FakeGspClient` (hard-bound to `GspClientInterface`), `RuleBasedAiHelper` (local regex), `QrCodeSvg` (static UPI QR).

## 6. Verified Test Status & Blockers
- **Pest Suite (`php vendor/bin/pest --compact`)**: `96 passed, 1 failed, 1 skipped` (`1,079` assertions, `207.76s`).
- **Failing Test**: `M07AndM08PattiTest:297` (`Accountant` gets `200` instead of `403` on `/patti/adjustments` and `/patti/vehicle-profit`).
- **Security Blockers**:
  1. `AuthController::login()` accepts hardcoded OTP `'123456'` in all environments.
  2. `SyncController` endpoints do not check Sanctum `tokenCan` or Spatie permissions.
  3. `activity_log` has no `company_id` column.
  4. `top-bar.blade.php:184` has a dead `/admin` link (`404`).
