# 02 — Complete Module Inventory

All modules and submodules discovered from `app/Enums/ModuleKey.php`, `routes/web.php`, `routes/api.php`, `app/Livewire/`, `app/Services/`, and `resources/views/`.

---

## 1. Authentication, Setup & Portal
- **Purpose**: User login, first-run company/branch/FY/owner setup wizard, forced password change, session timeout, and optional external party OTP portal.
- **Pages / Screens**:
  - Staff Login (`/login`) — `Auth\LoginController@show` -> `resources/views/auth/login.blade.php`
  - First-Run Setup Wizard (`/setup`) — `SetupWizardController@show` -> `resources/views/setup/wizard.blade.php`
  - Force Password Change (`/password/force-change`) — `Auth\ForcePasswordChangeController`
  - Party OTP Portal (`/portal/login`, `/portal/supplier/{party}`, `/portal/customer/{party}`) — `Portal\PortalController` -> `resources/views/portal/login.blade.php`
  - Public Register (`/register`) — `Auth\RegisterController` exists, **intentionally commented out in `routes/web.php`** for private ERP use.
- **Services**: `SetupWizardService`, `UserSecurityService`
- **Database Tables**: `users`, `sessions`, `password_reset_tokens`, `login_histories`, `portal_otps`, `companies`, `branches`, `financial_years`
- **Status**: **Implemented** (Public `/register` intentionally disabled/commented; Portal OTP uses hardcoded `'123456'` in `local`/`testing`).

---

## 2. Overview / Dashboard (`dashboard`)
- **Purpose**: Real-time KPI summary (Today Inward, Today Sales, Pending Ugrahi, Crates Outstanding), 7-day sales trend, First-10-Minutes onboarding checklist, and quick-action navigation.
- **Pages / Screens**: `GET /dashboard` (`App\Livewire\Dashboard\DashboardPage` -> `livewire/dashboard/dashboard-page.blade.php`)
- **API**: `GET /api/v1/dashboard/summary`
- **Permissions**: `dashboard.view`
- **Status**: **Implemented**

---

## 3. Masters (`masters`)
- **Purpose**: Central directory and CRUD management for all Mandi master data.
- **Submodules & Screens**:
  1. **Parties (Farmers & Buyers)**: `/masters/parties` (`PartiesPage`) — Farmers, Suppliers, Customers, Both; credit limit, commission %, opening balance, area/route.
  2. **Items (Sabzi & Fruits)**: `/masters/items` (`ItemsPage`) — HSN code, GST %, base unit, item group, grades (`item_grades`), packings (`item_packings`).
  3. **Vehicles**: `/masters/vehicles` (`VehiclesPage`) — Vehicle no, owner/driver, transporter link.
  4. **Salesmen & Brokers**: `/masters/salesmen` (`SalesmenPage`) — Commission/incentive basis & user link.
  5. **Charge Masters**: `/masters/charge-masters` (`ChargeMastersPage`) — Commission, Mandi Fee, Hammali, etc. (`ChargeService`).
  6. **Rate Lists**: `/masters/rate-lists` (`RateListsPage`) — Item-wise customer/daily rate sheets.
  7. **Simple Masters** (`/masters/{type}` via `SimpleMasterPage`): `item-groups`, `units`, `areas`, `routes`, `agencies`, `transporters`, `labours`, `banks`, `cash-accounts`, `stores`, `crate-types`, `expense-heads`, `income-heads`.
  8. **Excel Import Wizard**: `/masters/import` (`MasterImportPage` + `MasterImportService`).
- **Services**: `MasterDataService`, `PartyService`, `ChargeService`, `MasterImportService`
- **Database Tables**: `parties`, `items`, `item_groups`, `item_grades`, `item_packings`, `units`, `areas`, `routes`, `salesmen`, `agencies`, `vehicles`, `transporters`, `labours`, `banks`, `cash_accounts`, `stores`, `charge_masters`, `rate_lists`, `rate_list_items`, `crate_types`, `expense_heads`, `income_heads`
- **API**: `GET /api/v1/masters/{type}` (`items`, `parties`, `areas`, `vehicles`)
- **Permissions**: `masters.view`, `masters.create`, `masters.update`, `masters.delete`, `masters.manage`
- **Status**: **Implemented**

