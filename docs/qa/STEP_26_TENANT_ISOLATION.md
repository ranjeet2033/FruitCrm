# Step 26: Multi-Tenancy & Data Isolation QA Report

**Date:** 2026-12-24  
**Scope:** Company, Branch & Financial Year Isolation across `BelongsToCompany`, `TenantContext`, `ContextService`, Livewire Pages (`RetailManagementPage`, `RetailPosPage`), API Auth (`AuthController`), Reports, Prints, Exports, Audit Logs & Login Histories  
**Status:** Verified via Automated Multi-Tenant Pest Suite (Live Browser Clicking: `NOT TESTED` due to `429 RESOURCE_EXHAUSTED` on browser subagent)

---

## 1. Issues Found & Fixes Implemented

### Issue 1: `AuthController::login()` Not Tenant-Aware for Duplicate Mobile Numbers Across Companies
- **File:** [AuthController.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Controllers/Api/V1/AuthController.php)
- **Root Cause:** `users.mobile` is non-unique across companies (`users_mobile_index`), allowing two companies to register users with the same mobile number. `AuthController::login()` called `User::where('mobile', ...)->first()`, always returning the first matching company's user and rejecting or mis-routing the second company's user.
- **Fix:** Added optional `company_code` parameter, iterated all matching active candidates checking `Hash::check()`, authenticated the unique matched user, and returned `422` if multiple active accounts share both the same mobile and password without `company_code`.

### Issue 2: `ContextService::switchBranch()` Allowed Branch-Restricted Users to Switch Branches
- **File:** [ContextService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/ContextService.php)
- **Root Cause:** `switchBranch()` scoped the branch lookup to `company_id`, but did not check whether a non-`Owner`/non-`Super Admin` user was restricted to `$user->branch_id`.
- **Fix:** Added a check rejecting branch switching (`ValidationException`) when `$user->branch_id` is set, the user is not `Super Admin`/`Owner`, and the target branch differs from `$user->branch_id`.

### Issue 3: Unscoped `withoutGlobalScope('company')` Lookups in Retail POS & Retail Management
- **Files:** [RetailManagementPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/RetailManagementPage.php), [RetailPosPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pos/RetailPosPage.php)
- **Root Cause:** `RetailManagementPage::markDelivery()` and `RetailPosPage` (`openShiftSummary`, `closeShift`, `addToCart`, `checkout`, `recallHeld`) queried `RetailSale`, `PosShift`, `Item`, and `PosCounter` with `withoutGlobalScope('company')` without filtering by `TenantContext::companyId()`.
- **Fix:** Added `->where('company_id', TenantContext::companyId())` to all 6 lookups.

---

## 2. Automated Test Verification

Ran `php vendor/bin/pest tests/Feature/TenantIsolationAuditTest.php`:

- **Total:** `2 passed (21 assertions)` in `9.06s` (`0` failed, `0` skipped)
- **Test 1 (`two companies and four branches are strictly isolated...`):**
  - Created 2 synthetic companies (`COMPA`, `COMPB`) and 4 branches (`COMPAB1`, `COMPAB2`, `COMPBB1`, `COMPBB2`) with full transaction graphs (masters, challans, lots, sales, receipts, pattis, payrolls, retail sales, login histories, activity logs).
  - Verified direct print/PDF URLs for Company B resources return `403`/`404` when accessed by Company A's Owner.
  - Verified `RetailManagementPage::markDelivery()` and `RetailPosPage::recallHeld()` reject Company B's `RetailSale`.
  - Verified `ContextController::switchBranch()` rejects Company B's branch for Company A's Owner and rejects `COMPAB2` for a branch-restricted user in `COMPAB1`.
  - Verified `admin_user_activity` report strictly isolates `activity_log` by `company_id`.
- **Test 2 (`duplicate mobile numbers across companies authenticate cleanly...`):**
  - Verified two users in `COMPA` and `COMPB` sharing mobile `9876543210` authenticate into their respective companies via unique password or `company_code`, and return `422` when ambiguous.

---

## 3. Browser Testing Status

- **Live Browser Clicking:** `NOT TESTED` (browser subagent unavailable due to `429 RESOURCE_EXHAUSTED` quota limit).

---

## 4. Files Created / Modified

- [AuthController.php](file:///c:/xampp/htdocs/FruitCrm/app/Http/Controllers/Api/V1/AuthController.php)
- [ContextService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/ContextService.php)
- [RetailManagementPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/RetailManagementPage.php)
- [RetailPosPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pos/RetailPosPage.php)
- [TenantIsolationAuditTest.php](file:///c:/xampp/htdocs/FruitCrm/tests/Feature/TenantIsolationAuditTest.php)
- [STEP_26_TENANT_ISOLATION.md](file:///c:/xampp/htdocs/FruitCrm/docs/qa/STEP_26_TENANT_ISOLATION.md)
