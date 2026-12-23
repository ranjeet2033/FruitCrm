# Step 22: Settings, Administration, Backup & Licensing QA Report

**Date:** 2026-12-24  
**Modules:** Settings Centre (`/settings`), Company Profile (`/settings/company`), Branches (`/settings/branches`), Financial Years (`/settings/financial-years`), Date Locks (`/settings/date-locks`), Number Series (`/settings/number-series`), Users (`/settings/users`), Roles & Permissions (`/settings/roles`), Print Designer (`/settings/print-designer`), Audit Logs (`/settings/audit-logs`), Login Histories (`/settings/login-histories`), Locale Switcher (`/locale/{locale}`), Backup & Restore (`BackupAndImportService`, `mandi:backup-run`), Product Licensing (`LicenceService`)  
**Status:** Verified via Pest Automated Tests & MySQL Inspection (Live Browser Clicking: `NOT TESTED` due to `429 RESOURCE_EXHAUSTED` on browser subagent)

---

## 1. Issues Found & Fixes Implemented

### Issue 1: Dotted Setting Keys Ignored by `SettingsCentrePage::saveSettings()`
- **File:** [SettingsCentrePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/SettingsCentrePage.php)
- **Root Cause:** `wire:model="settingsValues.{{ $def['key'] }}"` binds dotted keys (e.g. `ui.theme`, `security.session_timeout_minutes`) as nested arrays (`settingsValues['ui']['theme']`), while `mount()` and `saveSettings()` used flat array keys (`$this->settingsValues['ui.theme']`). Consequently, edits to dotted settings were ignored on save and reverted to defaults.
- **Fix:** Updated `mount()` to use `Arr::set($this->settingsValues, $def['key'], ...)` and `saveSettings()` to read via `Arr::get($this->settingsValues, $def['key'], $def['default'])`.

### Issue 2: Missing Write Authorization & Cross-Company IDOR on Settings & Admin Pages
- **Files:** [SettingsCentrePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/SettingsCentrePage.php), [BranchesPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Admin/BranchesPage.php), [FinancialYearsPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Admin/FinancialYearsPage.php), [NumberSeriesPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Admin/NumberSeriesPage.php), [PrintDesignerPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/PrintDesignerPage.php)
- **Root Cause:**
  - `SettingsCentrePage`, `BranchesPage`, `FinancialYearsPage`, `NumberSeriesPage`, and `PrintDesignerPage` only checked `*.view` permissions on `mount()`/`boot()` with no write-permission checks on mutating actions.
  - `SettingsCentrePage::saveInterBranchTransfer()` validated `exists:branches,id` and `exists:items,id` without `company_id` scoping.
- **Fix:**
  - Added `authorizeWrite()` checks on all mutating actions across all five pages.
  - Scoped `saveInterBranchTransfer()` validation rules with `Rule::exists(...)->where('company_id', $cid)`.

### Issue 3: Missing Backup Download & Unhandled Cloud Disk Errors
- **Files:** [BackupAndImportService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/BackupAndImportService.php), [SettingsCentrePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/SettingsCentrePage.php), [settings-centre.blade.php](file:///c:/xampp/htdocs/FruitCrm/resources/views/livewire/pages/settings-centre.blade.php)
- **Root Cause:**
  - `SettingsCentrePage` had no backup ZIP download action/button and ignored the configured `backup.remote_disk` setting.
  - `BackupAndImportService::createBackup()` called `Storage::disk($disk)->path()` directly, which fails for unconfigured cloud disks (`gdrive`, `ftp`, unconfigured `s3`).
- **Fix:**
  - Added `BackupAndImportService::isDiskConfigured()`, always creates the ZIP locally first, uploads to `$disk` only when configured, and logs `status = 'failed'` with `Configuration Required` when a remote disk is not configured.
  - Added `SettingsCentrePage::downloadBackup(int $logId)` (company-scoped) and a Download button in `settings-centre.blade.php`.

### Issue 4: `LicenceService::verifyLicence()` Did Not Enforce `max_devices`
- **File:** [LicenceService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/LicenceService.php)
- **Root Cause:** `verifyLicence()` checked `is_active`, `expires_at` + `grace_days`, and `max_users`, but omitted `max_devices`.
- **Fix:** Added `DeviceToken::where('company_id', $licence->company_id)->where('is_active', true)->count()` check returning `status => 'device_limit'` when exceeded.

---

## 2. Automated Test Verification

Ran `php vendor/bin/pest tests/Feature/SettingsBackupLicenceAuditTest.php tests/Feature/M26M27M28CompletionTest.php`:

- **Total:** `7 passed (61 assertions)` in `18.54s` (`0` failed, `0` skipped)
- **`Tests\Feature\SettingsBackupLicenceAuditTest`** (new regression suite):
  1. `settings centre saves preferences, creates and downloads local backup, and flags unconfigured cloud disks` — **PASS** (also runs `mandi:backup-run`)
  2. `licence verification enforces expiry, grace period, max_users, and max_devices` — **PASS**
  3. `settings and admin pages enforce write permissions, tenant isolation, and load cleanly for Owner` — **PASS** (verifies all 11 `/settings/*` routes return `200 OK` and `/locale/hi` switches session locale)
- **`Tests\Feature\M26M27M28CompletionTest`** (4 tests): **4 PASS** (isolated SQLite ZIP backup & restore with Trial Balance reconciliation, branch isolation, AI draft confirmation, licence activation).

---

## 3. MySQL & Cloud Storage Status

- **MySQL (`mandi_erp`)**: `Settings: 6`, `Backups: 0`, `Licences: 0`, `PrintFormats: 0`, `AuditLogs: 1544`, `LoginHistories: 97`.
- **Cloud Backup Storage (`s3`, `gdrive`, `ftp`)**: `Configuration Required` (only `local` and `public` disks are configured in `config/filesystems.php`; `s3` requires `AWS_*` env vars).
- **Live Browser Clicking**: `NOT TESTED` (browser subagent unavailable due to `429 RESOURCE_EXHAUSTED` quota limit).

---

## 4. Files Created / Modified

- [SettingsCentrePage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/SettingsCentrePage.php)
- [settings-centre.blade.php](file:///c:/xampp/htdocs/FruitCrm/resources/views/livewire/pages/settings-centre.blade.php)
- [BackupAndImportService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/BackupAndImportService.php)
- [LicenceService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/LicenceService.php)
- [BranchesPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Admin/BranchesPage.php)
- [FinancialYearsPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Admin/FinancialYearsPage.php)
- [NumberSeriesPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Admin/NumberSeriesPage.php)
- [PrintDesignerPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/PrintDesignerPage.php)
- [SettingsBackupLicenceAuditTest.php](file:///c:/xampp/htdocs/FruitCrm/tests/Feature/SettingsBackupLicenceAuditTest.php)
- [STEP_22_SETTINGS_BACKUP.md](file:///c:/xampp/htdocs/FruitCrm/docs/qa/STEP_22_SETTINGS_BACKUP.md)
