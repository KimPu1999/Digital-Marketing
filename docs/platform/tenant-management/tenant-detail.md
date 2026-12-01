# Tenant detail page

Route: `/admin/platform/tenants/{client}`

The page uses a shared platform-admin layout with a tenant header, lifecycle actions, horizontal detail navigation, and explicit loading/error/empty states. The Overview tab is read-only for organization data and contains:

- tenant lifecycle, owner, subscription, and billing context;
- membership total, active, pending, and suspended counts;
- client-scoped project, campaign, and support-ticket counts when their tables expose `client_id`;
- capability cards for users, employees, legal entities, branches, departments, teams, roles, and workspaces;
- a visible boundary excluding internal ledger, payroll, bank, tax, and other confidential finance data.

Profile updates continue to use `PATCH /api/admin/platform/tenants/{client}`. Lifecycle transitions require a reason and are audited.