---

## 4. Inward / Challan (`inward`)
- **Purpose**: Record arriving truck/farmer produce challans, calculate gross/tare/net weight, record freight & supplier advances, track inward crates, and generate inventory Lots.
- **Pages / Screens**:
  - New / Edit Challan: `/inward/challans/create`, `/inward/challans/{challan}/edit` (`ChallanEntry`)
  - Challan Register: `/inward/challans` (`ChallanRegister`)
  - Gate Pass / Print: `/inward/challans/{challan}/print/{format?}` (`ChallanPrintController`)
- **Services**: `ChallanService`, `StockService`, `CrateService`, `PostingService`, `NumberSeriesService`
- **Database Tables**: `challans`, `challan_lines`, `challan_crate_entries`, `challan_photos`, `lots`, `stock_ledger`, `supplier_advances`
- **API**: `POST /api/v1/challans` (Idempotent)
- **Permissions**: `inward.view`, `inward.create`, `inward.update`, `inward.delete`, `inward.print`, `inward.manage`, `challans.*`
- **Known/Optional Integration**: WebSerial Weighing Scale (`config('mandi.webserial_enabled')`, disabled by default).
- **Status**: **Implemented**

---

## 5. Sales & Retail POS (`sales`)
- **Purpose**: High-speed Mandi auction (Boli) & wholesale quick sales, held bills, day sale register, retail shop POS with shift/counter management, and customer billing.
- **Submodules & Screens**:
  1. **Quick Sale (POS) & Auction (Boli)**: `/sales/pos`, `/sales/{sale}/edit` (`QuickSaleEntry`)
  2. **Day Sale Register**: `/sales` (`SaleRegister`), Print `/sales/{sale}/print/{format?}` (`SalePrintController`)
  3. **Retail POS**: `/pos` (`RetailPosPage`), Print `/pos/receipt/{sale}/{format?}`, Rate Board `/pos/rates/print` (`RetailPosPrintController`)
  4. **Retail Shop & Rates Management**: `/retail/manage` (`RetailManagementPage`) — Retail purchases, daily rates, wastage, counters, shifts, loyalty.
  5. **Customer Billing & Statements**: `/billing` (`CustomerBillingPage`), PDF/Print `/billing/daily/*`, `/billing/statement/*`, `/billing/voucher/*`, `/billing/cheque/*` (`CustomerBillingPrintController`)
- **Services**: `SaleService`, `RetailPosService`, `ChargeService`, `StockService`, `CrateService`, `PostingService`, `PrintService`
- **Database Tables**: `sales`, `sale_lines`, `sale_charges`, `sale_payments`, `sale_crate_issues`, `sale_line_supplier_views`, `retail_sales`, `retail_sale_lines`, `retail_purchases`, `retail_purchase_lines`, `retail_daily_rates`, `retail_stocks`, `retail_wastages`, `pos_counters`, `pos_shifts`, `loyalty_accounts`
- **API**: `POST /api/v1/sales` (Idempotent), `GET /api/v1/customers/{party}/ledger`
- **Permissions**: `sales.view`, `sales.create`, `sales.update`, `sales.delete`, `sales.print`, `sales.manage`, `retail_pos.view`
- **Status**: **Implemented**

---

