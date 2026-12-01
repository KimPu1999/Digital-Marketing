# Phase 18 implementation report

## Audit summary

The repository already had a Laravel/Next.js BI foundation: KPI definitions, currency-safe finance metrics, saved dashboards, safe report definitions, CSV export, analytics sources, data-quality issues, client-scoped portal analytics, and an existing marketing UTM/conversion foundation. The missing vertical slice was first-party website event collection and persisted multi-touch attribution.

## Completed features

- Consent-aware first-party event ingestion for page views, sessions, funnel events, purchases, and custom events.
- Public tracking identifiers with authorized-domain validation and request throttling.
- Event deduplication using source + event ID.
- Anonymous visitor/session IDs and UTM capture, including `utm_id`.
- Customer touchpoint persistence with normalized channel grouping.
- Central BI KPI registry extended with analytics events, sessions, and conversion events.
- Attribution model persistence and calculation for first-touch, last-touch, last non-direct, linear, position-based, and time-decay models.
- Configurable position weights and time-decay half-life.
- Deterministic credit allocation with persisted attribution results and conservation tests.
- Admin endpoints for tracking-key setup, attribution models, and attribution calculation.
- Browser tracking helper integrated with the existing consent banner; tracking never blocks the product UI.
- New analytics permissions added to the existing permission registry.
- Backward-compatible additive migration only.

## New files

- `backend/database/migrations/2026_12_01_180000_create_phase18_analytics_foundation.php`
- `backend/app/Models/AnalyticsEvent.php`
- `backend/app/Models/CustomerTouchpoint.php`
- `backend/app/Models/AttributionModel.php`
- `backend/app/Models/AttributionResult.php`
- `backend/app/Services/Analytics/AnalyticsEventIngestionService.php`
- `backend/app/Services/Analytics/AttributionService.php`
- `backend/app/Http/Controllers/Api/AnalyticsTrackingController.php`
- `backend/tests/Feature/PhaseEighteenAnalyticsTest.php`

Modified analytics, marketing, permissions, routes, and frontend files are recorded by `git status` in the working tree.

## Database migration

Run:

```bash
cd backend
php artisan migrate --force
```

The migration adds `analytics_events`, `analytics_sessions`, `customer_touchpoints`, `attribution_models`, and `attribution_results`, extends `analytics_sources` with client scope, public tracking IDs, and domain allowlists, and adds `utm_id` to `utm_links`.

## API endpoints

Public:

- `POST /api/analytics/events`

Admin analytics:

- `POST /api/admin/analytics/tracking-keys`
- `GET /api/admin/analytics/attribution-models`
- `POST /api/admin/analytics/attribution-models`
- `POST /api/admin/analytics/attribution/calculate`

Existing dashboards, saved dashboards, reports, report preview/export, sources, and data-quality APIs remain active.

## Configuration

Set `NEXT_PUBLIC_ANALYTICS_TRACKING_ID` after creating a tracking key through the admin API. The existing `NEXT_PUBLIC_API_URL` controls the event ingestion endpoint. No provider credentials are required for the internal event and attribution features.

External Google, Meta, TikTok, LinkedIn, and email integrations remain configuration-required unless their existing OAuth/provider connections are enabled. The application does not fabricate provider data.

## Verification

- Full backend suite: 76 tests passed, 335 assertions.
- Phase 18 tests: event consent/deduplication and linear attribution credit conservation passed.
- Existing Phase 15 AI and Phase 17 marketing/automation regression tests passed.
- Frontend production build and TypeScript checks passed.
- PHP syntax checks and migration dry-run passed.

## Remaining limitations

The repository still needs the broader Phase 18 surface area for production completion: scheduled aggregation jobs, session rollups, conversion-goal/funnel CRUD, revenue reconciliation and marketing-expense-specific tables, cohort/RFM analytics, forecast runs, scheduled report delivery, alert evaluation, provider OAuth synchronization, PDF/XLSX exports, and client-facing analytics UI expansion. These were not claimed as complete because they were not implemented or verified in this increment.

## Security notes

Event collection requires accepted consent, validates payloads server-side, limits event names and properties, supports domain allowlists, uses public identifiers as non-secret selectors, deduplicates events, and avoids collecting form contents or payment data. Attribution reads explicit conversion touchpoints and does not perform fingerprinting or probabilistic identity merging.
