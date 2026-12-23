# Step 08 — Wholesale Quick Sale & Auction/Boli POS QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 32 sales / 32 sale lines verified; concurrent MySQL oversell test in `M06SaleEntryTest`) + Source Inspection (`app/Livewire/Sales/`, `app/Services/SaleService.php`, `app/Services/CrateService.php`, `app/Http/Controllers/Sales/SalePrintController.php`, `app/Policies/SalePolicy.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Customer & Walk-In Selection, Snapshot & Last Rates** | `/sales/pos` (`QuickSaleEntry`, `SaleService::getCustomerSnapshot`, `suggestRate`) | `WholesaleSalesAuditTest` & `M06SaleEntryTest` (registered customer + walk-in cash customer) | **PASS** |
| **Item, Lot Allocation (FIFO & Manual), Weight, Qty, Rates, Multi-Line** | `QuickSaleEntry`, `SaleService::saveSale`, `oldestOpenLotForItem` | `M06SaleEntryTest` (15-line bill, FIFO lot selection, returns, extra charges, discounts) | **PASS** |
| **Auction / Boli Mode** | `QuickSaleEntry::addAuctionBid`, `sellToHighestBidder` | `M06SaleEntryTest` (bid sorting, highest bidder assignment, line population) | **PASS** |
| **Cash, Credit, Partial & Mixed (Cash + UPI) Payments** | `SaleService::saveSale`, `SalePayment`, `PostingService::postSale` | `WholesaleSalesAuditTest` & `M06SaleEntryTest` (cash, credit, mixed cash+UPI, customer ledger & vouchers) | **PASS** |
| **Credit Limits, Blocked Customers & Overdue Restrictions** | `SaleService::saveSale`, `Setting` (`sales.credit_limit_action`, `sales.overdue_block_days`) | `WholesaleSalesAuditTest` & `M06SaleEntryTest` (credit limit block, blocked customer, overdue block + Owner override) | **PASS** |
| **Held Bills, Recall, Sale Editing & Cancellation** | `QuickSaleEntry::openHeldModal`, `resumeHeldBill`, `SaleRegister::cancelBill`, `SaleService::cancelSale` | `WholesaleSalesAuditTest` & `M06SaleEntryTest` (hold/resume, edit bill stock/ledger update, cancel reversal) | **PASS** |
| **Crate Issue & Cancellation Reversal** | `CrateService::issueToCustomer`, `reverseSaleCrates` | `WholesaleSalesAuditTest` (crates issued -> `CrateStock` & party balance updated -> cancelled -> reversed cleanly) | **PASS** |
| **Supplier Settlement Eligibility** | `SaleLine`, `PattiService` | `WholesaleSalesAuditTest` (active sale lines eligible; cancelled sale lines excluded) | **PASS** |
| **Insufficient Stock, Concurrent Sales, Invalid Rates & Duplicate Bill No** | `SaleService::saveSale` (`lockForUpdate()`) | `M06SaleEntryTest` (MySQL concurrent oversell test) & `WholesaleSalesAuditTest` (rate `<= 0`, negative discount, duplicate `bill_no`) | **PASS** |
| **Sale Register & Bill Printing (A5 / 80mm + QR + Duplicate Watermark)** | `/sales`, `/sales/{sale}/print/{format}` (`SaleRegister`, `SalePrintController`) | `M06SaleEntryTest` (register filters, A5 & 80mm print views) | **PASS** |
| **RBAC (`SalePolicy`)** | `app/Policies/SalePolicy.php` | `WholesaleSalesAuditTest` (`Gate Operator` blocked `403` on `/sales/pos`) | **PASS** |
| **Live Browser Clicking & Keyboard Shortcuts (`F2/F3/F4/F5`)** | `quick-sale-entry.blade.php` | Not executed in live browser due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **Crate Stock & Ledger Not Reversed on Sale Edit / Cancellation (`app/Services/CrateService.php`, `app/Services/SaleService.php`)**
   - *Root Cause*: `CrateService::issueToCustomer()` deleted old `CrateTransaction` rows without reversing `CrateStock` (`in_godown_qty`, `with_parties_qty`) for `is_own` crate types, and `SaleService::reverseSaleStockAndVouchers()` did not reverse crate transactions on sale cancellation or when editing an active sale into a held bill.
   - *Fix*: Added `CrateService::reverseSaleCrates(Sale $sale)` using `lockForUpdate()` to restore `in_godown_qty` and `with_parties_qty` and delete `CrateTransaction` rows; wired it into `issueToCustomer()` and `SaleService::reverseSaleStockAndVouchers()`.
2. **Missing Validation for Invalid Rates, Negative Amounts, Cancelled-Sale Edits & Duplicate Bill Numbers (`app/Services/SaleService.php`)**
   - *Root Cause*: `SaleService::saveSale()` did not reject `rate <= 0` on active sales, negative `qty`/`weight`/`rate`/`discount`/`paid_amount`/charges/payments/crates, editing an already `CANCELLED` sale, or duplicate explicit `bill_no`.
   - *Fix*: Added `ValidationException` guards for all of the above plus EN/HI translations (`lang/en/m06.php`, `lang/hi/m06.php`).

---

## 3. Changed & Created Files

- `app/Services/CrateService.php`
- `app/Services/SaleService.php`
- `lang/en/m06.php`
- `lang/hi/m06.php`
- `tests/Feature/WholesaleSalesAuditTest.php`
- `docs/qa/STEP_08_WHOLESALE_SALES.md`

---

## 4. Test Results

- **Pest (`WholesaleSalesAuditTest` + `M06SaleEntryTest`)**: **7 passed (45 assertions)** in `35.87s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`32` sales, `32` sale lines, `0` sale payments).
