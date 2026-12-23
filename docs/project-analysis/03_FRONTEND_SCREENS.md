# 03 — Frontend Screens & UI Analysis

## 1. Layout & Design System

- **Primary Layout**: `resources/views/layouts/app.blade.php`
  - **Sidebar**: `resources/views/layouts/partials/sidebar.blade.php` — Dark slate (`bg-slate-900`) collapsible drawer on mobile/tablet (`lg:sticky lg:top-0`), grouped by `ModuleKey::grouped()` (`overview`, `masters`, `trading`, `inventory`, `finance`, `administration`) and filtered by `$user->can($module->permission())` plus per-submenu `'perm'` filtering.
  - **Top Bar**: `app/Livewire/Layout/TopBar.php` + `resources/views/livewire/layout/top-bar.blade.php` — Mobile hamburger toggle, Global Search (`Ctrl+K` for parties/bills), Financial Year switcher, Branch switcher (also mirrored inside the User Menu dropdown for mobile/tablet screens), Help (`?`), `EN / हिं` language toggle, Theme (`Light / Dark`), Font Size (`A / A+ / A++`), High Contrast mode, and Logout.
  - **Design Tokens (`resources/css/app.css`)**:
    - Tailwind CSS v4 (`@import 'tailwindcss';`) with `@fontsource/noto-sans` and `@fontsource/noto-sans-devanagari`.
    - Base font `15px` (adjustable to `17px` / `19px`), tabular numbers (`.tabular-nums`), global clean form element styling (consistent border, padding, custom `<select>` chevron, dark mode support), and `@media (max-width: 640px)` touch targets (`min-height: 44px; font-size: 16px`).
  - **Global Interactive Helpers**:
    - `<x-mandi.toast />` listening to `mandi-toast` Livewire events.
    - `<x-mandi.confirm-modal />` + Livewire `wire:confirm`.
    - Global Keyboard Shortcuts Modal (`?` key): `Enter` Next Field, `F2` Save & Print, `F3` New, `F4` Search Party, `F5` Hold Bill, `Ctrl+K` Global Search.
    - Reusable Blade UI components (`resources/views/components/mandi/`): `edit-btn`, `status-btn`, `toast`, `confirm-modal`, etc.

---

## 2. Complete Screen Inventory

### Auth, Onboarding & Utility Screens
| Screen | Route / URL | View / Component | Notes |
| :--- | :--- | :--- | :--- |
| Staff Login | `GET /login` | `resources/views/auth/login.blade.php` | Split-screen CRM layout with hero image (`public/images/mandi-auth-hero.jpg`), password eye toggle, no email prefill, no demo creds. |
| First-Run Setup | `GET /setup` | `resources/views/setup/wizard.blade.php` | 3-step onboarding (Company, Branch & FY, Owner). Redirects to `/login` or `/dashboard` once setup is done. |
| Force Password Change | `GET /password/force-change` | `resources/views/auth/force-password-change.blade.php` | Enforced by `EnsurePasswordChanged` middleware when `must_change_password = true`. |
| Party OTP Portal | `GET /portal/login` | `resources/views/portal/login.blade.php` | Optional external supplier/customer OTP login (unlinked from staff login). |
| PWA Shell | `GET /pwa` | `resources/views/pwa/index.blade.php` | Standalone mobile PWA view. |
| Help & Changelog | `/help`, `/changelog` | `resources/views/help.blade.php`, `changelog.blade.php` | Static user guides and release notes. |
| Module Directory | `/modules/{module}` | `ModulePlaceholderController@show` -> `modules/placeholder.blade.php` | Hub cards for module sub-links (e.g., `/modules/masters`, `/modules/accounts`). |

