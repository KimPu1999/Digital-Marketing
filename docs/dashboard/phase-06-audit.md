# Dashboard Phase 06 audit

## Repository findings

- Phase 18 already provides `BusinessIntelligenceService`, a KPI registry, previous-period comparison, currency grouping, analytics sessions/events, conversion events, attribution foundations, saved dashboards, reports, and quality records.
- Phase 17 marketing records already provide campaigns, campaign metrics, channel dimensions, budgets, email campaigns/subscribers, and conversion events.
- Phase 24 provides advertising provider definitions, scoped advertising accounts, budget reservations, draft/approval controls, and synchronization-run records. Provider adapters remain configuration-gated; the existing sync endpoint correctly records `configuration_required` rather than fabricating external data.
- Phase 25 and Phase 26 provide SEO provider connections/properties/issues and social accounts/posts/mentions. Their existing dashboards expose connection-required states when provider data is unavailable.
- Existing RBAC and administrator middleware are reused. The new endpoint requires `marketing.read`; client filtering is server-side and optional.

## Implemented

- Added `GET /api/admin/marketing-intelligence/overview` and `/admin/marketing/intelligence`.
- Added deterministic KPI formulas for CTR, CPC, CPM, CPL, CPA, and ROAS with null/unavailable handling for missing or zero denominators.
- Added unified period, client, currency, timezone, source-health, channel, budget, SEO, social, and email summaries using existing authoritative tables.
- Kept first-party conversion events separate from provider-attributed campaign conversions and documented that provider conversions are not deduplicated business acquisitions.
- Added data freshness/source status indicators. No external API calls or live campaign/budget mutations occur during dashboard loading.

## Known limitations kept explicit

- Provider-specific Google, Meta, TikTok, LinkedIn, and other metrics remain unavailable until their authorized adapters/accounts are configured and synchronized. The dashboard does not claim unsupported capabilities.
- Cross-currency totals remain grouped by currency; the new overview does not invent exchange rates.
- “Real-time” active-session and provider data are not presented as live unless current records/source status support that claim.
- Causal marketing ROI, deduplicated customer acquisition, and experimental lift are not inferred from observational/provider-attributed data.

## Verification

- `DashboardPhaseSixTest` verifies channel metric aggregation, formula calculations, and first-party/provider conversion separation.
- No migration or destructive database operation was required.
