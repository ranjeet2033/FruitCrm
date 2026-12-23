# 00 — Master Project Report: FruitCRM / Mandi ERP

## Executive Summary

**FruitCRM / Mandi ERP** (`mandi-erp/mandi-erp`) is a bilingual (**English + Hindi**) **Sabzi Mandi (Adhti / Commission Agent) & Wholesale/Retail Fruit Shop ERP** built on **Laravel 12.77**, **PHP 8.2**, **Livewire 4.4**, **Tailwind CSS v4**, and **MySQL**.

The system covers the complete Mandi business lifecycle: **Master Data**, **Inward Challans & Lots**, **Wholesale Quick Sale / Auction (Boli) POS**, **Retail Shop POS**, **Supplier Patti (Account Sale) & Weight/Rate Adjustments**, **Ugrahi (Collection & Ageing)**, **Stock & Cold-Storage Transfers**, **Crate Ledger Management**, **Double-Entry Accounting & Financial Statements**, **Expenses**, **Staff Payroll & Hamal Labour**, **Reports & GST/e-NAM Compliance**, **Messaging**, and **Settings/Administration**.

---

## Project Metrics (Code-Verified)

| Metric | Verified Count | Source |
| :--- | :---: | :--- |
| **Core Functional Modules** | **15** | `ModuleKey` (13) + Auth/Portal + PWA/API |
| **Livewire Page Components** | **52** | `Admin` (7), `Collection` (2), `Dashboard` (1), `Inward` (2), `Masters` (7), `Pages` (30), `Pos` (1), `Sales` (2) |
| **Registered Routes** | **121** | `14` `/api/v1/*` API routes + `107` web/system/Livewire routes (`php artisan route:list --json`) |
| **Live MySQL Tables** | **124** | Verified on `mandi_erp` (`34` migrations applied) |
| **Eloquent Models** | **107** | `app/Models/*.php` |
| **Service Classes** | **45** | `40` in `app/Services/` + `5` integration sub-services |
| **Model Policies** | **28** | Registered in `AppServiceProvider::boot()` |
| **Seeded Roles & Permissions** | **9 roles / 678 permissions** | `RolePermissionSeeder` + `PermissionRegistry` |
| **Integrations** | **7** | WhatsApp Cloud, SMS Gateway, Log Messaging, FakeGspClient (mock), RuleBasedAiHelper, WebSerial, S3/Backup |
| **Automated Tests (`pest --compact`)** | **98 tests** | **96 passed**, **1 failed** (`M07AndM08PattiTest:297`), **1 skipped** (`RegisterTest`) — `1,079` assertions |

---

## Readiness Snapshot

- **Implemented & Verified Core**: Masters, Inward Challans, Lots/Stock, Wholesale & Retail POS, Patti, Crates, Collections, Double-Entry Accounting, Expenses, Staff/Payroll, Reports, Backups, and Bilingual UI are implemented and backed by passing feature tests.
- **Mock / Requires Configuration**: E-Invoice/E-Way Bill (`FakeGspClient` mock), WhatsApp/SMS (defaults to `log` driver), WebSerial scale (disabled by default), S3 backups (`.env` required), Push notifications (token storage only).
- **Critical Pre-Production Blockers**:
  1. Remove or environment-guard the hardcoded `'123456'` OTP stub in `Api\V1\AuthController::login()`.
  2. Enforce Sanctum `tokenCan` / Spatie permissions in `Api\V1\SyncController`.
  3. Resolve the `M07AndM08PattiTest:297` permission mismatch on `/patti/adjustments` and `/patti/vehicle-profit`.
  4. Remove the dead `/admin` link in `top-bar.blade.php:184`.

---

## Documentation Index (`docs/project-analysis/`)

1. [01_PROJECT_ARCHITECTURE.md](./01_PROJECT_ARCHITECTURE.md) — Stack, architecture, directory tree
2. [02_COMPLETE_MODULE_INVENTORY.md](./02_COMPLETE_MODULE_INVENTORY.md) — Every module, submodule, route, service, table, status
3. [03_FRONTEND_SCREENS.md](./03_FRONTEND_SCREENS.md) — Layout, design system, all 52+ screens, UI gaps
4. [04_BACKEND_AND_API.md](./04_BACKEND_AND_API.md) — Controllers, services, scheduler, all 14 `/api/v1` endpoints
5. [05_DATABASE_SCHEMA.md](./05_DATABASE_SCHEMA.md) — Mermaid ER diagram & all 124 MySQL tables
6. [06_ROLES_AND_PERMISSIONS.md](./06_ROLES_AND_PERMISSIONS.md) — 9 roles, 678 permissions, role-permission matrix
7. [07_THIRD_PARTY_INTEGRATIONS.md](./07_THIRD_PARTY_INTEGRATIONS.md) — WhatsApp, SMS, GSP, AI, WebSerial, UPI QR, Storage
8. [08_BUSINESS_WORKFLOWS.md](./08_BUSINESS_WORKFLOWS.md) — End-to-end workflows & Mermaid diagrams
9. [09_SAAS_ARCHITECTURE.md](./09_SAAS_ARCHITECTURE.md) — Multi-tenancy, licensing, SaaS gaps
10. [10_SECURITY_ANALYSIS.md](./10_SECURITY_ANALYSIS.md) — Auth, RBAC, middleware, security findings
11. [11_IMPLEMENTATION_STATUS.md](./11_IMPLEMENTATION_STATUS.md) — Full module-by-module status matrix
12. [12_TESTING_AND_DEPLOYMENT.md](./12_TESTING_AND_DEPLOYMENT.md) — Pest results, build, queue/scheduler, tech debt
13. [13_KNOWN_ISSUES_AND_GAPS.md](./13_KNOWN_ISSUES_AND_GAPS.md) — Prioritized bugs, gaps, and live-browser QA checklist
14. [FRUITCRM_COMPLETE_PROJECT_CONTEXT.md](./FRUITCRM_COMPLETE_PROJECT_CONTEXT.md) — Self-contained AI handoff context
15. [FRUITCRM_MODULE_INVENTORY.json](./FRUITCRM_MODULE_INVENTORY.json) — Machine-readable JSON inventory
