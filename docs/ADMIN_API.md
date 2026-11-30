# Admin API — Phase 03

Existing admin API contracts are documented in `docs/api.md` and `docs/API_INVENTORY.md`. Phase 03 reuses them without adding duplicate routes.

The frontend now reports network failures as an actionable API-unavailable message. Authenticated requests continue to use credentials and CSRF initialization. Server-side middleware and policies remain the authorization boundary.

Future dashboard trends, global search, notifications, profile/preferences, system health, and client/project/campaign/finance resources require new backend contracts and tests before UI exposure.
