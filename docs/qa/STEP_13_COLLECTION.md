# Step 13 — Collection / Ugrahi QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 0 receipts / 0 allocations / 0 followups / 0 write-offs verified) + Source Inspection (`app/Services/CollectionService.php`, `app/Livewire/Collection/FastReceiptPage.php`, `app/Livewire/Collection/CollectionAgentMobilePage.php`, `app/Livewire/Pages/UgrahiDashboardPage.php`, `app/Policies/ReceiptPolicy.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Fast Receipt Entry (Cash, UPI, Bank, Cheque) & Partial/Full/Advance** | `/collection/receipt` (`FastReceiptPage`, `CollectionService::createReceipt`) | `CollectionAuditTest` & `M11CollectionTest` (cash/UPI/bank/cheque, on-account `sale_id = null`, `Sundry Debtors` balance reduction & voucher posting) | **PASS** |
| **FIFO & Manual Bill Allocation + Over-Allocation & Duplicate Guards** | `CollectionService::autoAllocate`, `createReceipt` | `CollectionAuditTest` & `M11CollectionTest` (oldest-first allocation, manual allocation, total > receipt blocked, allocation > pending bill blocked, duplicate `receipt_no` blocked) | **PASS** |
| **Receipt Cancellation & Reversal** | `CollectionService::cancelReceipt`, `ReceiptPolicy::delete` | `CollectionAuditTest` (`Sale.paid_amount` restored, accounting `Voucher` cancelled, debtor balance restored) | **PASS** |
| **Collection Agent Mobile Interface, Assigned Areas & GPS Receipts** | `/collection/agent` (`CollectionAgentMobilePage`, `CollectionService::agentCustomers`) | `CollectionAuditTest` & `M11CollectionTest` (`area_user` scoping, `gps_lat`/`gps_lng` persistence, WhatsApp link) | **PASS** |
| **Ugrahi Dashboard, Ageing, Absent Customers, Follow-Ups & Bad-Debt Write-Offs** | `/collection/dashboard` (`UgrahiDashboardPage`, `CollectionService`) | `CollectionAuditTest` & `M11CollectionTest` (absent customers, follow-ups, bad-debt write-off request & approval) | **PASS** |
| **Receipt Voucher Printing & RBAC** | `/billing/voucher/{voucher}/a5`, `ReceiptPolicy` | `CollectionAuditTest` (A5 voucher print 200 OK; `Gate Operator` blocked `403` on all 3 collection routes) | **PASS** |
| **Live Browser Clicking** | `/collection/*` | Not executed in live browser due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **Over-Allocation & Duplicate Receipt Numbers Allowed (`app/Services/CollectionService.php`)**
   - *Root Cause*: `CollectionService::createReceipt()` did not reject duplicate `receipt_no` per company, negative allocation amounts, total allocated `> receipt.amount`, or bill allocation `> (sale.total - sale.paid_amount)`.
   - *Fix*: Added `ValidationException` guards for duplicate `receipt_no`, negative allocations, receipt over-allocation, and per-bill pending balance over-allocation (plus company scoping on `Sale::findOrFail`).
2. **Missing Receipt Cancellation & Voucher Reversal (`app/Services/CollectionService.php`, `app/Policies/ReceiptPolicy.php`)**
   - *Root Cause*: `CollectionService` had no `cancelReceipt()` method and `ReceiptPolicy` lacked `delete()`.
   - *Fix*: Added `CollectionService::cancelReceipt()` (reversing `Sale.paid_amount`, cancelling `Voucher`, soft-deleting allocations & receipt) and `ReceiptPolicy::delete()`.
3. **Missing GPS Fields on Mobile Collection (`app/Livewire/Collection/CollectionAgentMobilePage.php`)**
   - *Root Cause*: `CollectionAgentMobilePage` did not expose `$gpsLat` / `$gpsLng` or pass them to `createReceipt()`.
   - *Fix*: Added `$gpsLat` and `$gpsLng` properties and passed them to `createReceipt()`.
4. **Missing Write Authorization on Ugrahi Dashboard (`app/Livewire/Pages/UgrahiDashboardPage.php`)**
   - *Root Cause*: `addFollowup()`, `markFollowupStatus()`, and `requestWriteOff()` lacked `Gate::authorize('create', Receipt::class)`.
   - *Fix*: Added `Gate::authorize('create', Receipt::class)` on all three write actions + EN/HI translations (`lang/en/m11.php`, `lang/hi/m11.php`).

---

## 3. Changed & Created Files

- `app/Services/CollectionService.php`
- `app/Policies/ReceiptPolicy.php`
- `app/Livewire/Collection/CollectionAgentMobilePage.php`
- `app/Livewire/Pages/UgrahiDashboardPage.php`
- `lang/en/m11.php`
- `lang/hi/m11.php`
- `tests/Feature/CollectionAuditTest.php`
- `docs/qa/STEP_13_COLLECTION.md`

---

## 4. Test Results

- **Pest (`CollectionAuditTest` + `M11CollectionTest`)**: **6 passed (35 assertions)** in `28.23s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`0` receipts, `0` allocations, `0` followups, `0` write-offs).
