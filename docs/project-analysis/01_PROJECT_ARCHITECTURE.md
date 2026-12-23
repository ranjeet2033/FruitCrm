# 01 — Project Architecture (`FruitCRM / Mandi ERP`)

## 1. Project Overview

| Attribute | Details |
| :--- | :--- |
| **Project Name** | FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`) |
| **Domain** | Sabzi Mandi (Adhti / Commission Agent) & Wholesale/Retail Fruit Shop ERP |
| **Primary Users** | Mandi Owners, Munims (Clerks/Accountants), Gate Operators, Sale Operators, Collection Agents (Ugrahi), Salesmen, Cashiers |
| **Current Stage** | Active Feature-Complete Development / Pre-Production Hardening (M01–M28 implemented; Filament removed in favor of pure Livewire 4 + Tailwind CSS) |
| **Languages** | Bilingual English (`en`) & Hindi (`hi` — Devanagari via `@fontsource/noto-sans-devanagari`) |
| **Currency & Formats** | INR (`Rs.`), Indian numbering (`1,23,456.00`), `dd-mm-yyyy` dates |

### Business Model
Single-company or multi-company **Sabzi Mandi Commission Agency (Adhti)** & **Fruit Wholesale/Retail** operations:
- Farmers/Suppliers send produce via **Inward Challans** (truck/vehicle, freight, advances, crate tracking).
- Produce is split into **Lots** and sold via **Quick Sale / Auction (Boli) POS** or **Retail Shop POS** (with FIFO/auto-oldest lot allocation).
- **Supplier Patti (Account Sale)** settles net payable to farmers after deducting commission, mandi fee, hammali, freight, supplier advances/loans, and optional **Adjustment Rules** (weight/rate adjustments).
- **Collection (Ugrahi)** tracks buyer receivables, route-wise agent targets, GPS-tagged receipts, cheques, and bad-debt write-offs.
- **Double-Entry Accounting** posts vouchers (`PostingService`) into a Chart of Accounts, Cash/Bank Day Books, Trial Balance, P&L, Balance Sheet, Day Close, and Year-End Closing.

---

## 2. Technology Stack & Versions

| Layer | Technology | Version / Constraint | Source |
| :--- | :--- | :--- | :--- |
| **Runtime** | PHP | `8.2.12` (`^8.2` in `composer.json`) | `composer.json` |
| **Backend Framework** | Laravel Framework | `12.77.0` (`^12.0`) | `composer.json` |
| **UI / Reactive Layer** | Livewire | `^4.4` | `composer.json` |
| **CSS / JS Bundling** | Tailwind CSS + Vite + Alpine.js (via Livewire 4) | Tailwind `^4.0.0`, Vite `^7.0.7` | `package.json` |
| **Fonts** | Noto Sans (Latin) & Noto Sans Devanagari | `^5.3.1` / `^5.3.2` | `package.json`, `resources/css/app.css` |
| **Auth / API Tokens** | Laravel Sanctum | `^4.0` | `composer.json` |
| **RBAC** | Spatie Laravel Permission | `^6.0` | `composer.json` |
| **Audit Trail** | Spatie Laravel Activitylog | `^4.0` | `composer.json` |
| **PDF Generation** | Barryvdh Laravel DomPDF | `^3.0` | `composer.json` |
| **Excel / CSV** | Maatwebsite Excel | `^3.1` | `composer.json` |
| **Backups** | Spatie Laravel Backup | `^9.0` | `composer.json` |
| **Testing** | Pest PHP + PHPUnit | Pest `^3.0`, PHPUnit `^11.5.50` | `composer.json` |
| **Database (Live/Dev)** | MySQL (`mandi_erp`) | 124 tables | `.env.example`, `schema.json` |
| **Database (Tests)** | SQLite `:memory:` | Configured in `phpunit.xml` | `phpunit.xml` |

> **Architectural Note:** Earlier milestones included Filament admin stubs, which were removed from `composer.json` and routes in favor of a unified **Livewire 4 + Tailwind CSS v4** workspace (`layouts.app`).

---

## 3. Architectural Patterns

### Service-Oriented Business Logic (`app/Services/`)
- Controllers and Livewire components remain thin; transactional business rules reside in **45 Service classes** (`app/Services/*.php`).
- Financial and stock mutations execute inside `DB::transaction(...)` using `bcmath` / `decimal(14,2)` money, `decimal(12,3)` weights, and `decimal(12,2)` rates.
- Posted accounting vouchers are immutable (cancellation creates a reversal voucher rather than hard-deleting records).
- Financial year and date locks (`DateLockService`, `FinancialYearService`) are enforced in backend services.

### Multi-Tenancy & Context Scoping (`app/Support/TenantContext.php`, `app/Traits/`)
- Global query scoping via `BelongsToCompany` (`company_id` global scope), `BelongsToBranch`, and `BelongsToFinancialYear`.
- Audit attribution (`created_by`, `updated_by`, `softDeletes`) via `HasAuditFields` and activity logging via `LogsMandiActivity`.
- Web requests resolve context from session (`current_company_id`, `current_branch_id`, `current_financial_year_id`); API requests resolve context via `SetApiTenantContextMiddleware`.

### Request Lifecycle & Middleware (`bootstrap/app.php`)
- **Web Stack**: `SetUserLocale` + `SecurityHeadersMiddleware` appended globally; authenticated routes apply `auth`, `session.timeout` (`EnforceSessionTimeout`), and `password.changed` (`EnsurePasswordChanged`).
- **API Stack (`/api/v1`)**: `throttle:api` (120 req/min), `auth:sanctum`, `api.tenant` (`SetApiTenantContextMiddleware`), and `idempotent` (`IdempotencyKeyMiddleware` using `X-Idempotency-Key` header).

---

## 4. Directory Structure

```text
FruitCrm/
├── app/
│   ├── Contracts/                  # 3 interfaces (AiHelperInterface, GspClientInterface, MessageProviderInterface)
│   ├── Enums/                      # 42 PHP Enums (ModuleKey, PermissionAction, PartyType, VoucherType, etc.)
│   ├── Exceptions/                 # 1 custom exception handler/class
│   ├── Exports/                    # 3 Maatwebsite Excel export classes (ArrayExport, etc.)
│   ├── Helpers/                    # 1 helper file (money(), dmy(), current_financial_year_id(), etc.)
│   ├── Http/
│   │   ├── Controllers/            # Web, Auth, Billing, Crates, Inward, Patti, Payroll, Portal, Pos, Reports, Sales, Tax, Api/V1
│   │   ├── Middleware/             # 6 custom middlewares (SecurityHeaders, SessionTimeout, PasswordChanged, ApiTenant, Idempotency, SetUserLocale)
│   │   ├── Requests/               # FormRequests (Auth\LoginRequest, SetupWizardRequest, etc.)
│   │   └── Resources/Api/          # 2 API JSON Resources (ItemResource, PartyResource)
│   ├── Imports/                    # 1 Excel import class
│   ├── Jobs/                       # 1 queued job (SendMessageJob)
│   ├── Livewire/
│   │   ├── Admin/                  # 7 admin pages (Users, Branches, FinancialYears, DateLocks, NumberSeries, AuditLogs, LoginHistories)
│   │   ├── Collection/             # 2 pages (FastReceiptPage, CollectionAgentMobilePage)
│   │   ├── Components/             # 1 shared Livewire component
│   │   ├── Dashboard/              # 1 DashboardPage
│   │   ├── Inward/                 # 2 pages (ChallanEntry, ChallanRegister)
│   │   ├── Layout/                 # 1 TopBar component
│   │   ├── Masters/                # 7 master pages (Parties, Items, Vehicles, Salesmen, ChargeMasters, RateLists, SimpleMasterPage)
│   │   ├── Pages/                  # 30 feature Livewire pages (Patti, Stock, Crates, Accounts, Expenses, Staff, Reports, Compliance, Messaging, Settings, etc.)
│   │   ├── Pos/                    # 1 RetailPosPage
│   │   └── Sales/                  # 2 pages (QuickSaleEntry, SaleRegister)
│   ├── Models/                     # 107 Eloquent models
│   ├── Policies/                   # 28 Authorization policies registered in AppServiceProvider
│   ├── Providers/                  # AppServiceProvider (Gate::before, policies, DI bindings, auth event listeners, rate limiters)
│   ├── Reports/Definitions/        # 3 Report definition classes
│   ├── Services/                   # 40 root services + 5 integration sub-services (Ai, Messaging, Tax)
│   ├── Support/                    # 5 utilities (TenantContext, PermissionRegistry, NumberSeries, Setting, QrCodeSvg)
│   ├── Traits/                     # 5 traits (BelongsToCompany, BelongsToBranch, BelongsToFinancialYear, HasAuditFields, LogsMandiActivity)
│   └── View/Components/            # 1 Blade component class
├── config/                         # Laravel configs + mandi.php
├── database/
│   ├── migrations/                 # 34 migration files producing 124 MySQL tables
│   └── seeders/                    # RolePermissionSeeder, MandiFoundationSeeder, PrintFormatSeeder, etc.
├── lang/                           # Bilingual translations (lang/en/, lang/hi/)
├── public/                         # Public assets, build/, images/mandi-auth-hero.jpg
├── resources/
│   ├── css/app.css                 # Tailwind v4 + custom form/table/accessibility/mobile rules
│   ├── js/app.js                   # Frontend JS + WebSerial/PWA helpers
│   └── views/                      # Blade layouts, partials, auth, setup, portal, livewire/*, print/pdf templates
├── routes/
│   ├── web.php                     # Web routes (auth, masters, inward, sales, patti, collection, stock, crates, accounts, reports, settings, portal)
│   ├── api.php                     # Versioned REST API (/api/v1/*)
│   └── console.php                 # Artisan commands & scheduled jobs (02:00 backup, 21:00 owner summary)
└── tests/
    ├── Feature/                    # 27 Feature test files (M01–M28, MunimPermissions, Integrity5000Transactions, etc.)
    └── Unit/                       # 3 Unit test files (ExampleTest, HelpersTest, MandiCalculationsTest)
```
