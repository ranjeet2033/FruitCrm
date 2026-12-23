# Step 10 — Customer Billing & Statements QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 32 vouchers verified) + Source Inspection (`app/Livewire/Pages/CustomerBillingPage.php`, `app/Http/Controllers/Billing/CustomerBillingPrintController.php`, `app/Services/PrintService.php`, `resources/views/livewire/pages/customer-billing.blade.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Daily Consolidated Billing (HTML Print & PDF)** | `/billing/daily/{customer}/{date?}/{format?}` (`CustomerBillingPrintController::dailyConsolidated`, `PrintService`) | `CustomerBillingAuditTest` & `M09AndM25PrintingTest` (consolidated sales, paid, previous & closing balance, A5/PDF) | **PASS** |
| **Customer Ledger & Statements (HTML & PDF)** | `/billing`, `/billing/statement/{customer}/{format?}` (`CustomerBillingPage`, `CustomerBillingPrintController::customerStatement`) | `CustomerBillingAuditTest` & `M09AndM25PrintingTest` (opening balance, date range entries, closing balance, PDF stream) | **PASS** |
| **Outstanding Reconciliation (Opening + Sales + Receipts + Credit/Debit Notes − Cancelled)** | `PrintService`, `AccountService`, `CollectionService`, `CustomerBillingPage::postNote` | `CustomerBillingAuditTest` (`1500 + 5000 - 1000 - 1200 - 300 = 4000.00 Dr` exact match; cancelled sale excluded) | **PASS** |
| **Statement CSV / Excel Export** | `CustomerBillingPage::exportStatementCsv` | `CustomerBillingAuditTest` (UTF-8 BOM CSV with Opening Balance, entries, and Closing Balance downloaded) | **PASS** |
| **Voucher Print & Duplicate Watermark** | `/billing/voucher/{voucher}/{format?}`, `/sales/{sale}/print/{format?}` | `M09AndM25PrintingTest` (80mm, A4, PDF with Hindi text + Duplicate watermark on reprint) | **PASS** |
| **Incorrect Customer Selection & Unauthorized Access** | `CustomerBillingPage::postNote`, `CustomerBillingPrintController` | `CustomerBillingAuditTest` (supplier-only party rejected; `Gate Operator` blocked `403` on billing/daily/statement routes) | **PASS** |
| **Live Browser Clicking** | `/billing` | Not executed in live browser due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **`TypeError` on `Crates Held` Summary Card (`resources/views/livewire/pages/customer-billing.blade.php`)**
   - *Root Cause*: `PrintService::getCustomerStatementData()` returns `crate_balance` as a `float` scalar, but `customer-billing.blade.php` called `collect($stmtData['crate_balance'] ?? [])->sum(fn ($c) => (int) ($c['balance'] ?? 0))`, which crashes with `Cannot access offset of type string on float` in PHP 8.3 when a customer is selected.
   - *Fix*: Replaced with `number_format((float) ($stmtData['crate_balance'] ?? 0), 0)`.
2. **Missing Write Authorization & Party-Type Check on `postNote()` (`app/Livewire/Pages/CustomerBillingPage.php`)**
   - *Root Cause*: `canAccess()` allowed read-only `sales.view` / `accounts.view` users, `postNote()` had no write-permission check, and `postNote()` did not verify that the selected party is a `CUSTOMER` or `BOTH`.
   - *Fix*: Added `abort_unless(...)` for `Super Admin`, `Owner`, `sales.add`, `sales.manage`, `accounts.manage`, or `vouchers.add`, and rejected non-customer parties with a validation error.
3. **Missing Customer Statement CSV Export (`app/Livewire/Pages/CustomerBillingPage.php`, `resources/views/livewire/pages/customer-billing.blade.php`)**
   - *Root Cause*: Statement had Print, PDF, and WhatsApp actions, but no CSV/Excel export.
   - *Fix*: Added `exportStatementCsv()` and an `Export CSV` button.
4. **Missing Authorization & Tenant Check on `chequePrint()` (`app/Http/Controllers/Billing/CustomerBillingPrintController.php`)**
   - *Root Cause*: `chequePrint()` did not verify print permissions or `layout->company_id === TenantContext::companyId()`.
   - *Fix*: Added permission and `company_id` checks.

---

## 3. Changed & Created Files

- `resources/views/livewire/pages/customer-billing.blade.php`
- `app/Livewire/Pages/CustomerBillingPage.php`
- `app/Http/Controllers/Billing/CustomerBillingPrintController.php`
- `tests/Feature/CustomerBillingAuditTest.php`
- `docs/qa/STEP_10_CUSTOMER_BILLING.md`

---

## 4. Test Results

- **Pest (`CustomerBillingAuditTest` + `M09AndM25PrintingTest`)**: **5 passed (37 assertions)** in `24.36s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`32` vouchers, `0` cheque layouts, `0` print formats).