### Core Operational & Admin Livewire Screens
| Group | Screen | URL | Livewire Component | Blade View |
| :--- | :--- | :--- | :--- | :--- |
| **Overview** | Dashboard | `/dashboard` | `Dashboard\DashboardPage` | `livewire/dashboard/dashboard-page.blade.php` |
| **Masters** | Parties | `/masters/parties` | `Masters\PartiesPage` | `livewire/masters/parties-page.blade.php` |
| | Items | `/masters/items` | `Masters\ItemsPage` | `livewire/masters/items-page.blade.php` |
| | Vehicles | `/masters/vehicles` | `Masters\VehiclesPage` | `livewire/masters/vehicles-page.blade.php` |
| | Salesmen | `/masters/salesmen` | `Masters\SalesmenPage` | `livewire/masters/salesmen-page.blade.php` |
| | Charge Masters | `/masters/charge-masters` | `Masters\ChargeMastersPage` | `livewire/masters/charge-masters-page.blade.php` |
| | Rate Lists | `/masters/rate-lists` | `Masters\RateListsPage` | `livewire/masters/rate-lists-page.blade.php` |
| | Simple Masters (15 types) | `/masters/{type}` & `/accounts/{type}` | `Masters\SimpleMasterPage` | `livewire/masters/simple-master-page.blade.php` |
| | Excel Import Wizard | `/masters/import` | `Pages\MasterImportPage` | `livewire/pages/master-import.blade.php` |
| **Inward** | New / Edit Challan | `/inward/challans/create` | `Inward\ChallanEntry` | `livewire/inward/challan-entry.blade.php` |
| | Challan Register | `/inward/challans` | `Inward\ChallanRegister` | `livewire/inward/challan-register.blade.php` |
| **Sales** | Quick Sale (POS) | `/sales/pos` | `Sales\QuickSaleEntry` | `livewire/sales/quick-sale-entry.blade.php` |
| | Day Sale Register | `/sales` | `Sales\SaleRegister` | `livewire/sales/sale-register.blade.php` |
| | Retail POS | `/pos` | `Pos\RetailPosPage` | `livewire/pos/retail-pos-page.blade.php` |
| | Retail Shop & Rates | `/retail/manage` | `Pages\RetailManagementPage` | `livewire/pages/retail-management.blade.php` |
| | Customer Billing | `/billing` | `Pages\CustomerBillingPage` | `livewire/pages/customer-billing.blade.php` |
| **Patti** | Patti Manager | `/patti` | `Pages\PattiManagerPage` | `livewire/pages/patti-manager.blade.php` |
| | Adjustment Rules | `/patti/adjustments` | `Pages\AdjustmentRulesPage` | `livewire/pages/adjustment-rules.blade.php` |
| | Vehicle Profit Report | `/patti/vehicle-profit` | `Pages\VehicleProfitReportPage` | `livewire/pages/vehicle-profit-report.blade.php` |
| **Collection** | Fast Receipt | `/collection/receipt` | `Collection\FastReceiptPage` | `livewire/collection/fast-receipt-page.blade.php` |
| | Ugrahi Dashboard | `/collection/dashboard` | `Pages\UgrahiDashboardPage` | `livewire/pages/ugrahi-dashboard.blade.php` |
| | Agent Mobile View | `/collection/agent` | `Collection\CollectionAgentMobilePage` | `livewire/collection/collection-agent-mobile-page.blade.php` |
| **Stock** | Lot Management | `/stock/lots` | `Pages\LotManagementPage` | `livewire/pages/lot-management.blade.php` |
| | Stock Transfers | `/stock/transfers` | `Pages\StockTransferPage` | `livewire/pages/stock-transfer.blade.php` |
| | Stock Adjustments | `/stock/adjustments` | `Pages\StockAdjustmentPage` | `livewire/pages/stock-adjustment.blade.php` |
| | Stock Reports | `/stock/reports` | `Pages\StockReportsPage` | `livewire/pages/stock-reports.blade.php` |
| **Crates** | Crate Management | `/crates` | `Pages\CrateManagementPage` | `livewire/pages/crate-management.blade.php` |
| | Crate Reports | `/crates/reports` | `Pages\CrateReportsPage` | `livewire/pages/crate-reports.blade.php` |
| **Accounts** | Voucher Entry | `/accounts/vouchers` | `Pages\VoucherEntryPage` | `livewire/pages/voucher-entry.blade.php` |
| | Account Ledger | `/accounts/ledger` | `Pages\AccountLedgerReportPage` | `livewire/pages/account-ledger-report.blade.php` |
| | Day/Cash/Bank Book | `/accounts/day-book` | `Pages\DayBookReportPage` | `livewire/pages/day-book-report.blade.php` |
| | Financial Statements | `/accounts/statements` | `Pages\FinancialStatementsPage` | `livewire/pages/financial-statements.blade.php` |
| | Cheques & Bank | `/accounts/cheques-bank` | `Pages\ChequeAndBankPage` | `livewire/pages/cheque-and-bank.blade.php` |
| | Supplier Finance | `/accounts/supplier-finance` | `Pages\SupplierFinancePage` | `livewire/pages/supplier-finance.blade.php` |
| | Day Close | `/accounts/day-close` | `Pages\DayClosePage` | `livewire/pages/day-close.blade.php` |
| | Year-End Closing | `/accounts/year-end` | `Pages\YearEndClosingPage` | `livewire/pages/year-end-closing.blade.php` |
| **Expenses** | Expense Manager | `/expenses` | `Pages\ExpenseManagerPage` | `livewire/pages/expense-manager.blade.php` |
| **Reports** | Reports Centre | `/reports` | `Pages\ReportCentrePage` | `livewire/pages/report-centre.blade.php` |
| | GST & Compliance | `/compliance` | `Pages\GstAndMandiCompliancePage` | `livewire/pages/gst-and-mandi-compliance.blade.php` |
| | Messaging Centre | `/messaging` | `Pages\MessagingCenterPage` | `livewire/pages/messaging-center.blade.php` |
| **Staff** | Staff & Labour | `/staff` | `Pages\StaffAndLabourPage` | `livewire/pages/staff-and-labour.blade.php` |
| **Settings** | Settings Centre | `/settings` | `Pages\SettingsCentrePage` | `livewire/pages/settings-centre.blade.php` |
| | Company Profile | `/settings/company` | `Pages\CompanyProfilePage` | `livewire/pages/company-profile.blade.php` |
| | Branches | `/settings/branches` | `Admin\BranchesPage` | `livewire/admin/branches-page.blade.php` |
| | Financial Years | `/settings/financial-years` | `Admin\FinancialYearsPage` | `livewire/admin/financial-years-page.blade.php` |
| | Date Locks | `/settings/date-locks` | `Admin\DateLocksPage` | `livewire/admin/date-locks-page.blade.php` |
| | Number Series | `/settings/number-series` | `Admin\NumberSeriesPage` | `livewire/admin/number-series-page.blade.php` |
| | Users | `/settings/users` | `Admin\UsersPage` | `livewire/admin/users-page.blade.php` |
| | Roles Matrix | `/settings/roles` | `Pages\RolePermissionMatrixPage` | `livewire/pages/role-permission-matrix.blade.php` |
| | Print Designer | `/settings/print-designer` | `Pages\PrintDesignerPage` | `livewire/pages/print-designer.blade.php` |
| | Audit Logs | `/settings/audit-logs` | `Admin\AuditLogsPage` | `livewire/admin/audit-logs-page.blade.php` |
| | Login Histories | `/settings/login-histories` | `Admin\LoginHistoriesPage` | `livewire/admin/login-histories-page.blade.php` |

---

## 3. UI/UX & Known Frontend Caveats

1. **Legacy `/admin` Link in User Menu (`top-bar.blade.php:184`)**:
   - `@can('admin.access')` renders `<a href="/admin">` in the user dropdown, even though Filament (`/admin`) was removed from `routes/web.php` (returns `404` if clicked).
2. **Public `/register` & Portal**:
   - `/register` routes are commented out in `routes/web.php` and the link is commented out in `login.blade.php`.
   - `/portal/login` routes remain active in `routes/web.php` even though unlinked from `login.blade.php`.
3. **Print / PDF Templates**:
   - Dedicated Blade print templates exist under `resources/views/billing/`, `crates/`, `inward/`, `patti/`, `payroll/`, `pos/`, `reports/`, `sales/` supporting `80mm`, `A5`, `A4`, and `PDF`.
4. **Loading, Empty & Error States**:
   - Livewire screens use `@forelse` empty states, `wire:loading.attr="disabled"` on action buttons, `wire:confirm` on destructive/financial actions, and `@if ($errors->any())` + `mandi-toast` notifications.
