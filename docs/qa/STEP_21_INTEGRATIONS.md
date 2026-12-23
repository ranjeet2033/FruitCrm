# Step 21: Messaging & External Integrations QA Report

**Date:** 2026-12-24  
**Modules:** Messaging Centre (`/messaging`), `MessagingService`, `SendMessageJob`, `RuleBasedAiHelper`, `PrintService::upiQrSvg()`, WebSerial Weighing Scale (`ChallanEntry`), Push Token Registration (`/api/v1/push/register`), Scheduled Jobs (`routes/console.php`)  
**Status:** Verified via Pest Automated Tests, Artisan Schedule Check & MySQL Inspection (Live Browser Clicking & Physical Hardware: `NOT TESTED`)

---

## 1. Integration Classification Matrix

| Integration / Feature | Status | Details & Requirements |
|---|---|---|
| **Messaging Queue & Opt-Out Engine** (`MessagingService`, `SendMessageJob`) | **Working (Built-in)** | Queues bilingual templates (`{party_name}`, `{mobile}`, `{amount}`, `{bill_no}`), skips opted-out parties (`all` or per-channel), rate-limited (`120/min`), retries 3x with `[10, 30, 60]`s backoff, supports `wa.me` deep links and `broadcastDailyRates()`. |
| **Scheduled Jobs** (`routes/console.php`) | **Working (Built-in)** | Verified via `php artisan schedule:list`: `mandi:daily-owner-summary` (`0 21 * * *`) and `mandi:backup-run` (`0 2 * * *`). |
| **Rule-Based AI & OCR Helper** (`RuleBasedAiHelper`) | **Working (Built-in)** | Regex-based `parseQuickEntryText()` and `parseChallanOrChequeOcr()` (gated by `ai.enabled` setting with `requires_confirmation: true`), `detectRateAnomalies()` (>40% deviation), `predictOverdueRisk()`. |
| **Static UPI QR Generation** (`PrintService::upiQrSvg`) | **Working (Built-in)** | Generates `upi://pay?pa=...` SVG QR on invoices/receipts when company `upi_id` is set. No automatic payment verification (`MANDI_UPI_GATEWAY_ENABLED=false`). |
| **Push Token Registration** (`/api/v1/push/register`) | **Working (Registration Only)** | Stores `push_token` in `device_tokens` via Sanctum API (`AuthController::registerPush`). |
| **Log Message Provider** (`LogMessageProvider`) | **Mock / Sandbox** | Default `MANDI_MESSAGING_DRIVER=log`; writes messages to Laravel log and returns synthetic `LOG-*` IDs. |
| **WhatsApp Business Cloud** (`WhatsAppBusinessCloudProvider`) | **Configuration Required** | Requires `MANDI_MESSAGING_DRIVER=whatsapp_cloud`, `MANDI_WA_PHONE_NUMBER_ID`, and `MANDI_WA_ACCESS_TOKEN` (Graph API v19.0). Tested with sandbox `Http::fake()`. |
| **SMS Gateway** (`SmsGatewayProvider`) | **Configuration Required** | Requires `MANDI_MESSAGING_DRIVER=sms_gateway`, `MANDI_SMS_ENDPOINT`, `MANDI_SMS_API_KEY`, and `MANDI_SMS_SENDER_ID`. |
| **WebSerial Weighing Scale** (`ChallanEntry`) | **Configuration Required / Hardware** | Disabled by default (`MANDI_WEBSERIAL_ENABLED=false`); requires physical serial scale + Chromium WebSerial permission. |
| **Email Channel** (`MessagingCenterPage`) | **Incomplete** | `email` option exists in UI, but `parties` table has no `email` column and `AppServiceProvider` has no SMTP/Mail `MessageProviderInterface` driver. |
| **Push Notification Delivery & Auto Patti/Payment Events** | **Incomplete** | `device_tokens` stores tokens, but no FCM/APNs sender is wired; Patti/Receipt notifications are manual (`wa.me` or Messaging Centre) rather than auto-dispatched. |

---

## 2. Issues Found & Fixes Implemented

