# Phase 10 — Business Intelligence Report

Implemented a first-class analytics workspace on top of the existing Laravel operational database.

## Delivered

- Live executive, business, CRM, project, marketing, finance, subscription, and support metric endpoints.
- Currency-grouped financial metrics using decimal-safe backend arithmetic.
- Previous-period comparison with an unavailable state when a source has no verified data.
- Central KPI registry with source, aggregation, unit, currency behavior, date field, permission, freshness, and version metadata.
- KPI target persistence, custom dashboard and widget persistence, validated report definitions, report previews, report runs, CSV export, source registry, quality issue storage, and audit events.
- Permission-aware admin routes and a responsive Premium Emerald / Midnight analytics workspace.
- Client analytics aliases that preserve Phase 09 membership-scoped endpoints.

## Verification

- `php artisan migrate --force` — passed.
- `php artisan auth:sync-permissions` — passed; 25 Phase 10 permissions created.
- `php artisan test --filter=PhaseTenBusinessIntelligenceTest` — passed, 2 tests / 11 assertions.
- Full `php artisan test` — passed, 58 tests / 243 assertions.
- Frontend `npm run lint`, `npx tsc --noEmit`, and `npm run build` — passed.

## Local operation

The current local `.env` uses SQLite at `backend/database/database.sqlite`, `APP_URL=http://127.0.0.1:8000`, `FRONTEND_URL=http://127.0.0.1:3000`, file sessions/cache, and synchronous queues. Start the API with `PATH=/usr/local/opt/php/bin:$PATH php artisan serve --host=127.0.0.1 --port=8000`; start the frontend with `npm run dev` from `frontend`. The API health endpoint is `/api/health`. Run `php artisan auth:sync-permissions` after permission changes and have existing admin sessions sign in again so the refreshed permission set is loaded.

The complete Phase 10 specification includes provider synchronization, background PDF/XLSX generation, scheduling, alerts, forecasting, and external analytics integrations. Those remain explicitly unavailable until the corresponding provider credentials, export libraries, queue workers, and business rules are configured. The API does not fabricate those values or expose fake download actions.
