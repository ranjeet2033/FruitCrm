# 05 — Database Schema & ER Diagram (`mandi_erp`)

## 1. Database Overview

- **Live Database**: MySQL (`mandi_erp`), **124 tables**, **34 migration files** (all 34 migrations executed cleanly).
- **Test Database**: SQLite `:memory:` (`phpunit.xml`).
- **Standard Business Columns**: Business tables consistently include `company_id`, `branch_id`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at` (soft deletes), plus `decimal(14,2)` for money, `decimal(12,3)` for weights, and `decimal(12,2)` for rates.

---

## 2. Core Entity-Relationship Diagram (Mermaid)

```mermaid
erDiagram
    COMPANIES ||--o{ BRANCHES : has
    COMPANIES ||--o{ FINANCIAL_YEARS : has
    COMPANIES ||--o{ USERS : employs
    COMPANIES ||--o{ PARTIES : owns
    COMPANIES ||--o{ ITEMS : owns
    COMPANIES ||--o{ ACCOUNTS : owns

    CHALLANS ||--|{ CHALLAN_LINES : contains
    CHALLAN_LINES ||--|| LOTS : generates
    LOTS }o--|| ITEMS : tracks
    LOTS }o--|| PARTIES : supplied_by

    SALES ||--|{ SALE_LINES : contains
    SALES }o--|| PARTIES : billed_to
    SALE_LINES }o--|| LOTS : consumes
    SALE_LINES ||--o| SALE_LINE_SUPPLIER_VIEWS : adjusts

    PATTIS ||--|{ PATTI_LINES : settles
    PATTIS }o--|| PARTIES : settles_for
    PATTI_LINES }o--|| LOTS : references

    RECEIPTS }o--|| PARTIES : collects_from
    RECEIPTS ||--o{ RECEIPT_ALLOCATIONS : allocates
    RECEIPT_ALLOCATIONS }o--|| SALES : pays_against

    VOUCHERS ||--|{ VOUCHER_LINES : posts
    VOUCHER_LINES }o--|| ACCOUNTS : debits_credits
```

---

## 3. Complete Table Inventory (All 124 Tables)

### A. Multi-Tenancy, Auth, RBAC & System (19 tables)
| Table | Columns | Live Rows | Key Foreign Keys | Purpose |
| :--- | :---: | :---: | :--- | :--- |
| `companies` | 32 | 1 | `created_by`, `updated_by` | Tenant company profile, GSTIN, PAN, mandi licence, bank details, logo/signature |
| `branches` | 15 | 2 | `company_id`, `created_by`, `updated_by` | Multi-branch shop/mandi locations |
| `branch_user` | 5 | 0 | `branch_id`, `user_id` | User-to-branch pivot |
| `area_user` | 6 | 0 | `area_id`, `company_id`, `user_id` | Collection agent area assignment pivot |
| `financial_years` | 17 | 2 | `company_id`, `branch_id` | Financial years (`is_current`, `is_locked`, `is_closed`) |
| `date_locks` | 13 | 0 | `company_id`, `financial_year_id` | Backdated entry lock dates |
| `number_series` | 15 | 5 | `company_id`, `last_reset_fy_id` | Auto-numbering prefixes & yearly resets |
| `settings` | 13 | 6 | `company_id`, `branch_id` | Key-value JSON/text system settings |
| `company_settings` | 13 | 5 | `company_id`, `branch_id` | Company-level configuration flags |
| `users` | 23 | 3 | `company_id`, `branch_id`, `default_branch_id` | Staff user accounts |
| `sessions` | 6 | 2 | — | Database-backed sessions |
| `password_reset_tokens` | 3 | 0 | — | Password reset tokens |
| `roles` | 5 | 9 | — | Spatie RBAC roles |
| `permissions` | 5 | 678 | — | Spatie RBAC permissions |
| `model_has_roles` | 3 | 4 | `role_id` | User-to-role assignments |
| `model_has_permissions` | 3 | 0 | `permission_id` | Direct user permissions |
| `role_has_permissions` | 2 | 1722 | `permission_id`, `role_id` | Role-to-permission assignments |
| `activity_log` | 12 | 1407 | — | Spatie activity audit trail |
| `login_histories` | 17 | 81 | `company_id`, `user_id` | Sign-in/out/failure audit history |

### B. Masters (22 tables)
| Table | Columns | Live Rows | Key Foreign Keys | Purpose |
| :--- | :---: | :---: | :--- | :--- |
| `parties` | 44 | 91 | `company_id`, `area_id`, `default_salesman_id`, `merged_into_party_id` | Farmers, suppliers, customers, credit limits, commission % |
| `item_groups` | 11 | 5 | `company_id` | Produce categories |
| `items` | 27 | 56 | `company_id`, `group_id`, `base_unit_id` | Vegetables & fruits with HSN/GST |
| `item_grades` | 12 | 40 | `company_id`, `item_id` | Quality grades per item |
| `item_packings` | 14 | 25 | `company_id`, `item_id` | Packing types per item |
| `units` | 13 | 9 | `company_id` | Measurement units (kg, crate, box, etc.) |
| `routes` | 10 | 2 | `company_id` | Collection/delivery routes |
| `areas` | 12 | 5 | `company_id`, `route_id` | Geographic areas/markets |
| `salesmen` | 14 | 1 | `company_id`, `user_id` | Salesmen & brokers |
| `agencies` | 12 | 2 | `company_id` | Principals / agencies |
| `transporters` | 11 | 2 | `company_id` | Transport companies |
| `vehicles` | 16 | 4 | `company_id`, `transporter_id` | Trucks & transport vehicles |
| `labours` | 14 | 1 | `company_id` | Hamal / loaders (`rate_per_crate`) |
| `banks` | 14 | 1 | `company_id` | Company bank accounts |
| `cash_accounts` | 11 | 3 | `company_id` | Cash drawers / petty cash accounts |
| `stores` | 11 | 4 | `company_id` | Godowns, cold storage, retail shops |
| `charge_masters` | 16 | 8 | `company_id` | Commission, mandi fee, hammali rules |
| `rate_lists` | 11 | 2 | `company_id` | Named rate lists |
| `rate_list_items` | 11 | 4 | `company_id`, `rate_list_id`, `item_id` | Item rates in rate lists |
| `crate_types` | 13 | 3 | `company_id` | Crate definitions & deposit values |
| `expense_heads` | 11 | 3 | `company_id` | Expense categories |
| `income_heads` | 11 | 2 | `company_id` | Income categories |

### C. Inward, Stock, Crates & Sales (24 tables)
| Table | Columns | Live Rows | Key Foreign Keys | Purpose |
| :--- | :---: | :---: | :--- | :--- |
| `challans` | 26 | 30 | `company_id`, `financial_year_id`, `vehicle_id`, `transporter_id` | Inward arrival challans |
| `challan_lines` | 25 | 30 | `challan_id`, `supplier_id`, `item_id`, `grade_id`, `packing_id`, `store_id` | Challan line items |
| `challan_crate_entries` | 13 | 0 | `challan_id`, `supplier_id`, `crate_type_id` | Crates received with challan |
| `challan_photos` | 11 | 0 | `challan_id` | Uploaded challan photos |
| `lots` | 33 | 30 | `challan_id`, `challan_line_id`, `item_id`, `supplier_id`, `store_id` | Tracked inventory lots (`balance_weight`, `balance_qty`) |
| `stock_ledger` | 24 | 27 | `lot_id`, `item_id`, `store_id`, `reversed_of_id` | Immutable stock movement ledger |
| `stock_transfers` | 28 | 0 | `lot_id`, `item_id`, `from_store_id`, `to_store_id` | Godown-to-godown/shop transfers |
| `stock_adjustments` | 23 | 0 | `lot_id`, `item_id`, `store_id`, `approved_by` | Shrinkage/spoilage/physical adjustments |
| `sales` | 37 | 27 | `company_id`, `financial_year_id`, `customer_id`, `salesman_id`, `broker_id` | Wholesale & auction sales |
| `sale_lines` | 26 | 27 | `sale_id`, `lot_id`, `item_id`, `supplier_id`, `return_against_sale_id` | Sold line items |
| `sale_charges` | 11 | 0 | `sale_id`, `charge_id` | Extra charges applied on sales |
| `sale_payments` | 12 | 0 | `sale_id` | Immediate cash/UPI/card split on sales |
| `sale_crate_issues` | 11 | 0 | `sale_id`, `crate_type_id` | Crates issued with a sale |
| `sale_line_supplier_views` | 19 | 23 | `sale_line_id`, `weight_rule_id`, `rate_rule_id` | Supplier-facing adjusted weight/rate |
| `pos_counters` | 12 | 1 | `company_id`, `store_id` | Retail POS counters |
| `pos_shifts` | 16 | 0 | `counter_id`, `cashier_id` | Cashier shifts |
| `retail_daily_rates` | 13 | 0 | `company_id`, `item_id` | Daily retail rate board |
| `retail_purchases` | 18 | 0 | `supplier_id`, `store_id`, `voucher_id` | Retail shop purchases |
| `retail_purchase_lines` | 16 | 0 | `retail_purchase_id`, `item_id` | Retail purchase lines |
| `retail_sales` | 37 | 0 | `counter_id`, `shift_id`, `customer_id`, `store_id`, `voucher_id` | Retail POS bills |
| `retail_sale_lines` | 16 | 0 | `retail_sale_id`, `item_id` | Retail POS line items |
| `retail_stocks` | 13 | 0 | `store_id`, `item_id` | Retail shop stock |
| `retail_wastages` | 16 | 0 | `store_id`, `item_id` | Retail spoilage/wastage |
| `loyalty_accounts` | 10 | 0 | `company_id`, `party_id` | Retail customer loyalty points |

### D. Patti, Crates, Collection & Accounting (28 tables)
| Table | Columns | Live Rows | Key Foreign Keys | Purpose |
| :--- | :---: | :---: | :--- | :--- |
| `pattis` | 32 | 0 | `supplier_id`, `financial_year_id`, `parent_patti_id`, `approved_by` | Supplier Account Sale statements |
| `patti_lines` | 18 | 0 | `patti_id`, `lot_id`, `sale_line_id`, `item_id` | Settled lots in Patti |
| `patti_charges` | 16 | 0 | `patti_id`, `charge_id` | Commission, mandi fee, hammali, freight deductions |
| `patti_payments` | 15 | 0 | `patti_id`, `voucher_id` | Payments against Patti |
| `adjustment_rules` | 17 | 0 | `supplier_id`, `item_id` | Weight/rate adjustment rules |
| `crate_stocks` | 13 | 0 | `company_id`, `crate_type_id` | Own/godown crate stock |
| `crate_transactions` | 23 | 0 | `party_id`, `crate_type_id`, `financial_year_id` | Crate issue/return/damage ledger |
| `crate_charge_rules` | 14 | 0 | `crate_type_id` | Crate deposit/rent/penalty rules |
| `receipts` | 20 | 0 | `party_id`, `collected_by`, `voucher_id` | Customer collection receipts |
| `receipt_allocations` | 11 | 0 | `receipt_id`, `sale_id` | Receipt-to-bill FIFO/manual allocation |
| `collection_targets` | 11 | 0 | `agent_id` | Agent daily/monthly collection targets |
| `followups` | 15 | 0 | `party_id`, `user_id` | Customer payment follow-up logs |
| `ugrahi_schedules` | 12 | 0 | `party_id` | Scheduled recovery reminders |
| `bad_debt_write_offs` | 18 | 0 | `party_id`, `voucher_id`, `approved_by` | Bad debt write-off records |
| `account_groups` | 16 | 13 | `company_id`, `parent_id` | Accounting group hierarchy |
| `accounts` | 19 | 88 | `company_id`, `group_id`, `party_id` | Chart of Accounts |
| `account_opening_balances` | 12 | 58 | `account_id`, `financial_year_id` | Opening Dr/Cr per FY |
| `vouchers` | 23 | 27 | `company_id`, `financial_year_id`, `reversal_of_id`, `cancelled_by` | Double-entry voucher headers |
| `voucher_lines` | 18 | 54 | `voucher_id`, `account_id`, `party_id` | Debit/Credit voucher lines |
| `cheque_layouts` | 21 | 0 | `company_id`, `bank_id` | Cheque print coordinate calibration |
| `cheques` | 24 | 0 | `bank_id`, `party_id`, `receipt_id`, `voucher_id` | Issued/received cheques & status |
| `bank_statement_lines` | 17 | 0 | `bank_id`, `matched_voucher_id` | Bank reconciliation statement lines |
| `day_closes` | 18 | 0 | `cash_account_id`, `closed_by`, `financial_year_id` | Daily cash denomination & close lock |
| `supplier_advances` | 19 | 0 | `supplier_id`, `challan_id`, `voucher_id` | Farmer advances |
| `supplier_loans` | 22 | 0 | `supplier_id`, `voucher_id` | Farmer interest/EMI loans |
| `supplier_loan_repayments` | 15 | 0 | `loan_id`, `patti_id`, `voucher_id` | Loan recoveries via Patti/cash |
| `ledger_placeholders` | 15 | 32 | `party_id` | Legacy/placeholder ledger entries |
| `inter_branch_transfers` | 19 | 0 | `from_branch_id`, `to_branch_id`, `item_id`, `lot_id`, `voucher_id` | Inter-branch stock & settlement |

### E. Expenses, Payroll, Compliance, Messaging, API & Infra (31 tables)
| Table | Columns | Live Rows | Key Foreign Keys | Purpose |
| :--- | :---: | :---: | :--- | :--- |
| `expenses` | 23 | 0 | `expense_head_id`, `challan_id`, `vehicle_id`, `voucher_id`, `approved_by` | Expense vouchers |
| `recurring_expenses` | 16 | 0 | `expense_head_id` | Recurring expense schedules |
| `employees` | 18 | 0 | `company_id`, `user_id` | Staff payroll directory |
| `employee_attendances` | 12 | 0 | `employee_id` | Daily attendance |
| `employee_advances` | 15 | 0 | `employee_id`, `voucher_id` | Staff salary advances |
| `payroll_runs` | 23 | 0 | `employee_id`, `financial_year_id`, `voucher_id` | Monthly salary runs |
| `labour_work_logs` | 19 | 0 | `labour_id`, `challan_id`, `sale_id`, `settlement_voucher_id` | Hamal crate work & settlements |
| `incentive_plans` | 13 | 0 | `salesman_id`, `user_id` | Salesman commission/incentive rules |
| `einvoice_eway_logs` | 21 | 0 | `company_id` | E-Invoice / E-Way Bill logs |
| `mandi_fee_entries` | 19 | 17 | `party_id`, `item_id`, `voucher_id` | Mandi tax/fee register |
| `mandi_return_templates` | 11 | 0 | `company_id` | Mandi compliance return templates |
| `tds_sections` | 13 | 0 | `company_id` | TDS rate sections |
| `tds_deductions` | 19 | 0 | `party_id`, `tds_section_id`, `voucher_id` | TDS deduction entries |
| `compliance_licences` | 15 | 0 | `company_id` | Mandi/FSSAI/APMC licence expiry tracking |
| `message_templates` | 14 | 0 | `company_id` | WhatsApp/SMS templates |
| `messages_log` | 17 | 0 | `party_id`, `template_id` | Outbound message delivery logs |
| `message_optouts` | 11 | 0 | `party_id` | Party opt-out registry |
| `print_formats` | 20 | 0 | `company_id` | Bill/receipt print layout presets |
| `report_preferences` | 13 | 0 | `company_id`, `user_id` | Saved report filters/favourites |
| `backup_logs` | 10 | 0 | `company_id`, `created_by` | Backup ZIP history |
| `product_licences` | 14 | 0 | `company_id` | Offline/product licence keys |
| `portal_otps` | 9 | 0 | `company_id`, `party_id` | Party portal OTP records |
| `personal_access_tokens` | 10 | 0 | — | Sanctum API tokens |
| `device_tokens` | 12 | 0 | `company_id`, `user_id` | Registered PWA/mobile devices & push tokens |
| `api_idempotency_keys` | 9 | 0 | `company_id`, `user_id` | Replay protection for API POSTs |
| `migrations` | 3 | 34 | — | Laravel migration history |
| `cache` | 3 | 37 | — | Database cache store |
| `cache_locks` | 3 | 0 | — | Atomic cache locks |
| `jobs` | 7 | 0 | — | Database queue jobs |
| `job_batches` | 10 | 0 | — | Laravel job batches |
| `failed_jobs` | 7 | 0 | — | Failed queue jobs |

---

## 4. Data Integrity Observations
1. `activity_log` has no `company_id` column or foreign key (Spatie default schema); `AuditLogsPage` displays global activity logs across the installation.
2. Financial integrity relies on `PostingService` + `DB::transaction` + `DateLockService` + `FinancialYearService`; all major foreign keys are indexed.
