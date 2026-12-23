# Step 18 — Staff, Payroll & Hamal Labour QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 0 employees / 0 payroll runs / 1 labour / 0 work logs verified) + Source Inspection (`app/Services/PayrollAndLabourService.php`, `app/Livewire/Pages/StaffAndLabourPage.php`, `app/Http/Controllers/Payroll/PayslipPdfController.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Employee Management, Attendance (Present/Absent/Half-Day) & Salary Config (Monthly/Daily)** | `/staff` (`StaffAndLabourPage`, `PayrollAndLabourService`) | `PayrollAndLabourAuditTest` & `M17AndM18ExpensesPayrollTest` (monthly `15000/30 * 27.5 = 13750.00`, daily `400 * 10 = 4000.00`) | **PASS** |
| **Employee Advances, Deductions, Bonuses & Advance Recovery** | `PayrollAndLabourService::giveEmployeeAdvance`, `generateMonthlyPayroll`, `payPayroll` | `PayrollAndLabourAuditTest` (`13750 + 500 - 250 - 1000 = 13000.00` net; `STAFF_ADV` returns to `0.00`, `SALARY` debited `14000.00`) | **PASS** |
| **Duplicate Payroll Run & Duplicate Payment Prevention** | `PayrollAndLabourService::generateMonthlyPayroll`, `payPayroll` | `PayrollAndLabourAuditTest` (`payPayroll` twice throws `ValidationException`; re-generating payroll preserves `paid` runs) | **PASS** |
| **Hamal Labour Work Logs & Weekly Settlement + Voucher** | `PayrollAndLabourService::recordLabourWork`, `settleLabourWeek` | `PayrollAndLabourAuditTest` & `M17AndM18ExpensesPayrollTest` (`30 * 5 = 150.00` settled + `LABOUR_EXP` voucher; re-settling yields `0.00`) | **PASS** |
| **Payslip PDF & RBAC** | `/payroll/{payroll}/payslip/pdf` (`PayslipPdfController`), `StaffAndLabourPage` | `PayrollAndLabourAuditTest` (payslip PDF `200 OK`; `Gate Operator` blocked `403` on `/staff`) | **PASS** |
| **Live Browser Clicking** | `/staff` | Not executed in live browser due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **Re-Generating Payroll Overwrote Already-`paid` Runs Back to `draft` (`app/Services/PayrollAndLabourService.php`)**
   - *Root Cause*: `generateMonthlyPayroll()` used `PayrollRun::updateOrCreate(...)` with `'status' => 'draft'`, which reset already-paid payroll runs back to `draft` and allowed double payment.
   - *Fix*: Added a check skipping `updateOrCreate` when an existing `PayrollRun` for `(company_id, employee_id, year, month)` already has `status === 'paid'`.
2. **Silent Return on Duplicate `payPayroll()` & Missing Negative/Zero Guards (`app/Services/PayrollAndLabourService.php`)**
   - *Root Cause*: `payPayroll()` silently returned `$locked` when already paid, and `giveEmployeeAdvance()`, `generateMonthlyPayroll()` (bonuses/deductions), and `recordLabourWork()` did not reject `<= 0` or negative inputs.
   - *Fix*: Threw `ValidationException` on duplicate `payPayroll()`, `<= 0` advances, `<= 0` labour crates, and negative bonuses/deductions.
3. **Missing Write Authorization in `StaffAndLabourPage` (`app/Livewire/Pages/StaffAndLabourPage.php`)**
   - *Root Cause*: `canAccess()` allowed `staff.view` users, while all 7 write methods (`createEmployee`, `markAllPresent`, `giveAdvance`, `generatePayroll`, `payPayroll`, `addLabourWork`, `settleLabour`) lacked write-permission checks.
   - *Fix*: Added `authorizeWrite()` (`Super Admin`, `Owner`, `staff.manage`, `staff.create`) on all 7 methods.

---

## 3. Changed & Created Files

- `app/Services/PayrollAndLabourService.php`
- `app/Livewire/Pages/StaffAndLabourPage.php`
- `tests/Feature/PayrollAndLabourAuditTest.php`
- `docs/qa/STEP_18_PAYROLL_LABOUR.md`

---

## 4. Test Results

- **Pest (`PayrollAndLabourAuditTest` + `M17AndM18ExpensesPayrollTest`)**: **5 passed (43 assertions)** in `15.96s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`0` employees, `0` payroll runs, `1` labour, `0` work logs).
