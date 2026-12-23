# Step 04 — Dashboard & Global Navigation QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest), Vite Production Build, and Code Inspection (`DashboardPage`, `TopBar`, `sidebar.blade.php`, `app.blade.php`)

---

## 1. Tested Features & Results

| Feature / Area | Verification Method | Result |
| :--- | :--- | :---: |
| Primary KPI Cards (Today Inward, Today Sales, Pending Ugrahi, Crates Balance) | `DashboardAuditTest` (asserts exact DB sums for `total_net_weight`, `total`, `amount`, `total - paid_amount`) | **PASS** |
| Secondary Summary Cards (Parties, Items, Open Stock Lots, Pending Pattis) | `DashboardPage` + `DashboardAuditTest` (permission-gated) | **PASS** |
| 7-Day Sales Trend Chart (`salesTrend`, `total`, `avg`, bar `%`) | `DashboardPage` (`anchorDate` 7-day range ending on `selectedDate`) + `UiUxPolishTest` | **PASS** |
| Date Filter (`selectedDate`) & Loading State (`wire:loading.class="opacity-60"`) | `DashboardAuditTest` (switching `selectedDate` to yesterday updates KPIs cleanly) | **PASS** |
| Onboarding Checklist (`First 10 Minutes`) | `DashboardAuditTest` (`onboardingPercent = 100` when setup + records exist) + `UiUxPolishTest` | **PASS** |
| Demo Guided Tour Toggle (`toggleDemoMode`) | `UiUxPolishTest` | **PASS** |
| Top Bar: Branch Switcher, FY Switcher, Language (`EN` / `हिं`), User Dropdown | `DashboardAuditTest` (`TopBar` dispatches `context-switched`, persists `UserLocale::HI`) | **PASS** |
| Obsolete `/admin` Link Removed | Verified in Step 01 & `top-bar.blade.php` (`route('settings.centre')`) | **PASS** |
| Sidebar Active State & Permission Filtering | `sidebar.blade.php` (`$user->can($module->permission())`, submenu `'perm'`/`'roles'`) | **PASS** |
| Responsive Desktop / Tablet / Mobile Layout & CSS | Inspected `app.blade.php`, `top-bar.blade.php`, `dashboard-page.blade.php`, `app.css`; `npm.cmd run build` succeeded | **PASS** |

---

## 2. Issues Discovered & Fixed

1. **Unauthorized KPI Cards & Links Shown to Restricted Roles (`DashboardPage.php` & `dashboard-page.blade.php`)**
   - *Root Cause*: All 4 Primary KPI cards and all 4 Secondary summary cards rendered unconditionally, exposing Sales/Ugrahi/Patti figures and links that returned `403` when clicked by restricted roles (e.g., `Gate Operator`).
   - *Fix*: Gated both PHP queries and Blade cards by Spatie permissions (`inward.view`, `sales.view`, `collection.view`, `crates.view`, `masters.view`, `stock.view`, `patti.view`).
2. **Missing Dashboard Date Filter & Loading State (`DashboardPage.php` & `dashboard-page.blade.php`)**
   - *Root Cause*: Dashboard metrics were locked to `now()->toDateString()` with no date picker.
   - *Fix*: Added `public string $selectedDate` (defaulting to today) with a header date input (`wire:model.live="selectedDate"`) and `wire:loading.class="opacity-60 transition"` on the KPI grid.
3. **Unscoped Company Check in Onboarding Checklist (`DashboardPage.php`)**
   - *Root Cause*: `Company::where('is_active', true)->exists()` and `Item`/`Party` checks were not consistently scoped to `$cid`.
   - *Fix*: Scoped all onboarding checklist queries to `$cid` (`TenantContext::companyId()`).
4. **TopBar Context Switch Sync (`TopBar.php` & `DashboardPage.php`)**
   - *Fix*: `TopBar::updatedSelectedBranchId()` and `updatedSelectedFinancialYearId()` now dispatch `context-switched`, listened to via `#[On('context-switched')]` on `DashboardPage`.

---

## 3. Changed & Created Files

- `app/Livewire/Dashboard/DashboardPage.php`
- `resources/views/livewire/dashboard/dashboard-page.blade.php`
- `app/Livewire/Layout/TopBar.php`
- `tests/Feature/DashboardAuditTest.php`
- `docs/qa/STEP_04_DASHBOARD.md`

---

## 4. Test Results

- **`npm.cmd run build`**: Succeeded (`vite build` in `1.14s`).
- **Pest (`DashboardAuditTest` + `UiUxPolishTest`)**: **5 passed (29 assertions)** in `8.83s`, `0` failures.
- **Note**: Live browser multi-viewport visual QA remains subject to browser subagent quota availability.
