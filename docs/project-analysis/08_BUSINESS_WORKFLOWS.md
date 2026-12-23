# 08 — End-to-End Business Workflows

## 1. Core Mandi Trading Lifecycle (Inward -> Auction Sale -> Patti -> Ugrahi -> Accounting)

```mermaid
flowchart LR
    A["1. Inward Challan\n(ChallanService)"] -->|"Creates Lots & Stock"| B["2. Lots & Stock Ledger\n(StockService)"]
    A -->|"Posts Freight / Advance"| V["Accounting Vouchers\n(PostingService)"]
    B -->|"FIFO / Manual Lot Pick"| C["3. Quick Sale / Boli POS\n(SaleService)"]
    C -->|"Deducts Lot Balance"| B
    C -->|"Issues Crates"| CR["Crate Ledger\n(CrateService)"]
    C -->|"Posts Buyer Receivable"| V
    C -->|"Settled Sold Lots"| D["4. Supplier Patti\n(PattiService + AdjustmentService)"]
    D -->|"Deducts Comm/Fee/Advances"| V
    C -->|"Customer Credit Dues"| E["5. Collection / Ugrahi\n(CollectionService)"]
    E -->|"Allocates to Bills & Posts Receipt"| V
```

---

## 2. Detailed Workflows

### Workflow 1: First-Run Setup & User Onboarding
- **Starting Point**: Uninitialized installation (`User::count() === 0` or `Company::count() === 0`).
- **Steps**:
  1. `GET /login` shows First-Run Setup banner -> user visits `GET /setup` (`SetupWizardController@show`).
  2. User submits Company Profile, Main Branch, Current Financial Year (`dd-mm-yyyy`), and Owner credentials (`SetupWizardRequest`).
  3. `SetupWizardService::completeSetup()` runs in `DB::transaction`: creates `Company`, `Branch`, `FinancialYear`, default `NumberSeries`, `CompanySetting`/`Setting`, seeds roles/permissions (`RolePermissionSeeder`), seeds default Chart of Accounts, creates Owner user, and logs them in.
  4. Subsequent staff users are created by Owner/Admin in `/settings/users` (`UsersPage`).
- **Permissions**: Public on first run only; `/setup` redirects to `/login` or `/dashboard` once setup is complete.

### Workflow 2: Inward Challan Entry
- **Starting Point**: `/inward/challans/create` (`ChallanEntry` -> `ChallanService::saveChallan()`).
- **Steps**:
  1. Gate Operator / Munim selects date, vehicle, driver, source, freight, and enters supplier/item/grade/crates/gross/tare weights (optional WebSerial scale).
  2. Backend checks `DateLockService` & `FinancialYearService` (rejects locked dates/closed FYs).
  3. Creates `challans` + `challan_lines` + `challan_crate_entries`, auto-generates `lots` (`Lot` per line), writes `stock_ledger` IN entries, records `supplier_advances` if paid, and posts freight/advance vouchers via `PostingService`.
- **Permissions**: `inward.create` / `inward.manage`.

### Workflow 3: Wholesale Quick Sale / Auction (Boli) & Held Bills
- **Starting Point**: `/sales/pos` (`QuickSaleEntry` -> `SaleService::saveSale()`).
- **Steps**:
  1. Select customer (or Walk-in/Cash), view live outstanding & credit limit snapshot, add items (auto-picking oldest open lot or manual lot).
  2. Optionally add Auction (Boli) bids or Hold Bill (`F5`) for later recall.
  3. `SaleService::saveSale()` validates date locks, credit limit/overdue blocks (`sale.credit_limit_block`, `sale.overdue_days_block`), deducts `lots.balance_weight`, writes `stock_ledger` OUT entries, applies `ChargeService` extra charges, records `sale_crate_issues`, and posts customer receivable / cash receipt via `PostingService`.
  4. Prints `80mm` / `A5` / `A4` / PDF via `SalePrintController`.
- **Permissions**: `sales.create` / `sales.manage`.

### Workflow 4: Retail Shop POS & Shift Management
- **Starting Point**: `/pos` (`RetailPosPage` -> `RetailPosService`) & `/retail/manage` (`RetailManagementPage`).
- **Steps**:
  1. Cashier opens a shift on a `PosCounter`, scans/selects items using `retail_daily_rates`, accepts Cash/UPI/Card/Split payments (`retail_sales`), updates `retail_stocks` & loyalty points, and closes shift with cash reconciliation.
- **Permissions**: `retail_pos.view` or `sales.view` / `sales.manage`.

### Workflow 5: Supplier Patti (Account Sale) & Adjustments
- **Starting Point**: `/patti` (`PattiManagerPage` -> `PattiService`) & `/patti/adjustments` (`AdjustmentRulesPage` -> `AdjustmentService`).
- **Steps**:
  1. Select supplier and date range -> `PattiService` gathers unsettled `sale_lines`, applies `AdjustmentService` (`sale_line_supplier_views`) if configured, computes gross sale, deducts commission, mandi fee, hammali, freight, `supplier_advances`, and `supplier_loan_repayments`.
  2. Generates numbered `Patti`, posts accounting voucher (`PostingService`), and prints Patti PDF/thermal.
- **Permissions**: `patti.create` / `patti.manage`.

### Workflow 6: Customer Collection (Ugrahi) & Bill Allocation
- **Starting Point**: `/collection/receipt` (`FastReceiptPage`) or `/collection/agent` (`CollectionAgentMobilePage`).
- **Steps**:
  1. Select customer, enter amount & mode (Cash/UPI/Bank/Cheque).
  2. `CollectionService::createReceipt()` creates `receipts`, allocates against unpaid `sales` (`receipt_allocations` FIFO or manual), records `cheques` if cheque mode, and posts receipt voucher via `PostingService`.
- **Permissions**: `collection.create` / `collection.manage`.

### Workflow 7: Day Close & Year-End Closing
- **Day Close** (`/accounts/day-close` -> `DayCloseService`): Counts cash denominations, compares expected vs physical cash, creates `day_closes` record, and optionally applies a `DateLock`.
- **Year-End Closing** (`/accounts/year-end` -> `YearEndClosingService`): Computes closing balances of Asset/Liability/Equity/Party accounts, carries them forward into `account_opening_balances` of the next `FinancialYear`, and marks the old FY closed/locked.
