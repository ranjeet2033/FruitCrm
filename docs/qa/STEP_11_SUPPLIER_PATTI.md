# Step 11 — Supplier Patti & Settlement QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 0 pattis / 0 patti lines / 0 patti payments verified) + Source Inspection (`app/Services/PattiService.php`, `app/Livewire/Pages/PattiManagerPage.php`, `app/Http/Controllers/Patti/PattiPrintController.php`, `app/Policies/PattiPolicy.php`, `resources/views/livewire/pages/patti-manager.blade.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Manual Calculation vs System Calculation** | `PattiService::generateDraft`, `computeChargeAmount`, `recalculateTotals` | `SupplierPattiAuditTest` & `M07AndM08PattiTest` (Gross `10000.00` − Comm `600.00` − Mandi Fee `100.00` − Hammali `50.00` − Freight `300.00` − Adv `500.00` − Other `150.00` = `8300.00` exact match) | **PASS** |
| **Double-Settlement Prevention** | `PattiService::generateDraft` | `SupplierPattiAuditTest` (second Patti for already-settled `SaleLine` blocked with `ValidationException`) | **PASS** |
| **Patti Generation, Numbering, Finalisation & Revision (v2)** | `PattiService::generateDraft`, `finalise`, `revise` | `M07AndM08PattiTest` & `SupplierPattiAuditTest` (`PT-` numbering, duplicate `patti_no` block, revision v2) | **PASS** |
| **Partial Settlement & Supplier Payment** | `PattiService::recordPayment`, `PattiManagerPage::submitPay` | `SupplierPattiAuditTest` & `M07AndM08PattiTest` (`3300.00` partial payment keeps `FINAL`, full payment sets `PAID`, draft/cancelled payment blocked) | **PASS** |
| **Cancellation, Accounting Reversal & Re-Settlement Eligibility** | `PattiService::cancel`, `PattiManagerPage::cancelPatti` | `SupplierPattiAuditTest` (Patti + Payment vouchers cancelled, supplier ledger returns to `0.00`, sale line becomes eligible again) | **PASS** |
| **Approved Deductions & Margin Privacy** | `AdjustmentService`, `AdjustmentRulesPage`, `PattiService::vehicleProfitReport` | `M07AndM08PattiTest` (owner vs non-owner access to adjustment/margin screens) | **PASS** |
| **Patti Printing (Bilingual HI+EN, Nakal, 10-Day, PDF + QR)** | `/patti/{patti}/print/{format}` (`PattiPrintController`) | `M07AndM08PattiTest` (bilingual PDF renders cleanly) | **PASS** |
| **RBAC (`PattiPolicy`)** | `PattiManagerPage`, `PattiPolicy` | `SupplierPattiAuditTest` (`Gate Operator` blocked `403` on `/patti`) | **PASS** |
| **Live Browser Clicking** | `/patti` | Not executed in live browser due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **Same `SaleLine` Could Be Settled Twice Across Multiple Pattis (`app/Services/PattiService.php`)**
   - *Root Cause*: `PattiService::generateDraft()` queried active `SaleLine`s without excluding `sale_line_id`s already linked to non-cancelled `Patti`s.
   - *Fix*: Added `whereNotIn('id', ...)` subquery excluding `patti_lines.sale_line_id` for all non-cancelled, non-deleted `pattis` of the company. Cancelled pattis automatically release their `sale_line_id`s for re-settlement.
2. **Missing Patti Cancellation & Voucher Reversal Workflow (`app/Services/PattiService.php`, `app/Livewire/Pages/PattiManagerPage.php`, `resources/views/livewire/pages/patti-manager.blade.php`)**
   - *Root Cause*: `PattiService` had `revise()` (which created v2) but no standalone `cancel()` method to void a Patti and reverse both its Patti voucher and any `PattiPayment` vouchers.
   - *Fix*: Added `PattiService::cancel()`, `PattiManagerPage::cancelPatti()`, and the Cancel action button in `patti-manager.blade.php`.
3. **Payment Allowed on Draft/Cancelled Pattis & Missing Write Authorization (`app/Services/PattiService.php`, `app/Livewire/Pages/PattiManagerPage.php`)**
   - *Root Cause*: `recordPayment()` did not verify Patti status (`FINAL`/`APPROVED`/`PAID`), `generateDraft()` did not reject negative `advance_adjusted`/`other_deductions` or duplicate `patti_no`, and `PattiManagerPage::generateDraft()` / `submitPay()` lacked `Gate::authorize(...)` checks.
   - *Fix*: Added status guard in `recordPayment()`, negative deduction & duplicate `patti_no` checks in `generateDraft()`, `Gate::authorize(...)` in `PattiManagerPage`, and EN/HI translations (`lang/en/m07_m08.php`, `lang/hi/m07_m08.php`).

---

## 3. Changed & Created Files

- `app/Services/PattiService.php`
- `app/Livewire/Pages/PattiManagerPage.php`
- `resources/views/livewire/pages/patti-manager.blade.php`
- `lang/en/m07_m08.php`
- `lang/hi/m07_m08.php`
- `tests/Feature/SupplierPattiAuditTest.php`
- `docs/qa/STEP_11_SUPPLIER_PATTI.md`

---

## 4. Test Results

- **Pest (`SupplierPattiAuditTest` + `M07AndM08PattiTest`)**: **6 passed (57 assertions)** in `25.29s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`0` pattis, `0` patti lines, `0` patti payments).
