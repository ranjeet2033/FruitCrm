# Step 05 — Master Data Module & Submodules QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + Source Inspection (`app/Livewire/Masters/`, `app/Services/`, `app/Policies/MasterDataPolicy.php`)

---

## 1. Tested Modules & Results

| Master Submodule | Route / Component | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Parties** (Farmers, Suppliers, Buyers, Customers, Both) | `/masters/parties` (`PartiesPage`, `PartyService`) | `MasterDataAuditTest` & `M03MasterDataTest` (create, auto-code, duplicate mobile warning, search, toggleActive, `MasterDataPolicy::delete() === false`) | **PASS** |
| **Items, Grades, Packings, Units, Item Groups** | `/masters/items` (`ItemsPage`), `/masters/item-groups`, `/masters/units` | `MasterDataAuditTest` & `M03MasterDataTest` (create, HSN/GST, unique code, toggleActive, delete protection) | **PASS** |
| **Vehicles, Drivers & Transporters** | `/masters/vehicles` (`VehiclesPage`), `/masters/transporters` | `MasterDataAuditTest` (create vehicle + driver mobile regex validation) | **PASS** |
| **Salesmen & Brokers** | `/masters/salesmen` (`SalesmenPage`) | `MasterDataAuditTest` (CRUD, commission %, write-permission enforcement, company-scoped users) | **PASS** |
| **Areas & Routes** | `/masters/areas`, `/masters/routes` (`SimpleMasterPage`) | `MasterDataAuditTest` (route loading, quick-route authorization) | **PASS** |
| **Charge Masters & Commission Rates** | `/masters/charge-masters` (`ChargeMastersPage`, `ChargeService`) | `MasterDataAuditTest` (create `per_crate` charge) | **PASS** |
| **Rate Lists** | `/masters/rate-lists` (`RateListsPage`) | `MasterDataAuditTest` (create + duplicate name rejection) | **PASS** |
| **Stores (Mandi Floor, Godown, Retail Shop)** | `/masters/stores` (`SimpleMasterPage`) | `MasterDataAuditTest` (create `godown`, enum validation `mandi,godown,shop`) | **PASS** |
| **Crate Types, Banks, Cash Accounts, Labours, Agencies, Expense/Income Heads** | `/masters/{type}` (`SimpleMasterPage`) | `MasterDataAuditTest` (all 13 `/masters/{type}` routes return `200 OK`; read-only `masters.view` user blocked `403` on write) | **PASS** |
| **Excel Import & Error Report** | `/masters/import` (`MasterImportPage`, `MasterImportService`) | `M03MasterDataTest` (100-party Excel import with 3 deliberate errors + downloadable error report) & `MasterDataAuditTest` (`403` for read-only viewer) | **PASS** |
| **Delete Safety (`MasterDataPolicy`)** | `app/Policies/MasterDataPolicy.php` | `MasterDataAuditTest` & `M03MasterDataTest` (hard-delete disabled via policy; masters use `is_active` toggle) | **PASS** |

---

## 2. Issues Discovered & Fixed

1. **Missing Write Authorization & Tenant Scoping in `SalesmenPage` (`app/Livewire/Masters/SalesmenPage.php`)**
   - *Root Cause*: `save()` and `toggleActive()` had no `abort_unless(...)` permission checks, `updatingSearch()` lacked `resetPage()`, `user_id` validation was not scoped by `company_id`, and `render()` queried all `User` rows globally across companies.
   - *Fix*: Added `masters.create` / `masters.update` / `masters.manage` (and `Owner` / `Super Admin`) checks on `save()` and `toggleActive()`, added `updatingSearch()` pagination reset, and scoped both `user_id` validation and the `users` dropdown by `TenantContext::companyId()`.
2. **Missing Write Authorization in `SimpleMasterPage` (`app/Livewire/Masters/SimpleMasterPage.php`)**
   - *Root Cause*: `mount()` checked `masters.view` / `accounts.view`, but `save()`, `toggleActive()`, and `createQuickRoute()` did not verify write permissions, allowing read-only users (`masters.view`) to trigger Livewire mutations.
   - *Fix*: Added `authorizeWrite()` checking `Super Admin`, `Owner`, `{prefix}.manage`, or `{prefix}.{create|update}` (`masters` or `accounts`) on `save()`, `toggleActive()`, and `createQuickRoute()`.

---

## 3. Changed & Created Files

- `app/Livewire/Masters/SalesmenPage.php`
- `app/Livewire/Masters/SimpleMasterPage.php`
- `tests/Feature/MasterDataAuditTest.php`
- `docs/qa/STEP_05_MASTERS.md`

---

## 4. Test Results

- **Pest (`MasterDataAuditTest` + `M03MasterDataTest`)**: **7 passed (144 assertions)** in `36.14s`, `0` failures.
- **Note**: Live browser QA for Step 05 was not executed separately due to the browser subagent model quota (`429`) noted in Step 03; all 13 simple master routes, 7 dedicated master Livewire components, Excel import, validation, duplicate checks, delete safety, and RBAC were verified via Pest feature tests.
