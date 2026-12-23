# Step 02 — Setup Wizard & Company Management QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Live Browser (`http://127.0.0.1:8000`, MySQL `mandi_erp`) & Isolated QA Test Database (SQLite `:memory:` via Pest)

---

## 1. Tested Features & Results

| Feature / Area | Verification Method | Result |
| :--- | :--- | :---: |
| First-Run Setup (`SetupWizardController`, `SetupWizardService`) | `CompanySetupAndContextAuditTest` & `M01AndM02Test` (Company, Owner, Branch, FY, Default Chart of Accounts, Number Series, Settings) | **PASS** |
| Duplicate Setup Prevention | Live browser (`GET /setup` while authenticated -> redirects `/dashboard`) + `CompanySetupAndContextAuditTest` (`GET /setup` & `POST /setup` blocked, `Company::count() === 1`) | **PASS** |
| Company Profile (`/settings/company`, `CompanyProfilePage`) | Live browser (`200 OK`, Save -> `"Company profile updated successfully."`) + `CompanySetupAndContextAuditTest` (GSTIN, PAN, Mandi licence, logo & signature upload) | **PASS** |
| Branch Management (`/settings/branches`, `BranchesPage`) | Live browser (`200 OK`, `+ Add Branch` form open/cancel) + `CompanySetupAndContextAuditTest` (duplicate code rejected, `is_main` synced with `is_default`) | **PASS** |
| Financial Years (`/settings/financial-years`, `FinancialYearsPage`) | Live browser (`200 OK`, `+ New Financial Year` form open/cancel) + `CompanySetupAndContextAuditTest` (overlapping FY dates rejected) | **PASS** |
| Number Series (`/settings/number-series`, `NumberSeriesPage`) | Live browser (`200 OK`, Preview column rendered, `+ Add Series` form open/cancel) + `CompanySetupAndContextAuditTest` (duplicate `doc_type` rejected) | **PASS** |
| Branch & Financial Year Switching (`TopBar`, `ContextService`) | Live browser (switched to `Fruit Cold Store Gate #3` & back with toast) + `CompanySetupAndContextAuditTest` (cross-company branch/FY switch blocked with `ValidationException`) | **PASS** |
| MySQL Data Integrity (`mandi_erp`) | Verified live MySQL counts: `companies=1`, `branches=2`, `financial_years=2`, `number_series=5`, `accounts=90` | **PASS** |

---

## 2. Issues Discovered & Fixed

1. **Branch `is_main` Not Synced with `is_default` (`app/Livewire/Admin/BranchesPage.php`)**
   - *Root Cause*: `BranchesPage::save()` updated `is_default` without updating `is_main`, whereas `TopBar` orders active branches by `orderByDesc('is_main')`.
   - *Fix*: Synced `is_main` with `is_default` inside the `DB::transaction` on branch save.
2. **Missing Overlapping Date Validation in `FinancialYearsPage` (`app/Livewire/Admin/FinancialYearsPage.php`)**
   - *Root Cause*: `FinancialYearsPage::save()` created `FinancialYear` records directly without checking for date overlaps (unlike `FinancialYearService::createYear()`).
   - *Fix*: Added overlap query validation before saving, returning `__('m01.fy_overlap_error')` on `start_date`.
3. **Missing Unique `doc_type` Validation in `NumberSeriesPage` (`app/Livewire/Admin/NumberSeriesPage.php`)**
   - *Root Cause*: `NumberSeriesPage::save()` lacked a company-scoped `Rule::unique('number_series', 'doc_type')` check.
   - *Fix*: Added `Rule::unique('number_series', 'doc_type')->where(fn ($q) => $q->where('company_id', $companyId))->ignore($this->editingId)`.

---

## 3. Changed & Created Files

- `app/Livewire/Admin/BranchesPage.php`
- `app/Livewire/Admin/FinancialYearsPage.php`
- `app/Livewire/Admin/NumberSeriesPage.php`
- `tests/Feature/CompanySetupAndContextAuditTest.php`
- `docs/qa/STEP_02_COMPANY_SETUP.md`

---

## 4. Test Results

- **Pest (`CompanySetupAndContextAuditTest` + `M01AndM02Test`)**: **9 passed (109 assertions)** in `13.25s`, `0` failures.
- **Live Browser (`http://127.0.0.1:8000`)**: All 7 checks (`/login`, `/setup`, `/settings/company`, `/settings/branches`, `/settings/financial-years`, `/settings/number-series`, TopBar branch switching) returned `200 OK` with zero console errors and zero HTTP `>= 400` responses.

---

## 5. Remaining Blockers / Notes

- Ensure `php artisan storage:link` is active in production so uploaded company logos and signatures on the `public` disk render via `Storage::url(...)`.
