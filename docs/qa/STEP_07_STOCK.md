# Step 07 — Stock & Lot Management QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 32 lots / 29 stock ledger entries verified) + Source Inspection (`app/Services/StockService.php`, `app/Services/LotManagementService.php`, `app/Services/StockReportService.php`, `app/Livewire/Pages/LotManagementPage.php`, `StockTransferPage.php`, `StockAdjustmentPage.php`, `StockReportsPage.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Lot Creation & Balances** | `ChallanService`, `StockService::postLotIn`, `/stock/lots` (`LotManagementPage`) | `StockManagementAuditTest` & `M05StockManagementTest` (inward lot creation, 3-decimal `bcmath` balances, fruit details, close/reopen) | **PASS** |
| **FIFO Allocation & Manual Lot Selection** | `SaleService::oldestOpenLotForItem`, `SaleService::saveSale` | `StockManagementAuditTest` (oldest `lot_date` selected first; manual lot selection; lot closes on 0 balance) | **PASS** |
| **Partial Sales, Complete Sales & Cancellation Reversal** | `SaleService::saveSale`, `cancelSale`, `StockService::out`, `reverse` | `StockManagementAuditTest` & `M05StockManagementTest` (partial deduction, full closure, cancellation reversal restoring lot balance & `OPEN` status) | **PASS** |
| **Store-to-Store / Cold Storage & Other-Mandi Transfers** | `/stock/transfers` (`StockTransferPage`, `StockService::transfer`, `receiveOtherMandiProceeds`) | `StockManagementAuditTest` & `M05StockManagementTest` (store transfer, same-store & cross-company blocks, other-mandi proceeds) | **PASS** |
| **Stock Adjustments, Damage, Wastage & Physical Verification** | `/stock/adjustments` (`StockAdjustmentPage`, `StockService::adjust`, `approveAdjustment`) | `M05StockManagementTest` & `StockManagementAuditTest` (damage/wastage deduction, approval threshold, physical variance) | **PASS** |
| **Stock Ledger Reconciliation & Negative Stock Prevention** | `StockService::out`, `StockLedger` | `StockManagementAuditTest` & `M05StockManagementTest` (`SUM(qty_in - qty_out)` equals lot balances; negative/zero/oversell blocked unless setting enabled) | **PASS** |
| **Concurrent / Back-to-Back Depletion Oversell Guard** | `StockService::out` (`lockForUpdate()`) | `StockManagementAuditTest` (sequential depletion within balance succeeds, subsequent oversell blocked) | **PASS** |
| **Stock Reports (Lot, Store, Item, Supplier, Ledger, Ageing, Wastage, Transfers)** | `/stock/reports` (`StockReportsPage`, `StockReportService`) | `StockManagementAuditTest` (lot-wise, store-wise, item-wise, new supplier-wise tab & CSV export) | **PASS** |
| **Livewire RBAC Enforcement** | `LotManagementPage`, `StockTransferPage`, `StockAdjustmentPage` | `StockManagementAuditTest` (`Sale Operator` without `stock.manage` blocked on `submitTransfer` and `submitAdjustment`) | **PASS** |
| **Live Browser Clicking** | `/stock/*` | Not executed separately due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **Missing Negative / Zero Quantity & Weight Validation (`app/Services/StockService.php`)**
   - *Root Cause*: `StockService::out()`, `transfer()`, and `adjust()` did not reject negative `qty`/`weight` or zero-qty + zero-weight values; passing negative values to `out()` could increase lot balances.
   - *Fix*: Added `ValidationException` guards rejecting negative `qty` or `weight`, and requiring at least one of `qty` or `weight` to be `> 0` in `out()`, `transfer()`, and `adjust()`.
2. **Same-Store & Cross-Company Store Transfers Allowed (`app/Services/StockService.php`)**
   - *Root Cause*: `StockService::transfer()` allowed transferring a lot to its own current `store_id` or to a `Store` belonging to another company.
   - *Fix*: Added checks rejecting `toStoreId === $lockedLot->store_id` and verifying `$toStoreId` belongs to `$lockedLot->company_id`.
3. **Weight-Only Lot Reopening on Reversal (`app/Services/StockService.php`)**
   - *Root Cause*: `StockService::reverse()` only reopened closed lots when `balance_qty > 0`, missing weight-only lots (`balance_weight > 0`).
   - *Fix*: Updated the reopen condition to `bccomp($newBalQty, '0.000', 3) > 0 || bccomp($newBalWeight, '0.000', 3) > 0`.
4. **Missing Write Authorization on Livewire Stock Pages (`app/Livewire/Pages/LotManagementPage.php`, `StockTransferPage.php`, `StockAdjustmentPage.php`)**
   - *Root Cause*: `LotManagementPage::saveFruitDetails()`, `StockTransferPage::submitTransfer()` / `submitProceeds()`, and `StockAdjustmentPage::submitAdjustment()` / `submitVerification()` lacked `Gate::authorize(...)` checks.
   - *Fix*: Added `Gate::authorize('update', $lot)`, `Gate::authorize('create', StockTransfer::class)`, and `Gate::authorize('create', StockAdjustment::class)` respectively.
5. **Missing Supplier-Wise Stock Balance Report (`app/Services/StockReportService.php`, `app/Livewire/Pages/StockReportsPage.php`, `resources/views/livewire/pages/stock-reports.blade.php`)**
   - *Root Cause*: `StockReportService` had lot-wise, store-wise, and item-wise stock queries, but no supplier-wise stock balance report. Also `storeWiseStock()` used double-quoted `"Unassigned"` in SQL.
   - *Fix*: Added `StockReportService::supplierWiseStock()`, `supplier_wise` tab + CSV export in `StockReportsPage`, table view in `stock-reports.blade.php`, EN/HI labels (`lang/en/m05.php`, `lang/hi/m05.php`), and standard single quotes `'Unassigned'` in `storeWiseStock()`.

---

## 3. Changed & Created Files

- `app/Services/StockService.php`
- `app/Services/StockReportService.php`
- `app/Livewire/Pages/LotManagementPage.php`
- `app/Livewire/Pages/StockTransferPage.php`
- `app/Livewire/Pages/StockAdjustmentPage.php`
- `app/Livewire/Pages/StockReportsPage.php`
- `resources/views/livewire/pages/stock-reports.blade.php`
- `lang/en/m05.php`
- `lang/hi/m05.php`
- `tests/Feature/StockManagementAuditTest.php`
- `docs/qa/STEP_07_STOCK.md`

---

## 4. Test Results

- **Pest (`StockManagementAuditTest` + `M05StockManagementTest`)**: **8 passed (59 assertions)** in `34.31s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`32` lots, `29` stock ledger rows, `0` transfers, `0` adjustments).
