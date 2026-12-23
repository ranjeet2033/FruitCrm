# Step 28: Performance Testing & Optimization Report

**Date:** 2026-12-24  
**Environment:** Isolated MySQL QA Database (`mandi_erp_qa` with 30-day simulated dataset: 100 challans, 501 wholesale sales, 500 retail sales, 50 pattis, 300 receipts)  
**Status:** Verified via Query/Latency Benchmarks & Pest Regression Tests (Live Browser Clicking: `NOT TESTED` due to `429 RESOURCE_EXHAUSTED` on browser subagent)

---

## 1. Benchmark Results (Before vs. After Optimization)

Measured via `DB::enableQueryLog()` and `microtime(true)` on `mandi_erp_qa`:

| Component / Report | Before | After | Improvement |
|---|---|---|---|
| `DashboardPage` | `117.27 ms` / `32 queries` | `91.54 ms` / `24 queries` | **`-25.73 ms` (`-21.9%`), `-8 queries` (`-25%`)** |
| `QuickSaleEntry` | `64.53 ms` / `10 queries` | `43.56 ms` / `10 queries` | `10` queries (warm cache) |
| `RetailPosPage` | `35.47 ms` / `8 queries` | `28.40 ms` / `8 queries` | `8` queries |
| `ReportCentrePage` | `54.90 ms` / `9 queries` | `48.86 ms` / `9 queries` | `9` queries |
| `PattiManagerPage` | `48.03 ms` / `11 queries` | `48.38 ms` / `11 queries` | `11` queries |
| `CustomerBillingPage` | `26.70 ms` / `3 queries` | `18.22 ms` / `3 queries` | `3` queries |
| `Report:customer_ageing` | `30.32 ms` / `2 queries` | `25.27 ms` / `2 queries` | `2` queries |
| `Report:accounts_trial_balance` | `71.20 ms` / `2 queries` | `68.24 ms` / `2 queries` | `2` queries |

- **Peak PHP Memory Usage:** `48 MB`
- **Queue Health (`mandi_erp_qa`):** `FailedJobs = 0`, `PendingJobs = 0`
- **Application Log (`storage/logs/laravel.log`):** `1,457,902 bytes` (no runtime exceptions from the benchmark or test runs; tail entries were from earlier Tinker CLI syntax check).

---

## 2. Optimizations Implemented

### `DashboardPage::render()` Query Consolidation
- **File:** [DashboardPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Dashboard/DashboardPage.php)
- **Bottleneck:** Executed separate `sum()` + `count()` queries for inward challans and active sales, separate queries for open lots vs. ageing lots, and redundant `exists()` queries for the onboarding checklist even when entity counts/recent lists were already fetched.
- **Fix:**
  - Combined `Challan` count + weight sum into a single `selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_net_weight), 0) as kg')` query.
  - Combined `Sale` count + total sum into a single `selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as amt')` query.
  - Combined open lots count + ageing lots count into a single `Lot` query using conditional `SUM(CASE WHEN DATE(lot_date) <= ? THEN 1 ELSE 0 END)`.
  - Reused `$totalItems`, `$totalParties`, `$recentChallans`, `$recentSales`, and `$todayReceiptsRs` to short-circuit redundant onboarding `exists()` checks.

---

## 3. Automated Regression Verification

Ran `php vendor/bin/pest tests/Feature/UiUxPolishTest.php tests/Feature/DashboardAuditTest.php`:
- **Result:** `5 passed (29 assertions)` in `7.57s` (`0` failed, `0` skipped).
- Confirmed all dashboard KPIs, onboarding checklist steps, date filters, role restrictions, and UI polish features remain intact after query optimization.

---

## 4. Browser Verification Status

- **Live Browser Clicking:** `NOT TESTED` (browser subagent unavailable due to `429 RESOURCE_EXHAUSTED` quota limit).

---

## 5. Files Created / Modified

- [DashboardPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Dashboard/DashboardPage.php)
- [STEP_28_PERFORMANCE.md](file:///c:/xampp/htdocs/FruitCrm/docs/qa/STEP_28_PERFORMANCE.md)