## 6. Supplier Patti & Adjustments (`patti`)
- **Purpose**: Generate supplier Account Sale (Patti) statements from sold lots, apply deductions/advances/loans, configure weight/rate adjustment rules, and track vehicle-wise profit margins.
- **Submodules & Screens**:
  1. **Patti Manager**: `/patti` (`PattiManagerPage`), Print `/patti/{patti}/print/{format?}` (`PattiPrintController`)
  2. **Adjustment Rules**: `/patti/adjustments` (`AdjustmentRulesPage`) — Supplier/item weight & rate adjustments with optional password lock.
  3. **Vehicle Profit Report**: `/patti/vehicle-profit` (`VehicleProfitReportPage`) — Challan/vehicle margin & CSV export.
- **Services**: `PattiService`, `AdjustmentService`, `SupplierFinanceService`, `PostingService`
- **Database Tables**: `pattis`, `patti_lines`, `patti_charges`, `patti_payments`, `adjustment_rules`, `sale_line_supplier_views`
- **API**: `GET /api/v1/pattis/{patti}`
- **Permissions**: `patti.view`, `patti.create`, `patti.update`, `patti.delete`, `patti.print`, `patti.manage`
- **Status**: **Implemented**

---

## 7. Collection / Ugrahi (`collection`)
- **Purpose**: Fast customer payment receipts, bill-by-bill allocation, ageing/overdue tracking, agent route targets, and mobile GPS-tagged field collection.
- **Submodules & Screens**:
  1. **Fast Receipt**: `/collection/receipt` (`FastReceiptPage`)
  2. **Ugrahi Dashboard**: `/collection/dashboard` (`UgrahiDashboardPage`) — Ageing buckets, overdue alerts, collection targets, follow-ups, bad debt write-offs.
  3. **Collection Agent Mobile View**: `/collection/agent` (`CollectionAgentMobilePage`)
- **Services**: `CollectionService`, `PostingService`
- **Database Tables**: `receipts`, `receipt_allocations`, `collection_targets`, `followups`, `ugrahi_schedules`, `bad_debt_write_offs`
- **API**: `POST /api/v1/receipts` (Idempotent)
- **Permissions**: `collection.view`, `collection.create`, `collection.update`, `collection.approve`, `collection.print`, `collection.manage`
- **Status**: **Implemented**

---

## 8. Stock & Lots (`stock`)
- **Purpose**: Track remaining lot balances, ripening/cold-storage status, godown/store transfers, physical stock adjustments (shrinkage/damage), and stock valuation reports.
- **Submodules & Screens**:
  1. **Lot Management**: `/stock/lots` (`LotManagementPage`)
  2. **Stock Transfers**: `/stock/transfers` (`StockTransferPage`)
  3. **Stock Adjustments**: `/stock/adjustments` (`StockAdjustmentPage`)
  4. **Stock Reports**: `/stock/reports` (`StockReportsPage`)
- **Services**: `LotManagementService`, `StockService`, `StockReportService`
- **Database Tables**: `lots`, `stock_ledger`, `stock_transfers`, `stock_adjustments`, `stores`
- **API**: `GET /api/v1/stock/lots`
- **Permissions**: `stock.view`, `stock.manage`, `lots.*`, `stock_transfers.*`, `stock_adjustments.*`
- **Status**: **Implemented**

---

## 9. Crate Management (`crates`)
- **Purpose**: Track plastic/wooden crates issued to buyers, received from/returned to suppliers, own crate stock, crate deposits/penalties, and party-wise crate statements.
- **Submodules & Screens**:
  1. **Crate Manager**: `/crates` (`CrateManagementPage`)
  2. **Crate Reports**: `/crates/reports` (`CrateReportsPage`)
  3. **Crate Statement PDF**: `/crates/statement/{party}/pdf` (`CrateStatementPdfController`)
- **Services**: `CrateService`
- **Database Tables**: `crate_types`, `crate_stocks`, `crate_transactions`, `crate_charge_rules`, `challan_crate_entries`, `sale_crate_issues`
- **Permissions**: `crates.view`, `crates.create`, `crates.update`, `crates.print`, `crates.manage`, `crate_transactions.*`
- **Status**: **Implemented**

---

