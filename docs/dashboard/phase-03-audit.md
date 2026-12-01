# Dashboard Phase 03 audit

## Actual repository findings

- The application has one shared authenticated administrator shell and centralized permission-filtered navigation; there is no separate agency authentication system to duplicate.
- CRM clients, companies, contacts, leads, deals, follow-ups, projects, campaigns, finance invoices/payments/expenses, resource allocations, and approvals are already authoritative records.
- Existing admin CRM, marketing, project, finance, analytics, operations, advertising, SEO, social, commerce, AI, and unified APIs are routed under the authenticated administrator boundary.
- Client scoping is currently represented through CRM ownership and existing model scopes, not a dedicated tenant/business workspace context. There is no dedicated agency-business membership or workspace-switching aggregate.
- Existing subscription entitlements and platform records do not yet provide a complete server-side business-workspace entitlement boundary.
- Provider metrics are intentionally availability-dependent; the repository does not fabricate advertising, SEO, social, or website analytics when an external verified source is absent.

## Implemented

- Added `GET /api/admin/agency/overview` with date filtering and real counts for clients, leads, qualified leads, campaigns, projects, overdue tasks, approvals, invoices, confirmed payments, and approved expenses.
- Added lead, project, revenue, expense, and recorded-resource summaries with explicit definitions and currency separation.
- Added `/admin/agency` and permission-aware Agency workspace navigation using the existing admin shell.
- Reused existing CRM, marketing, project, finance, and operations routes for drill-downs rather than creating duplicate systems.

## Security and data boundaries

- The new API remains inside `auth:sanctum`, `administrator`, and `dashboard.read` middleware.
- The current application lacks a dedicated agency/business workspace identifier and membership table. Therefore this phase does not claim arbitrary workspace isolation or implement a frontend-only workspace switcher.
- External provider data remains unavailable until provider-confirmed records exist.

## Remaining gaps

Dedicated tenant/business/agency membership boundaries, workspace switching with stale-request cancellation, business onboarding, client lifecycle history, provider-backed campaign dashboards, and complete agency-specific invitation/entitlement workflows require new domain contracts or further work.
