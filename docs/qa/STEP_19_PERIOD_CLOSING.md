# Step 19: Day Close & Financial Year Closing QA Report

**Date:** 2026-12-24  
**Module:** Day Close, Date Locks & Financial Year Closing (`/accounts/day-close`, `/settings/date-locks`, `/accounts/year-end`)  
**Status:** Verified via Pest Automated Tests & MySQL Inspection (Live Browser Clicking: `NOT TESTED` due to `429 RESOURCE_EXHAUSTED` on browser subagent)

---

## 1. Scope Audited

- **Day Close & Cash Denomination Reconciliation:** `App\Services\DayCloseService`, `App\Livewire\Pages\DayClosePage`
- **Date Locking & Authorized Reopening:** `App\Services\DateLockService`, `App\Livewire\Admin\DateLocksPage`
- **Financial Year Closing & Opening Balance Carry-Forward:** `App\Services\YearEndClosingService`, `App\Livewire\Pages\YearEndClosingPage`
- **Period Lock Enforcement:** `DateLockService::assertDateUnlocked()` across voucher/transaction posting and `YearEndClosingService::closeAndCarryForward()`

---

## 2. Issues Found & Fixes Implemented

### Issue 1: Negative Cash Denomination Counts Silently Clamped
- **File:** [DayCloseService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/DayCloseService.php)
- **Root Cause:** `DayCloseService::closeDay()` used `max(0, (int) $count)` when tallying physical cash denominations, silently turning negative denomination inputs into `0` instead of rejecting invalid input. Also, the cash account lookup lacked an explicit `company_id` scope.
- **Fix:**
  - Added validation in `closeDay()` throwing `Illuminate\Validation\ValidationException` if any denomination count `(int) $count < 0`.
  - Scoped `$cashAccountId` lookup to `company_id = $resolvedCompanyId` and `is_cash = true`.

### Issue 2: Non-Atomic Financial Year Closing Check
- **File:** [YearEndClosingService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/YearEndClosingService.php)
- **Root Cause:** `YearEndClosingService::closeAndCarryForward()` checked `$closingYear->is_locked || $closingYear->is_closed` before entering `$this->transaction(...)` without a row-level lock, leaving a window for concurrent double-closing and duplicate next-FY creation.
- **Fix:** Moved the `is_locked || is_closed` check inside `$this->transaction(...)` after acquiring `FinancialYear::withoutGlobalScope('company')->lockForUpdate()->findOrFail($closingYear->id)`.

### Issue 3: Missing Write Authorization on DateLocksPage Actions
- **File:** [DateLocksPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Admin/DateLocksPage.php)
- **Root Cause:** `DateLocksPage::mount()` allowed view-level permissions (`date_locks.view`, `settings.view`), while `save()` and `toggleLock()` had no write-permission check.
- **Fix:** Added `authorizeWrite()` check (`Super Admin`, `Owner`, `period.lock`, `date_locks.manage`, `settings.manage`) on both `save()` and `toggleLock()`.

---

## 3. Automated Test Verification

Ran `php vendor/bin/pest tests/Feature/PeriodClosingAuditTest.php tests/Feature/M12AccountsTest.php`:

- **Total:** `9 passed (95 assertions)` in `29.06s` (`0` failed, `0` skipped)
- **`Tests\Feature\PeriodClosingAuditTest`** (new regression suite):
  1. `day close counts denominations, computes cash difference, locks date, blocks entries, and allows authorized unlock` — **PASS** (verifies denomination sum, `-50.00` cash difference, date lock creation, locked-date entry rejection, and Owner unlock via `DateLocksPage`).
  2. `year end closing carries forward balanced opening balances, prevents duplicate closing, and blocks closed FY postings` — **PASS** (verifies opening balance carry-forward without duplicates, balanced `7000.00` Trial Balance in the new FY, and rejection of re-closing or posting to the closed FY).
- **`Tests\Feature\M12AccountsTest`** (7 existing accounting & closing tests): **7 PASS** (including year-end closing P&L transfer and day close screen loading).

---

## 4. MySQL Database Verification

Checked live MySQL database (`mandi_erp`) via `php artisan tinker`:
- `DayCloses: 0`
- `DateLocks: 0`
- `FYs: 2`
- `OpenBals: 63`

---

## 5. Browser Testing Status

- **Live Browser Clicking (`browser` subagent):** `NOT TESTED` (unavailable due to `429 RESOURCE_EXHAUSTED` quota limit encountered earlier in QA). Livewire component behaviour (`DayClosePage`, `DateLocksPage`, `YearEndClosingPage`) was verified through Pest feature tests.

---

## 6. Files Created / Modified

- [DayCloseService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/DayCloseService.php)
- [YearEndClosingService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/YearEndClosingService.php)
- [DateLocksPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Admin/DateLocksPage.php)
- [PeriodClosingAuditTest.php](file:///c:/xampp/htdocs/FruitCrm/tests/Feature/PeriodClosingAuditTest.php)
- [STEP_19_PERIOD_CLOSING.md](file:///c:/xampp/htdocs/FruitCrm/docs/qa/STEP_19_PERIOD_CLOSING.md)
