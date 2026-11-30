# API Contract Report

The frontend API clients use JSON envelopes and accept both direct arrays and Laravel paginator envelopes. Phase 13 hardened collection screens against a non-array `data` value.

Verified contracts include:

- `GET /api/health` returns `status: ok` and receives `X-Request-Id`.
- `POST /api/auth/login` is registered and throttled.
- `GET /api/admin/qa/dashboard` requires `qa.dashboard.view`.
- `GET /api/account/security` includes `security.session` middleware.
- Existing Phase 01–12 tests cover validation, authorization, pagination, idempotency, and status codes for implemented business routes.

The complete generated route inventory remains the authoritative source for endpoint-level review; live external OpenAPI compatibility is not claimed.
