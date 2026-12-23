# Step 06 — Inward Challan & Gate Entry QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 32 challans / 32 lots verified) + Source Inspection (`app/Livewire/Inward/`, `app/Services/ChallanService.php`, `app/Services/CrateService.php`, `app/Services/StockService.php`, `app/Services/PostingService.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Challan Creation (Draft & Confirm)** | `/inward/challans/create` (`ChallanEntry`, `ChallanService::saveChallan`) | `InwardChallanAuditTest` & `M04InwardChallanTest` (draft save, confirm, multi-supplier, multi-item, grades, purchase modes) | **PASS** |
| **Challan Editing & Re-Posting** | `/inward/challans/{challan}/edit` (`ChallanEntry`, `ChallanService::saveChallan`) | `InwardChallanAuditTest` (edit draft -> confirm -> edit confirmed; old stock, vouchers & crate stock reversed and re-posted) | **PASS** |
| **Challan Cancellation & Deletion** | `/inward/challans` (`ChallanRegister`, `ChallanService::cancelChallan`, `deleteChallan`) | `InwardChallanAuditTest` & `M04InwardChallanTest` (`CANCELLED` status, lot closure, stock/crate/voucher reversal, sold-lot guard) | **PASS** |
| **Vehicle & Driver Selection + Inline Modal** | `ChallanEntry::updatedVehicleId`, `createVehicle` | `InwardChallanAuditTest` & `M04InwardChallanTest` (vehicle auto-fill, inline creation, `newVehicleMobile` regex validation, RBAC) | **PASS** |
| **Weights, Crates, Freight & Advances** | `ChallanService::calculateLineWeights`, `PostingService` | `M04InwardChallanTest` (gross/tare/net bcmath, manual tare override, outright purchase, supplier advance, cash freight vouchers) | **PASS** |
| **Challan & Lot Numbering** | `NumberSeries::next` (`DocumentType::CHALLAN`, `LOT`) | `InwardChallanAuditTest` & `M04InwardChallanTest` (monotonic unique numbering + duplicate explicit `challan_no` rejection) | **PASS** |
| **Automatic Lot, Stock Ledger & Crate Transactions** | `StockService::postLotIn`, `CrateService::receiveFromSupplier` | `InwardChallanAuditTest` & `M04InwardChallanTest` (lots, `stock_ledger`, `crate_transactions`, `crate_stocks`) | **PASS** |
| **Invalid Weights, Negative Qty & Zero Lines** | `ChallanService::saveChallan` | `InwardChallanAuditTest` (negative qty/weight/freight, `tare_weight > gross_weight`, zero-qty+zero-gross lines rejected) | **PASS** |
| **Locked Dates & RBAC** | `DateLock`, `ChallanPolicy` | `M04InwardChallanTest` (`PeriodLockedException`) & `InwardChallanAuditTest` (`Sale Operator` blocked `403`) | **PASS** |
| **Register & Gate Pass Printing (A5 / 80mm + QR)** | `/inward/challans`, `/inward/challans/{challan}/print/{format}` | `M04InwardChallanTest` (filters, register table, A5 & 80mm views with QR SVG) | **PASS** |
| **Scale Weight Input (`applyScaleWeight`)** | `ChallanEntry::applyScaleWeight` | `InwardChallanAuditTest` (programmatic `scaleWeight` apply to focused row) | **PASS** |
| **Physical WebSerial Hardware Scale** | `challan-entry.blade.php` (`navigator.serial`, `config('mandi.webserial_enabled') === false`) | Not tested — WebSerial is disabled in config and no physical scale hardware is attached | **NOT TESTED** |
| **Live Browser Clicking** | `/inward/challans/*` | Not executed separately due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **Crate Stock & Ledger Not Reversed on Challan Edit / Cancel / Delete (`app/Services/CrateService.php`, `app/Services/ChallanService.php`)**
   - *Root Cause*: `CrateService::receiveFromSupplier()` deleted old `CrateTransaction` rows without reversing `CrateStock` (`in_godown_qty` / `with_parties_qty`) for `is_own` crate types, and `ChallanService::saveChallan()` (when reverting to draft) and `deleteChallan()` did not reverse crate transactions at all.
   - *Fix*: Added `CrateService::reverseChallanCrates(Challan $challan)` using `lockForUpdate()` to reverse `CrateStock` balances and delete `CrateTransaction` rows; wired it into `receiveFromSupplier()`, `ChallanService::saveChallan()` (on `$existing`), `cancelChallan()`, and `deleteChallan()`.
2. **Missing Validation for Negative Values, Zero Lines, Tare > Gross, and Duplicate Challan Numbers (`app/Services/ChallanService.php`)**
   - *Root Cause*: `calculateLineWeights()` silently clamped negative net weights (`tare_weight > gross_weight`) to `0.000`, and `saveChallan()` did not reject negative quantities, weights, rates, advances, freight, or crate quantities.
   - *Fix*: Added `ValidationException` checks in `ChallanService::saveChallan()` for negative header/line/crate values, zero-qty + zero-gross lines, `tare_weight > gross_weight` when `gross_weight > 0`, and duplicate `challan_no` per company.
3. **Missing Challan Cancellation Workflow (`app/Enums/ChallanStatus.php`, `app/Services/ChallanService.php`, `app/Livewire/Inward/ChallanRegister.php`, `resources/views/livewire/inward/challan-register.blade.php`)**
   - *Root Cause*: `ChallanStatus` had no `CANCELLED` state and `ChallanRegister` only offered hard/soft delete without a formal cancellation flow that preserves the audit trail while closing lots and reversing stock/crates/vouchers.
   - *Fix*: Added `ChallanStatus::CANCELLED`, `ChallanService::cancelChallan()`, `ChallanRegister::cancelChallan()`, `assertEditable()` guard against editing cancelled challans, UI cancel button + rose badge, and EN/HI translations (`lang/en/m04.php`, `lang/hi/m04.php`).
4. **Inline Vehicle Modal Authorization, Mobile Validation & Double-Submit Guard (`app/Livewire/Inward/ChallanEntry.php`, `resources/views/livewire/inward/challan-entry.blade.php`)**
   - *Root Cause*: `createVehicle()` lacked `$this->authorize('create', Challan::class)` and mobile regex validation, and `save()` buttons lacked `wire:target="save"` disabled styling.
   - *Fix*: Added authorization + `regex:/^[0-9+\-\s]{7,20}$/` validation + `@error('newVehicleMobile')` in the modal, and `wire:target="save"` disabled styling on both Save buttons.

---

## 3. Changed & Created Files

- `app/Enums/ChallanStatus.php`
- `app/Services/CrateService.php`
- `app/Services/ChallanService.php`
- `app/Livewire/Inward/ChallanEntry.php`
- `app/Livewire/Inward/ChallanRegister.php`
- `resources/views/livewire/inward/challan-entry.blade.php`
- `resources/views/livewire/inward/challan-register.blade.php`
- `lang/en/m04.php`
- `lang/hi/m04.php`
- `tests/Feature/InwardChallanAuditTest.php`
- `docs/qa/STEP_06_INWARD.md`

---

## 4. Test Results

- **Pest (`InwardChallanAuditTest` + `M04InwardChallanTest`)**: **8 passed (67 assertions)** in `33.34s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`32` challans, `32` lots); `config('mandi.webserial_enabled')` confirmed `false`.
