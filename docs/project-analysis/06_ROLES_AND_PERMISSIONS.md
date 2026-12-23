# 06 — User Roles & Permissions

## 1. RBAC Architecture

- **Engine**: `spatie/laravel-permission` (`^6.0`) with `web` guard.
- **Registry**: `app/Support/PermissionRegistry.php` defines:
  - **44 screen keys** (`ModuleKey` + admin/operational screens) × **7 actions** (`PermissionAction`: `view`, `create`, `update`, `delete`, `print`, `export`, `approve`).
  - **13 special permissions**: `admin.access`, `period.lock`, `masters.manage`, `inward.manage`, `sales.manage`, `patti.manage`, `collection.manage`, `stock.manage`, `crates.manage`, `accounts.manage`, `expenses.manage`, `staff.manage`, `settings.manage`.
  - **Total seeded permissions**: `678` rows in `permissions` table.
- **Super Admin / Owner Bypass (`AppServiceProvider::boot`)**:
  - `Gate::before()` grants `Super Admin` and `Owner` full access to abilities, **except** hard-delete (`delete` ability) on `MasterDataPolicy`, `VoucherPolicy`, or system-locked `AccountPolicy`/`AccountGroupPolicy` records (`is_system = true`).
- **Policies**: 28 Model Policies registered in `AppServiceProvider::boot()`.

---

## 2. Seeded User Roles (7 Primary Roles in `RolePermissionSeeder`)

| Role | Hierarchy Tier | Intended Scope |
| :--- | :--- | :--- |
| **Super Admin** | Tier 0 (Platform/System) | All 678 permissions; full system control. |
| **Owner** | Tier 1 (Business Owner) | All 678 permissions; full company control. |
| **Manager** | Tier 2 (Operations Head) | All trading, inventory, accounts, expenses, payroll, compliance, messaging, branches, FY, date locks, number series; read-only on `companies`, `settings`, `audit_logs`, `login_histories`; no `roles` or `users` edit. |
| **Accountant** | Tier 3 (Finance & Tax) | Full `patti`, `accounts`, `expenses`, `payroll_runs`, `reports`, `gst_compliance`, `mandi_fee_enam`; read/print/export on `masters`, `inward`, `sales`, `collection`, `financial_years`, `date_locks`, `audit_logs`, `settings`; plus `collection.approve`. |
| **Munim** | Tier 3 (Mandi Clerk) | View/create/update/print on `inward`, `sales`, `patti`, `collection`, `crates`; view/print on `dashboard`, `masters`, `stock`, `reports`. Blocked from `accounts`, `expenses`, `staff`, `settings`, `compliance`, `messaging`. |
| **Sale Operator** | Tier 4 (Auction/Billing) | Full `sales`, `reports`; view/create/update/print on `crates`; view-only on `dashboard`, `masters`, `stock`. |
| **Gate Operator** | Tier 4 (Gate/Weighbridge) | View/create/update/print on `inward`, `crates`; view-only on `dashboard`, `stock`. |
| **Collection Agent** | Tier 4 (Field Ugrahi) | View/create/update/print on `collection`; view/print on `masters`, `reports`; view-only on `dashboard`. |
| **Salesman** | Tier 4 (Field Sales) | View/create/print on `sales`, `collection`; view-only on `dashboard`, `masters`, `stock`. |

*(Note: `RolePermissionSeeder` defines 9 role keys: `Super Admin`, `Owner`, `Manager`, `Accountant`, `Sale Operator`, `Gate Operator`, `Collection Agent`, `Salesman`, `Munim` — matching the 9 rows in the `roles` table.)*

---

## 3. Module-Wise Role-Permission Matrix

| Module / Screen | Super Admin / Owner | Manager | Accountant | Munim | Sale Operator | Gate Operator | Collection Agent | Salesman |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Dashboard** (`dashboard.view`) | Full | Full | Full | View/Print | View | View | View | View |
| **Masters** (`masters.*`) | Full | Full | View/Print/Exp | View/Print | View | — | View/Print | View |
| **Inward / Challans** (`inward.*`) | Full | Full | View/Print/Exp | V/C/U/P | — | V/C/U/P | — | — |
| **Sales & Quick Sale** (`sales.*`) | Full | Full | View/Print/Exp | V/C/U/P | Full | — | — | V/C/P |
| **Retail POS** (`retail_pos.*`) | Full | Full | — | Allowed* | — | — | — | — |
| **Supplier Patti** (`patti.*`) | Full | Full | Full | V/C/U/P | — | — | — | — |
| **Collection / Ugrahi** (`collection.*`) | Full | Full | View/Approve | V/C/U/P | — | — | V/C/U/P | V/C/P |
| **Stock & Lots** (`stock.*`) | Full | Full | — | View/Print | View | View | — | View |
| **Crates** (`crates.*`) | Full | Full | — | V/C/U/P | V/C/U/P | V/C/U/P | — | — |
| **Accounts & Vouchers** (`accounts.*`) | Full | Full | Full | DayBook* | — | — | — | — |
| **Expenses** (`expenses.*`) | Full | Full | Full | — | — | — | — | — |
| **Reports Centre** (`reports.*`) | Full | Full | Full | View/Print | Full | — | View/Print | — |
| **GST & Compliance** (`gst_compliance.*`) | Full | Full | Full | — | — | — | — | — |
| **Messaging** (`messaging.*`) | Full | Full | — | — | — | — | — | — |
| **Staff & Payroll** (`staff.*`) | Full | Full | Payroll only | — | — | — | — | — |
| **Settings / Admin** (`settings.*`) | Full | Partial | View/Print/Exp | — | — | — | — | — |
| **Users & Roles** (`users.*`, `roles.*`) | Full | — | — | — | — | — | — | — |

*\*Notes from source inspection:*
- `RetailPosPage` allows `sales.view` / `sales.manage` in addition to `retail_pos.view`, so **Munim** can open `/pos`.
- `DayBookReportPage` allows `reports.view` in addition to `accounts.view`, so **Munim** can view `/accounts/day-book` read-only.

---

## 4. Authentication & Tenant Isolation Flow

1. **Web Auth**: Session-based via `LoginController@authenticate` -> regenerates session -> sets `TenantContext` (`company_id`, `branch_id`, `financial_year_id`), user locale, and `last_activity_at`.
2. **Auth Middleware Chain**: `auth` -> `session.timeout` (`EnforceSessionTimeout` checks `security.session_timeout_minutes` setting) -> `password.changed` (`EnsurePasswordChanged` forces redirect to `/password/force-change` if `must_change_password = true`).
3. **Tenant Isolation**:
   - `BelongsToCompany` global scope automatically filters queries by `TenantContext::companyId()`.
   - `BelongsToBranch` and `BelongsToFinancialYear` scope branch/FY records where applicable.
   - `SetApiTenantContextMiddleware` sets `TenantContext` from `$request->user()` on Sanctum API calls.
