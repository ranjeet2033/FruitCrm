# Step 20: Reports & Compliance QA Report

**Date:** 2026-12-24  
**Modules:** Report Centre (`/reports`), Standalone Reports (`/patti/vehicle-profit`, `/stock/reports`, `/crates/reports`, `/accounts/ledger`, `/accounts/day-book`), Report Exports (`/reports/{key}/export/{format}`), GST & Mandi Compliance (`/compliance`, `/tax/export/*`)  
**Status:** Verified via Pest Automated Tests & MySQL Inspection (Live Browser Clicking: `NOT TESTED` due to `429 RESOURCE_EXHAUSTED` on browser subagent)

---

## 1. Scope Audited

- **Report Centre & Registry:** 84 registered reports across `SALES`, `INWARD`, `SUPPLIER`, `CUSTOMER`, `UGRAHI`, `STOCK`, `CRATES`, `ACCOUNTS`, `PROFIT`, `TAX`, `STAFF`, `ADMIN`, `RETAIL` (`App\Reports\ReportRegistry`, `TradeReports`, `OperationsReports`, `FinanceAndAdminReports`, `BaseReport`, `ReportCentrePage`, `ReportExportController`).
- **Standalone Reports:** `VehicleProfitReportPage`, `StockReportsPage`, `CrateReportsPage`, `AccountLedgerReportPage`, `DayBookReportPage`.
- **Compliance & Tax Exports:** `GstAndMandiCompliancePage`, `TaxService`, `TaxExportService`, `ComplianceExportController` (`GSTR-1` JSON, `GSTR-3B` JSON, `e-NAM` CSV, `Tally` XML, `CA Pack` Excel), `FakeGspClient` (E-Invoice / E-Way Bill), TDS, Mandi Fee, and Licences.

---

## 2. Issues Found & Fixes Implemented

