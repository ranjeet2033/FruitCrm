# 04 — Backend Architecture & REST API Documentation

## 1. Backend Architecture

### Controllers (`app/Http/Controllers/`)
- **Auth**: `LoginController`, `ForcePasswordChangeController`, `RegisterController` (currently unused because `/register` is commented out).
- **Onboarding & Context**: `SetupWizardController`, `ContextController` (`switchLocale`, `switchBranch`, `switchFinancialYear`), `ModulePlaceholderController`.
- **Print & Export**:
  - `Inward\ChallanPrintController`
  - `Sales\SalePrintController`
  - `Pos\RetailPosPrintController`
  - `Patti\PattiPrintController`
  - `Crates\CrateStatementPdfController`
  - `Billing\CustomerBillingPrintController`
  - `Payroll\PayslipPdfController`
  - `Reports\ReportExportController`
  - `Tax\ComplianceExportController`
- **Portal**: `Portal\PortalController` (OTP-based supplier/customer read-only dashboard).
- **API v1**: `Api\V1\AuthController`, `Api\V1\SyncController`.

### Services (`app/Services/` — 45 files)
- **Core Accounting & Period Control**: `PostingService`, `AccountService`, `AccountingReportService`, `DayCloseService`, `YearEndClosingService`, `DateLockService`, `FinancialYearService`, `NumberSeriesService`, `ChequeAndBankService`, `ExpenseService`.
- **Mandi Operations**: `ChallanService`, `LotManagementService`, `StockService`, `StockReportService`, `SaleService`, `RetailPosService`, `PattiService`, `AdjustmentService`, `ChargeService`, `CrateService`, `CollectionService`, `SupplierFinanceService`.
- **Masters & Setup**: `MasterDataService`, `MasterImportService`, `PartyService`, `CompanyService`, `ContextService`, `SettingService`, `SetupWizardService`, `MultiBranchService`.
- **People, Security & Comms**: `PayrollAndLabourService`, `RolePermissionService`, `UserSecurityService`, `MessagingService` (`LogMessageProvider`, `WhatsAppBusinessCloudProvider`, `SmsGatewayProvider`), `SendMessageJob`.
- **Tax, Print, Backup, AI & Licensing**: `TaxService`, `TaxExportService`, `Tax\FakeGspClient`, `PrintService`, `BackupAndImportService`, `Ai\RuleBasedAiHelper`, `LicenceService`.

### Scheduled Tasks (`routes/console.php`)
| Command | Schedule | Purpose |
| :--- | :--- | :--- |
| `mandi:backup-run` | Daily at `02:00` | Calls `BackupAndImportService::createBackup()` to generate full DB backup ZIP. |
| `mandi:daily-owner-summary` | Daily at `21:00` | Calls `MessagingService::sendDailyOwnerSummary($company->id)` for active companies. |
| `mandi:backup-restore {zipPath}` | Manual CLI | Restores database from backup ZIP (`BackupAndImportService::restoreFromZip()`). |

---

## 2. REST API Documentation (`/api/v1`)

Base prefix: `/api/v1` (`routes/api.php`), rate-limited via `throttle:api` (120 requests/minute).

### Public / Auth Endpoints
| Method | Endpoint | Purpose | Auth | Validation / Notes |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/openapi.json` | Returns OpenAPI 3.0.3 JSON spec | Public | `SyncController@openApi` |
| `POST` | `/api/v1/auth/login` | Mobile/Email + Password or OTP login, issues Sanctum token & creates `device_tokens` row | Public | Validates `mobile` (required), `password`, `otp`, `device_name`, `platform`. **Note**: accepts hardcoded stub OTP `'123456'`. |

### Authenticated Endpoints (`auth:sanctum` + `api.tenant`)
| Method | Endpoint | Purpose | Middleware / Scoping | Request / Response |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/logout` | Revokes current Sanctum token & marks `device_tokens.is_active = false` | `auth:sanctum`, `api.tenant` | Returns `{"status": "ok"}` |
| `GET` | `/api/v1/devices` | Lists `device_tokens` for authenticated user | `auth:sanctum`, `api.tenant` | Returns user's registered devices |
| `DELETE` | `/api/v1/devices/{id}` | Revokes specific device token & deletes Sanctum token | `auth:sanctum`, `api.tenant` | Scoped by `user_id` |
| `POST` | `/api/v1/push/register` | Upserts FCM/WebPush `push_token` on `device_tokens` | `auth:sanctum`, `api.tenant` | Validates `push_token` (required), `device_name` |
| `GET` | `/api/v1/masters/{type}` | Incremental master sync (`?updated_since=ISO8601`) | `auth:sanctum`, `api.tenant` | Supported types: `items` (limit 500), `parties` (limit 500), `areas`, `vehicles` |
| `GET` | `/api/v1/dashboard/summary` | Returns today's sales total, bill count, collections total, open lots count | `auth:sanctum`, `api.tenant` | Scoped by `TenantContext::companyId()` |
| `GET` | `/api/v1/stock/lots` | Returns up to 200 open lots (`balance_weight > 0`) with item & supplier | `auth:sanctum`, `api.tenant` | Scoped by `company_id` |
| `GET` | `/api/v1/customers/{party}/ledger` | Returns party details, outstanding balance, and crate balance | `auth:sanctum`, `api.tenant` | Asserts `$party->company_id === TenantContext::companyId()` (403 otherwise) |
| `GET` | `/api/v1/pattis/{patti}` | Returns Patti with `supplier`, `lines`, `charges` | `auth:sanctum`, `api.tenant` | Asserts `$patti->company_id === TenantContext::companyId()` (403 otherwise) |
| `POST` | `/api/v1/challans` | Creates inward challan via `ChallanService` | `auth:sanctum`, `api.tenant`, `idempotent` | Validates `date`, `lines` (min 1); supports `X-Idempotency-Key` |
| `POST` | `/api/v1/sales` | Creates sale via `SaleService` | `auth:sanctum`, `api.tenant`, `idempotent` | Validates `date`, `lines` (min 1); supports `X-Idempotency-Key` |
| `POST` | `/api/v1/receipts` | Creates collection receipt with optional GPS (`gps_lat`, `gps_lng`) | `auth:sanctum`, `api.tenant`, `idempotent` | Validates `date`, `party_id`, `amount >= 0.01`; supports `X-Idempotency-Key` |

### API Observations & Gaps
1. **Unused/Disconnected**: The web UI uses Livewire directly rather than `/api/v1/*`; `/api/v1/*` is designed for the mobile/PWA sync client (`M24MobilePwaTest.php`).
2. **Missing Granular Permission Checks on Sync Endpoints**: `SyncController` routes enforce `auth:sanctum` + `api.tenant` (company isolation) and Sanctum token abilities are stored on login, **but `SyncController` methods do not check `$request->user()->tokenCan(...)` or Spatie permissions** per endpoint.
3. **Hardcoded OTP Stub**: `AuthController::login()` line 32 accepts `'123456'` without an environment guard (`app()->environment('local', 'testing')`), which is a critical security concern if deployed to production as-is.
