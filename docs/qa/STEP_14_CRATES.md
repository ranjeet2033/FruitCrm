# Step 14 — Crate Management QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 3 crate types / 0 crate stocks / 0 crate transactions verified) + Source Inspection (`app/Services/CrateService.php`, `app/Livewire/Pages/CrateManagementPage.php`, `app/Livewire/Pages/CrateReportsPage.php`, `app/Http/Controllers/Crates/CrateStatementPdfController.php`, `app/Policies/CrateTransactionPolicy.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Crate Masters, Own Crate Opening/Purchase, Issue, Return, Lost & Damaged** | `/crates` (`CrateManagementPage`, `CrateService`) | `CrateManagementAuditTest` & `M10CrateManagementTest` (`total_own = in_godown + with_parties + lost_damaged` `100 = 85 + 5 + 10` exact reconciliation) | **PASS** |
| **Supplier Crate Inward, Return to Supplier, Wholesale Sale Issue & Cancellation Reversal** | `ChallanService`, `SaleService`, `CrateService` | `InwardChallanAuditTest` (Step 06), `WholesaleSalesAuditTest` (Step 08), `M10CrateManagementTest` | **PASS** |
| **Lost Crate Charges & Accounting Voucher** | `CrateService::chargeLostCrates`, `PostingService::postCrateLostCharge` | `M10CrateManagementTest` & `CrateManagementAuditTest` | **PASS** |
| **Negative / Zero Qty & Negative Godown Stock Guard** | `CrateService::recordTransaction`, `chargeLostCrates`, `syncOwnCrateStock` | `CrateManagementAuditTest` (0/negative qty rejected; `crates.allow_negative = false` blocks issuing beyond godown stock) | **PASS** |
| **Party Balances, Crate Reports, CSV Export & PDF Statement** | `/crates/reports` (`CrateReportsPage`), `/crates/statement/{party}/pdf` (`CrateStatementPdfController`) | `CrateManagementAuditTest` & `M10CrateManagementTest` (CSV download & PDF stream) | **PASS** |
| **RBAC & Tenant Isolation** | `CrateManagementPage`, `CrateStatementPdfController`, `CrateTransactionPolicy` | `CrateManagementAuditTest` (`Sale Operator` blocked `403` on `/crates`) | **PASS** |
| **Live Browser Clicking** | `/crates`, `/crates/reports` | Not executed in live browser due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **Negative / Zero Crate Quantity & Unchecked Godown Stock (`app/Services/CrateService.php`)**
   - *Root Cause*: `recordTransaction()` and `chargeLostCrates()` did not reject `<= 0` or negative quantities, and `syncOwnCrateStock()` did not use `lockForUpdate()` or enforce `crates.allow_negative`.
   - *Fix*: Added `ValidationException` guards for `<= 0` / negative quantities, added `lockForUpdate()` in `syncOwnCrateStock()`, and enforced `crates.allow_negative` when disabled (`false`) on `ISSUE` and `OWN_LOSS` + EN/HI translations (`lang/en/m10.php`, `lang/hi/m10.php`).
2. **Missing Write Authorization in `CrateManagementPage` (`app/Livewire/Pages/CrateManagementPage.php`)**
   - *Root Cause*: `canAccess()` allowed view-only users, while `submitQuickEntry()`, `submitReturnToSupplier()`, `submitOwnStock()`, `submitLostCharge()`, and `saveRule()` had no `Gate::authorize('create', CrateTransaction::class)` check.
   - *Fix*: Added `Gate::authorize('create', CrateTransaction::class)` to all 5 write methods.
3. **Missing Explicit Tenant Check on `CrateStatementPdfController` (`app/Http/Controllers/Crates/CrateStatementPdfController.php`)**
   - *Root Cause*: `show(Party $party)` did not explicitly assert `$party->company_id === TenantContext::companyId()`.
   - *Fix*: Added `abort_unless((int) $party->company_id === (int) TenantContext::companyId(), 403);`.

---

## 3. Changed & Created Files

- `app/Services/CrateService.php`
- `app/Livewire/Pages/CrateManagementPage.php`
- `app/Http/Controllers/Crates/CrateStatementPdfController.php`
- `lang/en/m10.php`
- `lang/hi/m10.php`
- `tests/Feature/CrateManagementAuditTest.php`
- `docs/qa/STEP_14_CRATES.md`

---

## 4. Test Results

- **Pest (`CrateManagementAuditTest` + `M10CrateManagementTest`)**: **5 passed (27 assertions)** in `20.03s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`3` crate types, `0` crate stocks, `0` crate transactions).
