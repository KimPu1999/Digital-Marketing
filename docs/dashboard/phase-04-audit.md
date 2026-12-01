# Dashboard Phase 04 audit

## Actual repository findings

- The client portal already uses a separate customer role and rejects administrator accounts through `ClientPortalController::clientIds`.
- Client access is explicitly scoped through active `client_memberships` plus verified legacy `clients.user_id` links. A client representative is not granted access merely by matching an email domain or company name.
- Existing portal APIs already cover projects, project detail, campaigns, analytics, reports, documents, quotations, contracts, invoices, payments, payment proofs, receipts, subscriptions, refunds, approvals, and support tickets.
- Payment-proof submission validates invoice ownership, currency, duplicate transaction references, and outstanding balance, stores evidence privately, and leaves the proof pending review.
- Approval decisions are client-scoped and version-checked. They do not directly execute publication, billing, or provider changes.
- The existing frontend portal has a simple responsive navigation and generic collection renderer, but it does not yet have a dedicated client-specific sidebar, true workspace switcher, provider-specific visibility metadata, or all requested client-facing detail pages.

## Implemented in this phase

- Extended `GET /api/client/dashboard` with client-scoped campaign metric aggregates and synchronization timestamps.
- Added currency-separated outstanding invoice and confirmed payment totals.
- Added explicit metric definitions and counts for outstanding invoices and confirmed payments.
- Preserved existing membership, project, campaign, invoice, document, approval, support, and payment-proof authorization behavior.
- Added coverage for scoped dashboard output and cross-client isolation.

## Security boundaries

- No agency-wide records are added to the client response.
- Draft/void invoices remain excluded from portal invoice data.
- Financial information remains available only through the authenticated client portal and its existing membership scope.
- Provider publication, payment confirmation, and campaign-live state remain authoritative backend/provider operations.

## Remaining gaps

Dedicated client workspace switching UX, invitation administration UI, client-visible campaign/project/deliverable version policies, provider-specific analytics adapters, hosted checkout orchestration, and a full client-facing detail navigation system require additional domain/UI work. The existing API primitives remain available for those extensions.
