# Mandi ERP — Mobile & PWA REST API (`/api/v1`)

- **OpenAPI 3.0 Spec**: `GET /api/v1/openapi.json`
- **Authentication**: `POST /api/v1/auth/login` (`mobile`, `password` or `otp`, `device_name`) -> returns Sanctum Bearer token with role-scoped abilities.
- **Offline Idempotency**: Send `X-Idempotency-Key: <uuid>` on `POST /api/v1/challans`, `/api/v1/sales`, and `/api/v1/receipts` so offline retries never create duplicate records.
- **Incremental Master Sync**: `GET /api/v1/masters/{items|parties|areas|vehicles}?updated_since=ISO8601`.
- **Device & Push Management**: `GET /api/v1/devices`, `DELETE /api/v1/devices/{id}`, `POST /api/v1/push/register`.
- **Read-Only Portals**: `/portal/login` (OTP auth) -> `/portal/supplier/{party}` and `/portal/customer/{party}` (strictly scoped to authenticated party ID).