## 10. Accounts & Finance (`accounts`)
- **Purpose**: Full double-entry accounting, Chart of Accounts, Cash/Bank/Journal/Contra vouchers, Day/Cash/Bank Books, Financial Statements, Cheque & Bank Reconciliation, Supplier Advances/Loans, Day Close, and Year-End Closing.
- **Submodules & Screens**:
  1. **Accounts Hub**: `/modules/accounts` (`ModulePlaceholderController`)
  2. **Voucher Entry**: `/accounts/vouchers` (`VoucherEntryPage`)
  3. **Chart of Accounts & Groups**: `/accounts/accounts`, `/accounts/account-groups` (`SimpleMasterPage`)
  4. **Party & Account Ledger**: `/accounts/ledger` (`AccountLedgerReportPage`)
  5. **Day / Cash / Bank Book**: `/accounts/day-book` (`DayBookReportPage`)
  6. **Financial Statements**: `/accounts/statements` (`FinancialStatementsPage`) — Trial Balance, Profit & Loss, Balance Sheet
  7. **Cheques & Bank Reconciliation**: `/accounts/cheques-bank` (`ChequeAndBankPage`)
  8. **Supplier Finance (Advances & Loans)**: `/accounts/supplier-finance` (`SupplierFinancePage`)
  9. **Day Close**: `/accounts/day-close` (`DayClosePage`)
  10. **Year-End Closing**: `/accounts/year-end` (`YearEndClosingPage`)
- **Services**: `PostingService`, `AccountService`, `AccountingReportService`, `ChequeAndBankService`, `SupplierFinanceService`, `DayCloseService`, `YearEndClosingService`
- **Database Tables**: `account_groups`, `accounts`, `account_opening_balances`, `vouchers`, `voucher_lines`, `cheques`, `cheque_layouts`, `bank_statement_lines`, `day_closes`, `supplier_advances`, `supplier_loans`, `supplier_loan_repayments`, `ledger_placeholders`
- **Permissions**: `accounts.view`, `accounts.create`, `accounts.update`, `accounts.delete`, `accounts.manage`, `period.lock`
- **Status**: **Implemented**

---

## 11. Expenses (`expenses`)
- **Purpose**: Daily mandi/truck/godown expenses, recurring expense reminders (rent/electricity), and expense voucher posting.
- **Pages / Screens**: `/expenses` (`ExpenseManagerPage`)
- **Services**: `ExpenseService`, `PostingService`
- **Database Tables**: `expenses`, `expense_heads`, `recurring_expenses`
- **Permissions**: `expenses.view`, `expenses.create`, `expenses.manage`
- **Status**: **Implemented**

---

## 12. Reports, Compliance & Messaging (`reports`)
- **Submodules & Screens**:
  1. **Reports Centre**: `/reports` (`ReportCentrePage`) + `/reports/{key}/export/{format}` (`ReportExportController` — Excel/CSV/PDF/Print) + 3 report definitions (`DailySummaryReport`, `PartyOutstandingReport`, `StockValuationReport`).
  2. **GST, TDS, Mandi Fee & e-NAM Compliance**: `/compliance` (`GstAndMandiCompliancePage`) + `/tax/export/{gstr1,gstr3b,enam-csv,tally-xml,ca-pack}` (`ComplianceExportController`). Note: E-Invoice / E-Way Bill uses **`FakeGspClient`** (sandbox/mock).
  3. **Messaging & Notifications Centre**: `/messaging` (`MessagingCenterPage`) — Templates, Opt-outs, Bulk/Event messaging via `LogMessageProvider` (default), `WhatsAppBusinessCloudProvider`, or `SmsGatewayProvider`, queued via `SendMessageJob`.
