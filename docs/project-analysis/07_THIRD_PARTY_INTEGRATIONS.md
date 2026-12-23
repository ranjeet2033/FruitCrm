# 07 — Third-Party Integrations & External Interfaces

## Integration Summary Matrix

| Integration | Driver / Implementation | Config Keys (`config/mandi.php` / `.env`) | Status | Real vs Mock |
| :--- | :--- | :--- | :--- | :--- |
| **WhatsApp Business Cloud API** | `App\Services\Messaging\WhatsAppBusinessCloudProvider` | `MANDI_MESSAGING_DRIVER=whatsapp_cloud`, `MANDI_WA_PHONE_NUMBER_ID`, `MANDI_WA_ACCESS_TOKEN` | **Requires Configuration** | **Real** HTTP client (`graph.facebook.com/v19.0/{phoneId}/messages`); defaults to `log` driver |
| **SMS Gateway** | `App\Services\Messaging\SmsGatewayProvider` | `MANDI_MESSAGING_DRIVER=sms_gateway`, `MANDI_SMS_ENDPOINT`, `MANDI_SMS_API_KEY`, `MANDI_SMS_SENDER_ID` | **Requires Configuration** | **Real** HTTP POST client; defaults to `log` driver |
| **Default Messaging Driver** | `App\Services\Messaging\LogMessageProvider` | `MANDI_MESSAGING_DRIVER=log` | **Implemented (Dev/Local)** | **Mock / Log-only** (writes to Laravel log + `messages_log` table) |
| **GST E-Invoice / E-Way Bill (GSP)** | `App\Services\Tax\FakeGspClient` (bound to `GspClientInterface`) | Bound unconditionally in `AppServiceProvider::register()` | **Mock / Sandbox** | **Mock** — generates synthetic SHA-256 IRN, ACK, and EWB numbers locally |
| **AI Quick Entry & OCR Parser** | `App\Services\Ai\RuleBasedAiHelper` (bound to `AiHelperInterface`) | Company setting `ai.enabled` (default `false`) | **Implemented (Rule-Based)** | **Local Regex / Rule-Based** — no external LLM/OpenAI API calls |
| **WebSerial Weighing Scale (Kanta)** | Browser WebSerial JS + `config('mandi.webserial_enabled')` | `MANDI_WEBSERIAL_ENABLED=false` | **Requires Configuration / Hardware** | **Real browser API** behind feature flag |
| **UPI QR Code Generation** | `App\Support\QrCodeSvg` + `config('mandi.upi_gateway_enabled')` | `MANDI_UPI_GATEWAY_ENABLED=false` | **Implemented (Static QR)** / **Mock Gateway** | Generates local SVG UPI QR codes; no live payment gateway webhook/reconciliation |
| **Cloud Backup Storage (S3 / FTP)** | `spatie/laravel-backup` + `config/filesystems.php` | `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `backup.remote_disk` | **Requires Configuration** | **Real** (`local` disk active; `s3` configured via `.env`; `gdrive`/`ftp` listed in UI dropdown require Flysystem adapter config) |
| **PDF & Excel Engines** | `barryvdh/laravel-dompdf`, `maatwebsite/excel` | Package defaults | **Implemented** | **Real** (local rendering) |
| **Push Notifications (FCM/WebPush)** | `POST /api/v1/push/register` stores `push_token` in `device_tokens` | None configured | **Partially Implemented (Storage Only)** | Stores token only; no FCM/APNs push sender implemented |
| **CRM / Telephony / Ads / Calendar** | — | — | **Not Implemented** | No Meta Lead Ads, Google Ads, AI Calling, IVR, Stripe, or Google Calendar integrations exist in this codebase (this is a Mandi ERP, not a generic marketing CRM). |

---

## Detailed Notes on Key Integrations

1. **WhatsApp & SMS (`MessagingService` + `SendMessageJob`)**:
   - Bound in `AppServiceProvider::register()` via `config('mandi.messaging_driver', 'log')`.
   - `WhatsAppBusinessCloudProvider` sends plain-text WhatsApp messages to Meta Graph API `v19.0` (does not yet support Meta pre-approved template payloads, only text bodies).
   - `SmsGatewayProvider` sends a generic JSON POST (`api_key`, `sender`, `to`, `message`) to `MANDI_SMS_ENDPOINT`.
   - Respects `message_optouts` table and rate-limits (`RateLimiter::for('messaging', 120/min)`).
2. **GSP E-Invoice & E-Way Bill (`FakeGspClient`)**:
   - `AppServiceProvider` hard-binds `GspClientInterface::class` to `FakeGspClient::class`. No production GSP provider (ClearTax, NIC, MastersIndia, etc.) is implemented yet.
3. **AI Helper (`RuleBasedAiHelper`)**:
   - Strictly draft-only (`requires_confirmation => true`). Uses regex for Hindi/English quick entries (e.g., `"Ramesh 10 crate tamatar 22 rupaye"`) and OCR text extraction, plus SQL-based >40% rate anomaly detection. No external AI provider keys are used.
4. **Error Monitoring**:
   - `.env.example` includes `SENTRY_LARAVEL_DSN=`, but `sentry/sentry-laravel` is not in `composer.json`.
