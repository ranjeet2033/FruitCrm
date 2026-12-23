# 09 — SaaS & Multi-Tenancy Architecture

## Overview
FruitCRM / Mandi ERP is architected as a **single-database, row-isolated multi-tenant** Laravel application (`company_id` + `branch_id` + `financial_year_id`), **not** a full commercial SaaS billing/provisioning platform. It is built for single-business or multi-branch deployments with offline/product licensing support.

---

## SaaS & Multi-Tenancy Capabilities Matrix

| Capability | Status | Actual Codebase Evidence |
| :--- | :---: | :--- |
| **Tenant Data Isolation (`company_id`)** | **Implemented** | `App\Traits\BelongsToCompany` adds a global scope filtering by `TenantContext::companyId()` and auto-populates `company_id` on `creating`. `SetApiTenantContextMiddleware` sets context on API requests. |
| **Branch Scoping (`branch_id`)** | **Implemented** | `App\Traits\BelongsToBranch`, `BranchesPage` (`/settings/branches`), `MultiBranchService` (`inter_branch_transfers`), `TopBar` branch switcher. |
| **Financial Year Scoping** | **Implemented** | `App\Traits\BelongsToFinancialYear`, `FinancialYearsPage` (`/settings/financial-years`), `TopBar` FY switcher. |
| **Organization / Company Profile** | **Implemented** | `CompanyProfilePage` (`/settings/company`), `CompanyService`, logo & signature uploads, GSTIN/PAN/Mandi licence fields. |
| **Organization Settings** | **Implemented** | `SettingsCentrePage` (`/settings`), `App\Support\Setting`, `settings` & `company_settings` tables. |
| **Tenant Onboarding (First-Run)** | **Implemented (Single-Tenant)** | `SetupWizardController` (`/setup`) creates the first Company, Branch, FY, and Owner. Once `User::count() > 0`, `/setup` redirects to `/login`. |
| **Product Licensing (Offline Token)** | **Implemented (Basic)** | `LicenceService` + `product_licences` table + `SettingsCentrePage` Licence tab (`licence_key`, `max_users`, `max_devices`, `expires_at`, `offline_token`). |
| **Super Admin Cross-Tenant Panel** | **Not Implemented** | `Super Admin` role exists in `RolePermissionSeeder` and `Gate::before()`, but there is no cross-tenant SaaS management dashboard (creating/suspending multiple tenant companies from UI). |
| **Subscription Plans & SaaS Billing** | **Not Implemented** | No `plans`, `subscriptions`, `invoices` (SaaS), Stripe/Razorpay billing webhooks, or trial management tables exist. |
| **Automated Usage Limits Enforcement** | **Partially Implemented / Unverified** | `max_users` and `max_devices` are stored in `product_licences`, but `UsersPage::save()` and `AuthController::login()` do not block creation above `max_users` / `max_devices` unless checked separately. |
| **White-Labeling** | **Partially Implemented** | Company logo, signature, bilingual names (`name`, `name_hi`), and `PrintDesignerPage` headers/footers are supported; custom domains/subdomains and per-tenant CSS branding are not implemented. |

---

## Multi-Tenancy Isolation Risks Observed
1. **`activity_log` Table**: Spatie's `activity_log` table has no `company_id` column; `AuditLogsPage` queries `Activity::query()` globally without tenant filtering.
2. **Portal OTP Lookup (`PortalController::requestOtp`)**: Queries `Party::withoutGlobalScope('company')->where('mobile', $data['mobile'])->first()`, which assumes mobile numbers are unique across companies if multi-tenant.
3. **API Login (`AuthController::login`)**: Queries `User::where('mobile', ...)->orWhere('email', ...)->first()` globally.
