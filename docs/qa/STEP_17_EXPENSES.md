# Step 17 — Expenses & Recurring Expenses QA Report

**Project**: FruitCRM / Mandi ERP (`mandi-erp/mandi-erp`)  
**Date**: 2026-12-24  
**Environment**: Isolated QA Database (SQLite `:memory:` via Pest) + MySQL (`mandi_erp`, 3 expense heads / 0 expenses / 0 recurring expenses verified) + Source Inspection (`app/Services/ExpenseService.php`, `app/Livewire/Pages/ExpenseManagerPage.php`, `app/Services/PostingService.php`)

---

## 1. Tested Features & Results

| Feature / Scenario | Route / Component / Service | Verification Method | Result |
| :--- | :--- | :--- | :---: |
| **Expense Heads, Cash, Bank & Vehicle Expenses + Accounting Vouchers** | `/expenses` (`ExpenseManagerPage`, `ExpenseService::recordExpense`, `PostingService::postExpense`) | `ExpensesAuditTest` (cash/bank/vehicle expenses, `CASH` / `BANK` ledger balances updated accurately) | **PASS** |
| **Expense Approval Limit, Editing & Cancellation Reversal** | `ExpenseService::approveExpense`, `updateExpense`, `cancelExpense` | `ExpensesAuditTest` (edit updates voucher, cancel reverses voucher & restores bank balance to `0.00`) | **PASS** |
| **Recurring Expense Config, Due Reminders & Duplicate Payment Guard** | `ExpenseService::getDueRecurringReminders`, `payRecurring` | `ExpensesAuditTest` & `M17AndM18ExpensesPayrollTest` (due reminder, payment advances `next_due_date`, duplicate pay for same cycle blocked) | **PASS** |
| **Expense Reports (By Head & Vehicle-Wise)** | `ExpenseService::expenseByHead`, `vehicleWiseExpense` | `ExpensesAuditTest` (cancelled expenses excluded, active totals match) | **PASS** |
| **Invalid Amounts, Locked Periods & RBAC** | `ExpenseService::recordExpense`, `ExpenseManagerPage` | `ExpensesAuditTest` (`<= 0` amount rejected, `PeriodLockedException` on locked date, `Gate Operator` blocked `403` on `/expenses`) | **PASS** |
| **Live Browser Clicking** | `/expenses` | Not executed in live browser due to browser subagent `flash` model quota (`429`) from Step 03 | **NOT TESTED** |

---

## 2. Issues Discovered & Fixed

1. **Duplicate Recurring Expense Payment Allowed (`app/Services/ExpenseService.php`)**
   - *Root Cause*: `payRecurring()` did not `lockForUpdate()` the `RecurringExpense` row or check `is_active` / `next_due_date > payDate`, allowing double-payments for the same cycle.
   - *Fix*: Added `lockForUpdate()`, `is_active` check, and `next_due_date > payDate` guard in `payRecurring()`.
2. **Missing Expense Editing, Cancellation & Amount/Head Validation (`app/Services/ExpenseService.php`)**
   - *Root Cause*: `recordExpense()` did not reject `<= 0` amounts or cross-company `expense_head_id`s, and `ExpenseService` lacked `updateExpense()` and `cancelExpense()`.
   - *Fix*: Added positive amount & company-scoped `ExpenseHead` validation in `recordExpense()`, and implemented `updateExpense()` and `cancelExpense()` with voucher reversal and period-lock checks.
3. **Missing Write & Approval Authorization in `ExpenseManagerPage` (`app/Livewire/Pages/ExpenseManagerPage.php`)**
   - *Root Cause*: `canAccess()` allowed `expenses.view` users, while `saveExpense()`, `approve()`, `saveRecurring()`, and `payRecurring()` lacked authorization checks.
   - *Fix*: Added `authorizeWrite()` (`expenses.create` / `expenses.manage`) and `authorizeApprove()` (`expenses.approve` / `expenses.manage`) plus `cancelExpense()` action.

---

## 3. Changed & Created Files

- `app/Services/ExpenseService.php`
- `app/Livewire/Pages/ExpenseManagerPage.php`
- `tests/Feature/ExpensesAuditTest.php`
- `docs/qa/STEP_17_EXPENSES.md`

---

## 4. Test Results

- **Pest (`ExpensesAuditTest` + `M17AndM18ExpensesPayrollTest`)**: **5 passed (37 assertions)** in `15.41s`, `0` failures.
- **MySQL (`mandi_erp`)**: Verified database connectivity and existing record counts (`3` expense heads, `0` expenses, `0` recurring expenses).
