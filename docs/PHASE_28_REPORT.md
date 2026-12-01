# Phase 28 — Commerce Marketing and Revenue Growth

## Delivered

- Added a provider-independent commerce registry for Shopify, WooCommerce, internal marketplace, custom API, and approved CSV configuration paths.
- Added tenant/client-aware commerce stores, synchronization run records, and safe provider status reporting.
- Added catalog product observations with idempotent external identifiers. These records are explicitly unverified observations and do not create finance orders.
- Added draft loyalty programs, idempotent points ledger entries, and pending financial reconciliation state.
- Added promotion drafts with approval workflow and a provider-configuration gate before publication.
- Added the Commerce platform admin workspace and scoped permissions.

## Safety boundaries

No external commerce API, OAuth flow, credential storage, webhook ingestion, order import, refund mutation, inventory mutation, payment capture, recommendation claim, or automated promotion publication is presented as live. Existing finance orders, refunds, discounts, and referral records remain the authoritative financial sources. Provider sync and publication return `configuration_required` until an official adapter, approved scopes, credential handling, and provider confirmation are implemented.

## Verification

`PhaseTwentyEightCommerceTest` covers truthful store verification/sync, idempotent catalog observations, finance-order separation, loyalty idempotency, and promotion approval/configuration gates.
