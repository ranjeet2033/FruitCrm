# Step 27: 30-Day End-to-End Business Simulation & Reconciliation Report

**Date:** 2026-12-24  
**Environment:** Isolated MySQL QA Database (`mandi_erp_qa`) + Pest `Integrity5000TransactionsTest`  
**Status:** Passed (Full 30-Day Simulation & Mathematical Reconciliations Verified)

---

## 1. Synthetic Business Dataset Created (`mandi_erp_qa`)

Executed a full 30-day multi-module simulation (`131.15s`) in the isolated `mandi_erp_qa` MySQL database:

| Entity / Module | Simulated Volume | Notes |
|---|---|---|
| Companies | `2` | `QA Mandi Alpha` (`SGFC`), `QA Mandi Beta` (`QABETA`) |
| Branches | `5` | Multi-branch setup across both companies (`>= 2` branches each) |
| Suppliers | `50` | Auto-created Sundry Creditors ledgers |
| Customers | `100` | Auto-created Sundry Debtors ledgers |
| Fruit & Veg Items | `50` | Mix of GST-exempt and 5% taxable items |
| Vehicles | `20` | Used across inward challans |
| Employees | `10` | Attendance marked + monthly payroll generated |
| Inward Challans | `100` | Across 30 days with lot creation, freight, and supplier crates |
| Wholesale Sales | `501` | `500` active (cash & credit + crate issues) + `1` cancelled/reversed |
| Retail POS | `500` | Shift opened, 50 retail purchases, 500 retail sales, shift closed |
| Supplier Pattis | `50` | Drafted, approved, and finalised for all 50 eligible suppliers |
| Collection Receipts | `300` | Cash + Cheque receipts (`ref_no = CHQ-*`) |
| Crate Returns | `60` | Customer crate returns (`CrateTransactionType::RECEIVE`) |
| Stock Transfers | `5` | Store-to-store transfers (`StockTransferType::STORE_TO_STORE`) |
| Expenses | `10` | Cash expenses with auto-posted accounting vouchers |
| Payroll Runs | `10` | Monthly payroll generated across 10 employees |
| Supplier Advances | `1` | Cash advance to supplier |
| Day Close | `1` | Final day cash denomination count & date lock |

---

## 2. End-to-End Reconciliation Results (`mandi_erp_qa`)

- **Voucher Double-Entry Integrity:** `UnbalancedVouchers = 0` (`ABS(total_debit - total_credit) > 0.001` count = `0`).
- **Trial Balance Reconciliation:** `Total Debit = 2,050,375.00`, `Total Credit = 2,050,375.00`, **Difference = `0.00`**.
- **Stock Balance Reconciliation:** `SUM(lots.balance_weight) = 175,000.000 kg`, `SUM(stock_ledger.weight_in - weight_out) = 175,000.000 kg`, **Difference = `0.000 kg`**.
- **Cancellation & Reversal:** Cancelled wholesale sale (`SL-*`) generated reversal voucher and restored lot/ledger balances cleanly.

---

## 3. 5,000-Transaction Integrity Stress Test

Ran `php vendor/bin/pest tests/Feature/Integrity5000TransactionsTest.php`:
- **Result:** `1 passed (7 assertions)` in `75.19s` (`0` failed, `0` skipped)
- Verified 5,000 mixed transactions maintain exact Trial Balance, Stock Ledger, Party Ledger, and Crate Balance reconciliation.

---

## 4. Files Created

- [STEP_27_END_TO_END.md](file:///c:/xampp/htdocs/FruitCrm/docs/qa/STEP_27_END_TO_END.md)
