# MANDI ERP - MASTER RULES (follow in every task)

PROJECT: Sabzi Mandi (Adhti/commission agent) + Fruit shop ERP in Laravel. Users are non-technical mandi owners, munims and accountants. UI must be simple, fast and Hindi/English bilingual.

STACK: Laravel (latest stable), PHP 8.3+, MySQL, Filament (admin panel, masters, reports), Livewire + Alpine.js + Tailwind (fast entry screens), spatie/laravel-permission, spatie/laravel-activitylog, maatwebsite/excel, barryvdh/laravel-dompdf, spatie/laravel-backup, Sanctum, Pest.

ARCHITECTURE RULES
1. Business logic lives in Service classes (app/Services): PostingService (accounting), StockService, SaleService, PattiService, CrateService, CollectionService, TaxService etc. Controllers, Livewire components and Filament resources must stay thin.
2. Every money/stock-changing operation runs inside DB::transaction. If any step fails, everything rolls back.
3. Money columns: decimal(14,2). Weight columns: decimal(12,3). Rates: decimal(12,2). Never use float.
4. Every business table has: company_id, branch_id (nullable where global), created_by, updated_by, timestamps, softDeletes. Use traits BelongsToCompany (global scope) and HasAuditFields.
5. Financial year and date lock: no entry can be created/edited/deleted on a locked date or in a closed financial year (enforced in services, not only UI).
6. Posted accounting vouchers are never hard deleted. Cancel = reversal voucher + status change. Everything is logged in activity log (old/new values, user, time).
7. Use PHP Enums for statuses and types. Use Form Requests / Filament validation. Use Policies + spatie permissions on every screen and action.
8. Never hardcode tax rates, commission %, mandi fee %, charges. They come from masters/settings tables.
9. Never edit old migrations that are already run; create new migrations.
10. Write Pest tests for every calculation (weights, commission, patti, adjustment, ageing, ledger balances, stock). Tests must pass before you finish.
11. Use eager loading, indexes on foreign keys and date columns, pagination everywhere (no unbounded queries).
12. All user-facing text uses translation files (lang/en, lang/hi). No hardcoded strings in views.

UI/UX RULES
- Large readable fonts (min 15px body), high contrast, big buttons, clear labels, simple words (Hindi + English).
- Keyboard first on entry screens: Enter moves to next field, F2 = save, F3 = new, F4 = search/select party, Esc = cancel, arrow keys in lists, auto-focus on first field, searchable dropdowns with instant search (party name, code, mobile).
- Show helpful info at point of entry (customer outstanding, credit limit, lot balance, last rate).
- Every list has search, filters, date range, export (Excel/PDF), print.
- Confirm dialogs for destructive actions, toast messages for success/error, friendly validation errors, empty-state hints.
- Responsive (works on tablet and mobile). Light theme default, optional dark mode.
- Dates dd-mm-yyyy. Indian number format (1,23,456.00). Show amounts in Rs.
- Dashboard cards and simple charts, no clutter. Max 2 clicks to reach any common task.

OUTPUT RULES FOR EVERY TASK
- First show a short plan. Then implement fully (migrations, models, services, UI, seeders, permissions, translations, tests).
- Run migrations, seeders and tests. Fix all failures.
- At the end give: (a) list of files created/changed, (b) how to manually test (step by step), (c) known limitations, (d) acceptance checklist with pass/fail.
- Do not skip features listed in the task. If something is unclear, make a sensible assumption, state it in the summary, and continue.