### Issue 1: Cross-Company IDOR & Missing Write Authorization on `MessagingCenterPage`
- **Files:** [MessagingCenterPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/MessagingCenterPage.php), [MessagingService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/MessagingService.php)
- **Root Cause:**
  - `updatedSelectedTemplateId()`, `sendBulk()`, `sendTest()`, `addOptout()`, and `resendFailed()` loaded `MessageTemplate`, `Party`, or `MessageLog` via `withoutGlobalScope('company')` without filtering by `company_id`.
  - Mutating actions (`sendBulk`, `sendTest`, `saveTemplate`, `resendFailed`, `addOptout`, `removeOptout`) had no write-permission check (`boot()` only checked `messaging.view`).
- **Fix:**
  - Added `authorizeWrite()` (`Super Admin`, `Owner`, `messaging.create`, `messaging.edit`, `messaging.manage`) on all mutating actions.
  - Scoped `MessageTemplate`, `Party`, and `MessageLog` lookups to `TenantContext::companyId()` (and added optional `$companyId` parameter to `MessagingService::resendFailed()`).

### Issue 2: Empty Recipient Handling & Driver Visibility
- **Files:** [MessagingService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/MessagingService.php), [MessagingCenterPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/MessagingCenterPage.php), [messaging-center.blade.php](file:///c:/xampp/htdocs/FruitCrm/resources/views/livewire/pages/messaging-center.blade.php)
- **Root Cause:** `MessagingService::sendToParty()` queued jobs even when the resolved recipient was empty, and `MessagingCenterPage` did not indicate whether a live provider or `log` sandbox driver was active.
- **Fix:** Added empty-recipient guard returning `null` in `sendToParty()`, added `MessagingService::isLiveProviderConfigured()`, and displayed the active driver badge (`Sandbox / Configuration Required` vs `Live Configured`) in `messaging-center.blade.php`.

---

## 3. Automated Test Verification

Ran `php vendor/bin/pest tests/Feature/IntegrationsAndMessagingAuditTest.php tests/Feature/M23MessagingTest.php tests/Feature/M24MobilePwaTest.php`:

- **Total:** `8 passed (76 assertions)` in `25.84s` (`0` failed, `0` skipped)
- **`Tests\Feature\IntegrationsAndMessagingAuditTest`** (new regression suite):
  1. `messaging providers report configuration status, fail gracefully unconfigured, and work with sandbox HTTP fakes` — **PASS**
  2. `messaging page enforces write permissions and prevents cross-company log resend and party IDOR` — **PASS**
  3. `rule-based AI helper, OCR helper, UPI QR generation, and push registration work as expected` — **PASS**
- **`Tests\Feature\M23MessagingTest`** (2 tests): **2 PASS** (50-customer bulk queue, opt-out skip, log driver, failure retry, `wa.me` link, daily owner summary).
- **`Tests\Feature\M24MobilePwaTest`** (3 tests): **3 PASS** (offline receipt idempotency sync, supplier portal isolation, PWA manifest/service worker).

---

## 4. MySQL & Scheduler Verification

- **MySQL (`mandi_erp`)**: `Templates: 0`, `MsgLogs: 0`, `Optouts: 0`, `DeviceTokens: 0`, `Driver: log`, `WebSerial: 0`, `UpiGateway: 0`.
- **Scheduler (`php artisan schedule:list`)**:
  - `0 21 * * * php artisan mandi:daily-owner-summary`
  - `0 2 * * * php artisan mandi:backup-run`
- **Live Browser Clicking & Physical Serial Hardware**: `NOT TESTED` (browser subagent unavailable due to `429 RESOURCE_EXHAUSTED` quota limit; no physical WebSerial scale attached).

---

## 5. Files Created / Modified

- [MessagingService.php](file:///c:/xampp/htdocs/FruitCrm/app/Services/MessagingService.php)
- [MessagingCenterPage.php](file:///c:/xampp/htdocs/FruitCrm/app/Livewire/Pages/MessagingCenterPage.php)
- [messaging-center.blade.php](file:///c:/xampp/htdocs/FruitCrm/resources/views/livewire/pages/messaging-center.blade.php)
- [IntegrationsAndMessagingAuditTest.php](file:///c:/xampp/htdocs/FruitCrm/tests/Feature/IntegrationsAndMessagingAuditTest.php)
- [STEP_21_INTEGRATIONS.md](file:///c:/xampp/htdocs/FruitCrm/docs/qa/STEP_21_INTEGRATIONS.md)