- **Services**: `TaxService`, `TaxExportService`, `MessagingService`, `FakeGspClient`
- **Database Tables**: `report_preferences`, `einvoice_eway_logs`, `mandi_fee_entries`, `mandi_return_templates`, `tds_sections`, `tds_deductions`, `compliance_licences`, `message_templates`, `messages_log`, `message_optouts`
- **Permissions**: `reports.view`, `report_centre.view`, `gst_compliance.view`, `messaging.view`
- **Status**: **Implemented** (GSP E-Invoice/E-Way Bill is **Mock / Sandbox** via `FakeGspClient`; WhatsApp/SMS require env credentials, default driver is `log`).

---

## 13. Staff, Attendance, Payroll & Hamal Labour (`staff`)
- **Purpose**: Employee directory, daily attendance, staff advances, monthly payroll generation & payment posting, payslip PDF, Hamal/Labour per-crate work logs & weekly settlement, and salesman incentives.
- **Pages / Screens**: `/staff` (`StaffAndLabourPage`), `/payroll/{payroll}/payslip/pdf` (`PayslipPdfController`)
- **Services**: `PayrollAndLabourService`, `PostingService`
- **Database Tables**: `employees`, `employee_attendances`, `employee_advances`, `payroll_runs`, `labours`, `labour_work_logs`, `incentive_plans`
- **Permissions**: `staff.view`, `staff.manage`, `payroll_runs.*`
- **Status**: **Implemented**

---

## 14. Administration & Settings (`settings`)
- **Purpose**: System preferences, database backup/restore, inter-branch transfers, AI draft parser, product licensing, and all admin configuration screens.
- **Submodules & Screens**:
  1. **Settings Centre**: `/settings` (`SettingsCentrePage`) — Settings, Backup/Restore, Inter-Branch Transfer, AI Helper (`RuleBasedAiHelper`), Product Licence (`LicenceService`).
  2. **Company Profile**: `/settings/company` (`CompanyProfilePage`)
  3. **Branches**: `/settings/branches` (`BranchesPage`)
  4. **Financial Years**: `/settings/financial-years` (`FinancialYearsPage`)
  5. **Date Locks**: `/settings/date-locks` (`DateLocksPage`)
  6. **Number Series**: `/settings/number-series` (`NumberSeriesPage`)
  7. **Users**: `/settings/users` (`UsersPage`)
  8. **Roles & Permissions Matrix**: `/settings/roles` (`RolePermissionMatrixPage`)
  9. **Print Designer & Cheque Calibration**: `/settings/print-designer` (`PrintDesignerPage`)
  10. **Audit Logs**: `/settings/audit-logs` (`AuditLogsPage`)
  11. **Login Histories**: `/settings/login-histories` (`LoginHistoriesPage`)
- **Services**: `SettingService`, `BackupAndImportService`, `MultiBranchService`, `RuleBasedAiHelper`, `LicenceService`, `CompanyService`, `FinancialYearService`, `DateLockService`, `NumberSeriesService`, `RolePermissionService`
- **Database Tables**: `settings`, `company_settings`, `backup_logs`, `inter_branch_transfers`, `product_licences`, `companies`, `branches`, `financial_years`, `date_locks`, `number_series`, `users`, `roles`, `permissions`, `print_formats`, `cheque_layouts`, `activity_log`, `login_histories`
- **Permissions**: `settings.view`, `settings.manage`, `settings_centre.view`, `users.view`, `roles.view`, `audit_logs.view`, `login_histories.view`, etc.
- **Status**: **Implemented**

---

## 15. Mobile PWA Shell (`/pwa`) & REST API (`/api/v1`)
- **Purpose**: Offline-capable PWA shell (`/pwa` -> `resources/views/pwa/index.blade.php`) and Sanctum-authenticated REST API (`/api/v1/*`) for mobile/PWA sync and idempotent field operations.
- **Controllers**: `Api\V1\AuthController`, `Api\V1\SyncController`
- **Database Tables**: `personal_access_tokens`, `device_tokens`, `api_idempotency_keys`
- **Status**: **Partially Implemented** (Backend API & Sanctum tokens implemented; `AuthController::login` has an OTP stub `'123456'`; `/pwa` is a minimal shell view).
