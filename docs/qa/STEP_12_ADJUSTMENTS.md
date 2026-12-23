# Step 12 — Adjustment Rules & Vehicle Profit QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 0 adjustment rules / 28 supplier views verified) + Source Inspection (`app/Services/AdjustmentService.php`, `app/Services/PattiService.php`, `app/Policies/AdjustmentRulePolicy.php`, `app/Livewire/Pages/AdjustmentRulesPage.php`, `app/Livewire/Pages/VehicleProfitReportPage.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Weight & Rate Adjustments, Supplier/Item Specificity & Rule Priorities** | `AdjustmentService::findMatchingRule`, `applyForSaleLine`, `applyRule` | `AdjustmentsAndVehicleProfitAuditTest` (supplier+item specific rule overrides global rule despite higher `priority` number; manual calculation `160 - 8*0.5 = 156.000 kg @ 48.00 = 7488.00` exact match) | **PASS** |
| **Original Transaction Preservation & Auditability** | `SaleLine`, `SaleLineSupplierView`, `AdjustmentService::manualOverride` | `AdjustmentsAndVehicleProfitAuditTest` (`SaleLine` & `actual_*` columns untouched; `weight_rule_id`, `rate_rule_id`, `is_manual_override`, and activity log preserved) | **PASS** |
| **Vehicle-Wise Profit & Loss + Freight** | `/patti/vehicle-profit` (`VehicleProfitReportPage`, `PattiService::vehicleProfitReport`) | `AdjustmentsAndVehicleProfitAuditTest` (active sales summed, cancelled sales/challans excluded, `margin = 8000 - 7488 = 512.00`, `freight = 1500.00`) | **PASS** |
| **Password Lock & Policy Authorization** | `AdjustmentRulesPage`, `AdjustmentRulePolicy` | `AdjustmentsAndVehicleProfitAuditTest` (password lock blocks `createRule()` until verified; `Munim` blocked `403` on rule mutations; `Accountant`/`Sale Operator` blocked `403` on both routes) | **PASS** |
| **`M07AndM08PattiTest.php:297` & `MunimPermissionsTest` Investigation** | `M07AndM08PattiTest`, `MunimPermissionsTest`, `AdjustmentRulePolicy` | Both tests pass (`Accountant` `403`; `Munim` `200` on GET, `403` on rule mutations) | **PASS** |
| **Live Browser Clicking** | `/patti/adjustments`, `/patti/vehicle-profit` | Not executed in live browser due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Investigation of `M07AndM08PattiTest.php:297` & Required Product Decision

- **`M07AndM08PattiTest.php:297`**: Passed (`Accountant` receives `403` on both `/patti/adjustments` and `/patti/vehicle-profit`).
- **Role Access Policy Discrepancy**:
  - `AdjustmentRulePolicy` restricts `viewAny`, `create`, `update`, and `delete` strictly to `Owner` (and `Super Admin` via `Gate::before`).
  - `AdjustmentRulesPage::canAccess()` and `VehicleProfitReportPage::canAccess()` allow `['Super Admin', 'Owner', 'Munim']`, which is explicitly asserted by `MunimPermissionsTest.php` (`GET /patti/adjustments` and `GET /patti/vehicle-profit` return `200` for `Munim`).
  - **Safer Restriction Preserved**: We preserved `AdjustmentRulePolicy` as `Owner`-only for all rule mutations (`createRule`, `toggleRule`, `deleteRule`, `saveOverride`) while keeping `GET` access for `Munim` so `MunimPermissionsTest` remains valid.
- **Required Product Decision**: Confirm with the business owner whether `Munim` should retain read-only/view access to `/patti/adjustments` and `/patti/vehicle-profit` (current state) or whether those sensitive margin/adjustment pages should be restricted strictly to `Owner` & `Super Admin` only.

---

## 3. Issues Discovered & Fixed

1. **Missing Password-Lock & `AdjustmentRulePolicy` Checks on Livewire Mutations (`app/Livewire/Pages/AdjustmentRulesPage.php`)**
   - *Root Cause*: `createRule()`, `toggleRule()`, `deleteRule()`, and `saveOverride()` did not verify `$this->unlocked` (when `adjustments.require_password` is enabled) or `Gate::authorize(...)` against `AdjustmentRulePolicy`.
   - *Fix*: Added `abort_unless($this->unlocked, 403)` and `Gate::authorize(...)` on all four mutation methods.
2. **Cancelled Sales & Cancelled Challans Included in Vehicle Profit Report (`app/Services/PattiService.php`)**
   - *Root Cause*: `PattiService::vehicleProfitReport()` did not exclude cancelled `Challan`s or `HELD`/`CANCELLED` `Sale`s when summing `SaleLineSupplierView` rows.
   - *Fix*: Filtered `Challan::status != CANCELLED` and `SaleLine.sale.status = ACTIVE`.

---

## 4. Changed & Created Files

- `app/Livewire/Pages/AdjustmentRulesPage.php`
- `app/Services/PattiService.php`
- `tests/Feature/AdjustmentsAndVehicleProfitAuditTest.php`
- `docs/qa/STEP_12_ADJUSTMENTS.md`

---

## 5. Test Results

- **Pest (`AdjustmentsAndVehicleProfitAuditTest` + `M07AndM08PattiTest` + `MunimPermissionsTest`)**: **7 passed (92 assertions)** in `33.20s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`0` adjustment rules, `28` `sale_line_supplier_views`).
