# Step 03 — Users, Roles & Permissions QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + Source/Policy Inspection (`app/`, `routes/`, `database/seeders/`)

---

## 1. Tested Features & Results

| Feature / Area | Verification Method | Result |
| :--- | :--- | :---: |
| All 9 Seeded Roles (`Super Admin`, `Owner`, `Manager`, `Accountant`, `Munim`, `Sale Operator`, `Gate Operator`, `Collection Agent`, `Salesman`) | `AuthAndSecurityAuditTest`, `RolePermissionsMatrixTest`, `MunimPermissionsTest` | **PASS** |
| User Creation, Editing, Activation, Deactivation & Role Assignment (`UsersPage`) | `RolesAndPermissionsAuditTest` (create Munim, edit to Sale Operator, toggleActive, privilege escalation check) | **PASS** |
| Permission Matrix (`RolePermissionMatrixPage`, `RolePermissionService`, `PermissionRegistry`) | `RolesAndPermissionsAuditTest` (save role permissions, Manager blocked with `403`, 678 permissions synced) | **PASS** |
| Sidebar Visibility & Submenu Filtering (`sidebar.blade.php`) | Inspected module `permission()` + submenu `'perm'` and `'roles'` filtering (`MunimPermissionsTest`) | **PASS** |
| Livewire & Page Authorization (`boot()` / `mount()` `abort_unless(..., 403)`) | Verified across `UsersPage`, `RolePermissionMatrixPage`, `AdjustmentRulesPage`, `VehicleProfitReportPage`, `RetailPosPage`, etc. | **PASS** |
| Patti Permission Test Failure Investigation (`M07AndM08PattiTest:297`) | Investigated & fixed access drift on `AdjustmentRulesPage` & `VehicleProfitReportPage` (`M07AndM08PattiTest` now passes) | **PASS** |
| API Authorization (`AuthController`, `SyncController::authorizeApi()`) | `AuthAndSecurityAuditTest` (Sanctum `tokenCan` + Spatie permissions enforced) | **PASS** |
| Print & Export Permissions (`ComplianceExportController`, `PayslipPdfController`, `RetailPosPrintController`, `SalePrintController`, `ChallanPrintController`, `PattiPrintController`, `CrateStatementPdfController`, `CustomerBillingPrintController`, `ReportExportController`) | `RolesAndPermissionsAuditTest` (Gate Operator blocked `403` on tax/POS exports; cross-company Payslip & Retail receipt blocked `403`/`404`) | **PASS** |
| Registered Policies (`28` policies in `AppServiceProvider::boot()`) | Verified `Gate::before` (`Super Admin` / `Owner` bypass except protected deletes) & controller `Gate::authorize(...)` calls | **PASS** |
| Live Browser Multi-Role Session QA | **Blocked by Subagent Quota**: Browser subagent (`flash`) returned `429 RESOURCE_EXHAUSTED` during Step 03; HTTP/Livewire route & permission behavior was verified via Pest feature tests | **Not Verified (Live Browser)** |

---

## 2. Issues Discovered & Fixed

1. **Missing Authorization & Cross-Company IDOR Guards on Print/Export Controllers**
   - `app/Http/Controllers/Tax/ComplianceExportController.php`: Added `authorizeExport()` checking `Super Admin`, `Owner`, `gst_compliance.export`, `gst_compliance.view`, or `accounts.view` on all 5 export endpoints (`gstr1Json`, `gstr3bJson`, `enamCsv`, `tallyXml`, `caExcelPack`).
   - `app/Http/Controllers/Payroll/PayslipPdfController.php`: Added Spatie permission check (`payroll_runs.print` / `payroll_runs.view` / `staff.view`) and `company_id` check against `TenantContext::companyId()`.
   - `app/Http/Controllers/Pos/RetailPosPrintController.php`: Added `authorizePrint()` (`retail_pos.*` / `sales.*`) and `company_id` check on `receipt()` and `rateBoard()`.
2. **Privilege Escalation & Cross-Company Branch Validation in `UsersPage` (`app/Livewire/Admin/UsersPage.php`)**
   - Added explicit `abort_unless(..., 403)` in `save()` and `toggleActive()`.
   - Scoped `branch_id` `Rule::exists('branches', 'id')` to `TenantContext::companyId()`.
   - Blocked non-`Super Admin` users (including `Owner`) from assigning the `Super Admin` role (`abort(403)`).
3. **Patti Permission Test Failure (`M07AndM08PattiTest:297`)**
   - *Root Cause*: `AdjustmentRulesPage` and `VehicleProfitReportPage` allowed `patti.view` / `reports.view`, which granted `Accountant` access (`200 OK`) when the test/policy required `403`.
   - *Fix*: Restricted both pages (and their `sidebar.blade.php` links) to `Super Admin`, `Owner`, and `Munim`.

---

## 3. Changed & Created Files

- `app/Http/Controllers/Tax/ComplianceExportController.php`
- `app/Http/Controllers/Payroll/PayslipPdfController.php`
- `app/Http/Controllers/Pos/RetailPosPrintController.php`
- `app/Livewire/Admin/UsersPage.php`
- `tests/Feature/RolesAndPermissionsAuditTest.php`
- `docs/qa/STEP_03_ROLES_PERMISSIONS.md`
*(Plus `RolePermissionMatrixPage.php`, `AdjustmentRulesPage.php`, `VehicleProfitReportPage.php`, `sidebar.blade.php`, and `AuthAndSecurityAuditTest.php` updated in Step 01 and verified together here.)*

---

## 4. Test Results

- **Pest (`RolesAndPermissionsAuditTest` + `RolePermissionsMatrixTest` + `MunimPermissionsTest` + `M07AndM08PattiTest`)**:
  - **Result**: `10 passed (130 assertions)` in `18.61s`, `0` failures.
- **Live Browser**:
  - Step 03 browser subagent (`flash`) failed to start due to `RESOURCE_EXHAUSTED (code 429)` quota limit. Live browser verification of all 9 roles' UI sessions remains pending once browser quota resets.
