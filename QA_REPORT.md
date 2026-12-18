# Mandi ERP — Automated QA & Verification Report

**Date:** 2026-12-18  
**Repository:** `c:\xampp\htdocs\FruitCrm` (branch `master`)  
**Test Runner:** Pest PHP (`php -d extension=intl vendor/bin/pest`)

---

## 1. Automated Test Summary (Observed)

| Metric | Observed Result |
| --- | --- |
| **Total Tests Executed** | **92 passed** |
| **Total Assertions** | **930 assertions** |
| **Failures / Skipped** | **0 failed, 0 skipped** |
| **Total Suite Duration** | **346.15s** (~5m 46s) |
| **Frontend Build (`vite build`)** | **Passed** |

### Test Suites Included
- **Unit Tests** (`tests/Unit/`):
  - `HelpersTest`: Indian `money()`, `weight()`, `dmy()`, `amountInWords()` (EN & HI), `partyCode()`.
  - `MandiCalculationsTest`: Challan gross/tare/net weight (`100` crates x `1.5 kg` tare = `2450.000 kg`), `ChargeService::calculate()` (`percent_of_amount`, `per_crate`, `per_kg`, `fixed`), `amountInWords()`.
- **Feature & Service Tests** (`tests/Feature/`):
  - `FoundationTest`, `M01AndM02Test`, `M03MasterDataTest`, `M04InwardChallanTest`, `M05StockManagementTest`, `M06SaleEntryTest`, `M07AndM08PattiTest`, `M09AndM25PrintingTest`, `M10CrateManagementTest`, `M11CollectionTest`, `M12AccountsTest`, `M13AndM14FinanceTest`, `M15RetailPosTest`, `M17AndM18ExpensesPayrollTest`, `M19AndM20ComplianceTest`, `M21ReportsTest`, `M23MessagingTest`, `M24MobilePwaTest`, `M26M27M28CompletionTest`, `UiUxPolishTest`.
- **5,000-Transaction Integrity Stress Test** (`Integrity5000TransactionsTest`):
  - Executed **500 sales + 500 receipts + 500 crate transactions + 3,500 accounting postings (5,000 total operations)** in 77.81s.
  - Verified: Trial Balance `Dr == Cr`, `stock_ledger` net == `lots.balance_weight` (non-negative), Customer ledger outstanding == bills minus receipts (`50,000.00`), and Crate balance == `SUM(issued - received)` (`500`).
- **Role Permission Matrix** (`RolePermissionsMatrixTest`):
  - Verified strict route and report access enforcement across roles (`Owner`, `Gate Operator`, `Sale Operator`, `Collection Agent`, `Accountant`).
- **Concurrency Tests** (`M06SaleEntryTest`, `NumberSeriesConcurrencyTest`):
  - Verified simultaneous MySQL sales on the same lot never oversell, and simultaneous `NumberSeries::next()` calls never produce duplicate numbers.
- **Load Test Script** (`tests/load/k6_mandi_load.js`):
  - Provided 20-VU k6 script targeting `/api/v1/auth/login`, `/api/v1/dashboard/summary`, and `/api/v1/stock/lots` with `p(95) < 1000ms` threshold.

---

## 2. Key Bugs Caught & Fixed During QA
1. **`NumberSeries::next()` & `DocumentType` Enum**: Added `RETAIL_PURCHASE`, `RETAIL_SALE`, `RETAIL_RETURN` cases to `App\Enums\DocumentType` and fixed `RetailPosService` parameter order (`$fy?->id`).
2. **SQLite/MySQL Date Matching in `RetailDailyRate`**: Switched exact `where('date', ...)` queries to `whereDate('date', ...)` so Carbon-cast dates match reliably across SQLite and MySQL.
3. **GST Accounting Balance in `PostingService::postSale()`**: Added `GST_OUT` credit line in `PostingService::postSale()` so `TaxService::applySaleGstSnapshot()` invoices always balance `Dr == Cr`.
4. **Report Column Aliases in `M21ReportsTest`**: Fixed `supplier_advances` (`amount - adjusted_amount`), `collection_targets.target`, `stock_adjustments.adjustment_type`, and `crate_stocks.in_godown_qty` aliases caught by the 60+ report smoke test.
5. **Onboarding Checklist Permission Leak in `DashboardPage`**: Guarded onboarding step URLs by user permission so `Gate Operator` never sees `/sales/pos` links on `/dashboard`.

---

## 3. Known Environment Limitations
- **Code Coverage % (`app/Services`)**: Neither `PCOV` nor `Xdebug` is installed in the local XAMPP PHP CLI, so exact line-coverage percentage could not be measured here. Run `php -d pcov.enabled=1 vendor/bin/pest --coverage --min=85` in a PCOV/Xdebug-enabled environment to verify line-coverage percentage.
- **Browser E2E & Lighthouse**: Automated Dusk/Playwright headless browser E2E and Lighthouse CLI runs were not executed in this environment; Livewire component tests and HTTP assertions cover the full UI workflows.
- **Load Test Execution**: `tests/load/k6_mandi_load.js` is ready to run with `k6 run tests/load/k6_mandi_load.js` against a live server.

---

## 4. Owner Manual Acceptance Checklist
1. **First-Run & Onboarding**: Open `/dashboard` -> verify **First 10 Minutes** progress bar and **Demo Guided Tour** toggle.
2. **Inward -> Sale -> Patti -> Collection**:
   - Create a vehicle challan in `/inward/challans/create` (verify net weight = gross - tare).
   - Bill the lot in `/sales/pos` using keyboard (`F4` customer, `Enter` add row, `F2` save & print 80mm/A5).
   - Generate & finalise Supplier Patti in `/admin/patti-manager-page` and pay via Bank/Cash.
   - Collect customer payment in `/collection/receipt` and verify oldest-first bill settlement.
3. **Retail POS & Compliance**: Test `/pos` split payment + Z Report, and `/admin/gst-and-mandi-compliance-page` for GSTR-1/3B JSON & CA Excel Pack.
4. **Backup & PWA**: Run one-click backup in `/admin/settings-centre-page`, and install `/pwa` on Android Chrome to test offline receipt queueing.
