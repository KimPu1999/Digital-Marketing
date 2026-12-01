# Client Portal Route Matrix

| Route | Backend endpoint | Current status | Scope / notes |
|---|---|---|---|
| `/dashboard` | `GET /api/client/dashboard` | Verified / improved | Client-scoped KPIs, projects, invoices, subscriptions, finance totals, campaign metrics |
| `/portal/services` | `GET /api/client/services` | Verified / improved | Explicitly shared subscription-backed services; cards, KPIs, search, status filter, and safe empty state |
| `/portal/orders` | `GET /api/client/orders` | Incomplete | Client-scoped orders; needs order detail/timeline/download UI |
| `/portal/projects` | `GET /api/client/projects` | Incomplete | Search/status query supported; needs dedicated detail tabs |
| `/portal/campaigns` | `GET /api/client/campaigns` | Incomplete | Draft/archived hidden; needs metric/detail presentation |
| `/portal/analytics` | `GET /api/client/analytics` | Requires configuration | Uses synchronized campaign metrics only; provider connection required for external analytics |
| `/portal/reports` | `GET /api/client/reports` | Incomplete | Published-only scope; needs preview/download/request UI |
| `/portal/documents` | `GET /api/client/documents` | Incomplete | Customer-visible project documents only; needs authorized private download |
| `/portal/quotations` | `GET/POST /api/client/quotations` | Incomplete | Version and expiry validation exists; needs accept/reject/revision UI |
| `/portal/contracts` | `GET/POST /api/client/contracts` | Incomplete | Shared versions and acceptance validation exist; needs detail/action UI |
| `/portal/invoices` | `GET /api/client/invoices` | Incomplete | Issued/non-void invoices and filters exist; needs invoice detail/payment UI |
| `/portal/payments` | `GET /api/client/payments` | Incomplete | Client-scoped history exists; needs detail/refund linkage UI |
| `/portal/payment-proofs` | `GET/POST /api/client/payment-proofs` | Incomplete | Ownership, currency, balance, duplicate reference, and file validation exist; needs upload/status UI |
| `/portal/receipts` | `GET /api/client/receipts` | Incomplete | Verified payment-linked scope exists; needs preview/download UI |
| `/portal/subscriptions` | `GET /api/client/subscriptions` | Incomplete | Active client subscriptions and items are scoped; needs lifecycle presentation |
| `/portal/refunds` | `GET/POST /api/client/refunds` | Incomplete | Confirmed-payment and remaining-balance rules exist; needs request/status UI |
| `/portal/approvals` | `GET/POST /api/client/approvals` | Incomplete | Version-checked decision endpoint exists; needs decision UI |
| `/portal/support` | `GET/POST /api/client/support-tickets` | Verified / improved | Added client ticket form and visible ticket list |
| `/account/profile` | `GET/PUT /api/client/profile` | Verified | Authenticated profile update; separate account layout |

## Agency service-sharing workflow

Administrators with `services.manage` use `/admin/service-assignments` to select an existing service and client, create an assignment, and explicitly share or unshare it. The built-in `sales-manager` role now includes this permission, alongside the existing content-management roles. Assignment creation is idempotent and rejects duplicate active assignments for the same client/service pair. The workflow records a subscription/item relationship only; it does not charge a payment provider or publish a campaign.

Existing subscriptions are hidden from the client portal until `client_visible` is explicitly enabled. This is intentional: the public service catalog is not treated as a client entitlement, and unassigned/internal services are never exposed.

## Verification evidence

Backend client portal scope tests cover authenticated customer access, verified membership scoping, and cross-client project denial. Frontend lint and TypeScript checks pass after the shared portal improvements. Full route-by-route browser/E2E evidence remains pending and is not claimed as complete.
