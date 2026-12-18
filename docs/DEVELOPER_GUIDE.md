# Mandi ERP — Developer Guide

- **Architecture**: Thin controllers/Livewire/Filament resources; all business rules in `app/Services/*` extending `BaseService`.
- **Precision & Concurrency**: Use `bcmath` (`decimal(14,2)` money, `decimal(12,3)` weights, `decimal(12,2)` rates), `DB::transaction`, and `lockForUpdate()` on lot/number-series operations.
- **Multi-Tenancy**: Business models use `BelongsToCompany` and `HasAuditFields`.
- **Testing**: Run `php -d extension=intl vendor/bin/pest` (92 tests, 930 assertions).
