# Phase 24 — Advertising platform control plane

## Delivered

- Added a provider registry for Google Ads, Meta Ads, TikTok Ads, LinkedIn Ads, Microsoft Advertising, and Pinterest Ads. Definitions are seeded as `configuration_required` with empty capabilities until verified by a real adapter.
- Added advertising account records that store external identifiers and permissions without storing raw credentials.
- Added campaign drafts linked to the existing `marketing_campaigns` source of truth. Activation requests reuse the existing `campaign_approvals` workflow.
- Added idempotent budget reservations bounded by the internal campaign budget, with release support and auditable status.
- Added sync-run records and explicit blocked responses for account verification, provider synchronization, and publication. No external API calls or ad spend occur.
- Added an admin advertising workspace at `/admin/advertising` and advertising permissions.

## Deliberate boundaries

Provider adapters, OAuth/credential storage, audience uploads, creative uploads, live campaign publication, provider metric ingestion, attribution reconciliation, forecasts, optimization execution, emergency stop propagation, and scheduled reports remain configuration-required. The API does not fabricate provider capability, delivery, spend, performance, or forecast values.

## Verification

The Phase 24 feature tests cover truthful provider states, approval reuse, blocked publication, idempotent reservations, and budget limits. Run `php artisan test --filter=PhaseTwentyFourAdvertisingTest` from `backend`, followed by the full backend and frontend verification suites.
