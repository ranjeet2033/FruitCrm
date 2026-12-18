# Data Migration & Cut-Over Checklist (Old Software / Registers -> Mandi ERP)

## 1. Pre-Migration Preparation (T-3 Days)
- [ ] Export/list all **Items** (name, Hindi name, HSN, GST %, default pack/tare kg).
- [ ] Export/list all **Suppliers & Customers** (name, mobile, area, credit limit, opening balance Dr/Cr).
- [ ] Import via Admin -> **Parties / Items Excel Import** or `BackupAndImportService::importOpeningBalances()` in **Dry-Run** mode first; fix any flagged rows.

## 2. Cut-Over Day Plan (Evening After Closing Old Register)
- [ ] Close the day in the old software/register and print Trial Balance + Party Outstanding + Unsold Lot Stock + Crate Balances.
- [ ] Run `bash deploy/seed-production.sh` and complete the First-Run Setup Wizard.
- [ ] Import Opening Balances, Unsold Opening Lots, and Opening Crate Balances.
- [ ] Verify Trial Balance `Dr == Cr` and Opening Outstanding matches the old register to the paisa.

## 3. Parallel-Run Week Checklist (Days 1–7)
- [ ] Day 1–3: Enter live Challans, Sales, and Receipts in Mandi ERP; cross-check daily Cash Book & Sale Register totals against manual summary each evening.
- [ ] Day 4–7: Generate first Supplier Pattis and verify net payable, commission, and advances; run first daily backup check via `/health`.
