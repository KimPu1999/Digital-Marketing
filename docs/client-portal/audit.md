# Client Portal Audit

## Scope and architecture

The portal uses Next.js/React client components under `frontend/src/components/client-portal.tsx`, a shared `client-api.ts` credentialed API client, and Laravel `ClientPortalController` routes under `/api/client`. Client records are scoped through active `client_memberships` plus the verified legacy client link; administrator accounts are rejected from the client portal.

## Findings and corrections

- Shared shell: Verified. Header, sticky desktop sidebar, mobile navigation, authentication gate, logout, active route state, and consistent branding are present. The portal label and workspace label are rendered once in the shared shell.
- Dashboard: Incomplete → improved. Existing authorized counts and currency-separated financial data remain the source of truth. Added clearer financial empty state, quick actions, stronger card affordances, and client-visible boundaries.
- Collection pages: Incomplete → improved. Existing API-backed pages remain available and scoped. Added client-side search for loaded records, record counts, consistent empty states, horizontal table scrolling, and safer omission of internal snapshot/timestamp fields.
- Support: Incomplete → implemented. Added a validated client-facing ticket form using the existing `POST /api/client/support-tickets` endpoint and a visible ticket list. Ticket creation remains client-scoped and does not message external providers.
- My services: Empty-state root cause identified and workflow implemented. The portal reads client-bound `finance_subscriptions`, not the public `services` catalog. Added an explicit `client_visible` flag, administrator assignment/share controls, idempotent assignment creation, authorized service detail API, and purpose-built service cards with search/status filtering. Unassigned, draft, archived, and unshared services remain hidden.
- Profile/security: Incomplete. Existing profile and security forms persist through existing authenticated APIs but still use a separate account layout. This is documented for the next coherent milestone rather than duplicated into the portal shell.
- Financial actions: Backend verified, UI incomplete. Invoice/payment/proof/refund/subscription records are scoped and persisted; payment proof upload and refund request controls are not yet surfaced by the shared collection renderer.
- Workflow actions: Backend verified, UI incomplete. Quotation, contract, approval, project detail, and payment proof endpoints exist with version/ownership checks; collection pages need purpose-built detail/action views.
- Provider analytics: Requires configuration. The portal correctly returns empty synchronized metrics when no official provider records exist and does not fabricate values.

## Safety boundaries

No database reset, payment execution, refund execution, external campaign publication, internal agency finance exposure, or cross-client access was introduced. Existing backend scope rules remain authoritative.

## Remaining work

Purpose-built detail/download views for orders, projects, reports, documents, quotations, contracts, invoices, payments, receipts, subscriptions, refunds, approvals, and payment proofs; service-card detail UI beyond the authorized detail API; server-side filter/pagination controls; private file download authorization; notification center; and full responsive/browser evidence at the requested viewport matrix.
