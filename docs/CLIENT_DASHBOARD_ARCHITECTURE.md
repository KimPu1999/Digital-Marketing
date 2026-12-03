# Client Dashboard Architecture

The client workspace uses one shared shell in `frontend/src/components/client-portal.tsx`. Navigation is presentation only; every resource request is re-authorized by the Laravel client context service.

## Data boundary

`ClientContextService` resolves active memberships and optional `client_id` selection. Client portal controllers scope projects, subscriptions, orders, invoices, payments, and support records to those IDs. Pending, revoked, inactive, or unrelated memberships do not grant access.

## Dashboard routes

- `/dashboard` → `/api/client/dashboard`
- `/portal/services` and `/portal/services/{id}` → visible purchased subscriptions
- `/portal/orders` and `/portal/orders/{id}` → persisted finance orders
- `/portal/projects` and `/portal/projects/{id}` → customer-visible projects
- `/portal/{section}` → existing protected client collections

Order and service detail pages use the same authenticated shell and centralized `clientGet` request client. Direct identifiers are safe because the API performs ownership checks before returning a record.

## Contract rules

The frontend may display server-calculated totals and action flags, but it cannot activate services, confirm payments, or mutate contractual terms. Empty data is rendered as an onboarding state; failed requests render an error state and are not presented as an empty account.