### Issue 1: `FakeGspClient` Synthetic Identifiers Indistinguishable from Production Records
- **Files:** [FakeGspClient.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/Tax/FakeGspClient.php), [TaxService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/TaxService.php), [GstAndMandiCompliancePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/GstAndMandiCompliancePage.php), [gst-and-mandi-compliance.blade.php](file:///c:/xampp/htdocs/FruitCrm/resources/views/livewire/pages/gst-and-mandi-compliance.blade.php)
- **Root Cause:** `FakeGspClient` returned raw 64-character SHA-256 hex strings as `irn`, `ACK...` as `ack_no`, and `EWB...` as `eway_bill_no` without any sandbox marker, and `TaxService` did not block synthetic issuance in `production` when live GSP credentials were absent.
- **Fix:**
  - Prefixed synthetic identifiers in `FakeGspClient` with `SANDBOX-IRN-`, `SANDBOX-ACK-`, and `SANDBOX-EWB-`, and included `is_sandbox => true`, `configuration_required => true`, and a warning in `raw`.
  - Added `TaxService::isLiveGspConfigured()` and blocked synthetic E-Invoice / E-Way Bill issuance when `app()->environment('production')` and live GSP is not configured (`Configuration Required`).
  - Added a **Live GSP Integration: Configuration Required (Sandbox Mode)** banner and `SANDBOX` badges in `gst-and-mandi-compliance.blade.php`, plus a notice that live e-NAM Portal API sync requires configuration (CSV export is ready).

### Issue 2: Cross-Company IDOR & Missing Write Authorization in Compliance
- **Files:** [GstAndMandiCompliancePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/GstAndMandiCompliancePage.php), [TaxService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/TaxService.php)
- **Root Cause:**
  - `GstAndMandiCompliancePage::retryLog()` used `EinvoiceEwayLog::withoutGlobalScope('company')->findOrFail($logId)` without scoping `company_id`.
  - `saveTdsSection()`, `saveTdsDeduction()`, `saveLicence()`, and `retryLog()` had no write-permission check (`boot()` only checked view permissions).
  - `TaxService::deductTds()` loaded `TdsSection` and `Party` via `withoutGlobalScope('company')->findOrFail(...)` without `where('company_id', $cid)`.
- **Fix:** Scoped all lookups to `company_id` and added `authorizeWrite()` (`Super Admin`, `Owner`, `gst_compliance.create`, `gst_compliance.edit`, `gst_compliance.manage`, `accounts.create`, `accounts.manage`) on all mutating Livewire actions.

### Issue 3: Cross-Company Activity Log Leakage in Admin Reports
- **File:** [FinanceAndAdminReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/FinanceAndAdminReports.php)
- **Root Cause:** `admin_user_activity` and `admin_edited_deleted` queried `DB::table('activity_log')` without filtering by `company_id`.
- **Fix:** Added `->where('company_id', $cid())` to both reports.

### Issue 4: Cancelled Records Included in Inward & Supplier Patti Reports
- **Files:** [TradeReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/TradeReports.php), [OperationsReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/OperationsReports.php)
- **Root Cause:** `inward_*` challan reports and `supplier_*` / `profit_*` patti reports did not exclude `status = 'cancelled'` rows, and `totals()` for `supplier_patti_register`, `supplier_commission_statement`, and `ugrahi_register` omitted `party_id` filtering.
- **Fix:** Excluded `status = 'cancelled'` across all challan and patti report queries/totals and applied `party_id` to the matching `totals()` builders.

### Issue 5: Missing Branch Filter & Super Admin Exclusion in Report Centre
- **Files:** [BaseReport.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/BaseReport.php), [ReportCentrePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/ReportCentrePage.php), [report-centre.blade.php](file:///c:/xampp/htdocs/FruitCrm/resources/views/livewire/pages/report-centre.blade.php), [ReportExportController.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Controllers/Reports/ReportExportController.php), [TradeReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/TradeReports.php), [OperationsReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/OperationsReports.php), [FinanceAndAdminReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/FinanceAndAdminReports.php)
- **Root Cause:** `BaseReport::canView()` checked `Owner` but not `Super Admin`; `ReportCentrePage` and `ReportExportController` lacked a `branch_id` filter.
- **Fix:** Updated `BaseReport::canView()` to allow `Super Admin` alongside `Owner`, added `branchId` filter + dropdown in `ReportCentrePage`, passed `branch_id` in `ReportExportController`, and wired `branch_id` filtering into branch-scoped reports.

---

## 3. Automated Test Verification

Ran `php vendor/bin/pest tests/Feature/ReportsAndComplianceAuditTest.php tests/Feature/M19AndM20ComplianceTest.php tests/Feature/M21ReportsTest.php`:

- **Total:** `9 passed (316 assertions)` in `29.44s` (`0` failed, `0` skipped)
- **`Tests\Feature\ReportsAndComplianceAuditTest`** (new regression suite):
  1. `FakeGspClient prefixes synthetic identifiers and blocks production issuance when live GSP is not configured` — **PASS**
  2. `compliance page enforces write permissions and prevents cross-company log retry and TDS IDOR` — **PASS**
  3. `reports isolate activity logs by company, support branch filters, exclude cancelled records, and allow Super Admin` — **PASS**
- **`Tests\Feature\M19AndM20ComplianceTest`** (3 tests): **3 PASS** (GST CGST/SGST snapshot, GSTR-1/GSTR-3B reconciliation, E-Invoice retry, TDS, Mandi fee template, e-NAM CSV, Tally XML, CA Pack, licence reminders).
- **`Tests\Feature\M21ReportsTest`** (3 tests): **3 PASS** (all 84 reports paginate & export to Excel/PDF, totals reconcile with export and customer ageing reconciles with ledger outstanding, non-owner blocked from profit/adjustment reports).

---

## 4. MySQL Database Verification

Checked live MySQL database (`mandi_erp`) via `php artisan tinker`:
- `Reports: 84`
- `EinvoiceLogs: 0`
- `TdsSections: 0`
- `TdsDeductions: 0`
- `MandiFee: 22`
- `Licences: 0`

---

## 5. Browser Testing & Integration Status

- **Live Browser Clicking (`browser` subagent):** `NOT TESTED` (unavailable due to `429 RESOURCE_EXHAUSTED` quota limit).
- **Unavailable Live Integrations (Configuration Required):**
  - Live NIC/IRP E-Invoice & E-Way Bill GSP API (`FakeGspClient` sandbox only)
  - Live e-NAM Portal API sync (CSV export implemented)

---

## 6. Files Created / Modified

- [FakeGspClient.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/Tax/FakeGspClient.php)
- [TaxService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/TaxService.php)
- [GstAndMandiCompliancePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/GstAndMandiCompliancePage.php)
- [gst-and-mandi-compliance.blade.php](file:///c:/xampp/htdocs/FruitCrm/resources/views/livewire/pages/gst-and-mandi-compliance.blade.php)
- [BaseReport.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/BaseReport.php)
- [ReportCentrePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/ReportCentrePage.php)
- [report-centre.blade.php](file:///c:/xampp/htdocs/FruitCrm/resources/views/livewire/pages/report-centre.blade.php)
- [ReportExportController.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Controllers/Reports/ReportExportController.php)
- [TradeReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/TradeReports.php)
- [OperationsReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/OperationsReports.php)
- [FinanceAndAdminReports.php](file:///c:/xampp/htdocs/FruitCrm/app/Reports/Definitions/FinanceAndAdminReports.php)
- [ReportsAndComplianceAuditTest.php](file:///c:/xampp/htdocs/FruitCrm/tests/Feature/ReportsAndComplianceAuditTest.php)
- [STEP_20_REPORTS_COMPLIANCE.md](file:///c:/xampp/htdocs/FruitCrm/docs/qa/STEP_20_REPORTS_COMPLIANCE.md)
