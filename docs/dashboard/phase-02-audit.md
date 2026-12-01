# Dashboard Phase 02 audit

## Findings

- Administrator authentication already uses Sanctum, email verification, active-account checks, login throttling, password reset, security sessions, and the existing administrator middleware.
- The existing platform does not contain a dedicated `tenants` or `organizations` table. `clients` is the current tenant-like authoritative record and supports status, type, owner/user, localization fields, soft deletion, and CRM ownership.
- Subscription records exist in `finance_subscriptions`; invoices and confirmed payments exist in the finance foundation. Existing growth analytics already groups recurring values by currency.
- Feature flags, system health checks, maintenance windows, release records, security alerts, audit logs, MFA, invitations, and user/role management already have domain infrastructure and routes.
- Existing platform-wide access is primarily represented by the `super-admin` role. The permission registry did not previously contain platform-specific permissions.

## Implemented in Phase 02

- Added a server-protected platform control center API at `GET /api/admin/platform/overview`.
- Added real counts for clients-as-tenants, users, subscriptions, invoices, confirmed payments, and unresolved security alerts.
- Added currency-separated recurring revenue, subscription status, tenant status, reporting filters, definitions, and system health data.
- Added paginated/searchable tenant management APIs backed by `clients`, including create and status/profile update operations with audit events.
- Added platform-specific permissions: `platform.dashboard.view`, `platform.tenants.view`, `platform.tenants.create`, `platform.tenants.update`, `platform.tenants.suspend`, `platform.users.view`, `platform.billing.view`, and `platform.reports.export`.
- Added a permission-aware Platform administration navigation group and `/admin/platform` dashboard page.

## Explicit gaps / boundaries

- A dedicated tenant/organization aggregate, provisioning workflow, subscription-plan versioning, provider webhook/reconciliation layer, support-access workflow, deletion approvals, and platform-specific invitation lifecycle are not present in the current schema and were not fabricated in this phase.
- Existing finance, security, system health, feature-flag, user, role, invitation, and audit routes remain the authoritative workspaces for those domains.
- MRR is reported per currency. No exchange-rate conversion or cross-currency total is shown.
