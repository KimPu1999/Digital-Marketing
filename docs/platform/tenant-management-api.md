# Tenant management API

All routes are under `/api/admin/platform` and require an authenticated administrator plus `platform.dashboard.view`.

| Method | Route | Permission | Purpose |
| --- | --- | --- | --- |
| GET | `/overview` | `platform.dashboard.view` | Platform KPIs, currency-separated recurring revenue, definitions |
| GET | `/tenants` | `platform.tenants.view` | Search, filters, sorting, pagination, status counts |
| POST | `/tenants` | `platform.tenants.create` | Creates a prospect-backed client record |
| GET | `/tenants/{client}` | `platform.tenants.view` | Tenant detail and source-backed counts |
| PATCH | `/tenants/{client}` | `platform.tenants.update` | Business profile fields; lifecycle uses dedicated actions |
| GET | `/tenants/{client}/billing` | `platform.billing.view` | Platform subscription and subscription-linked invoices |
| GET | `/tenants/{client}/workspaces` | `platform.tenants.view` | Configuration-required entitlement boundary |
| GET | `/tenants/{client}/activity` | `platform.tenants.audit.view` | Tenant-scoped platform lifecycle events |
| POST | `/tenants/{client}/activate` | `platform.tenants.activate` | Activate with required reason |
| POST | `/tenants/{client}/suspend` | `platform.tenants.suspend` | Suspend with required reason |
| POST | `/tenants/{client}/restore` | `platform.tenants.restore` | Restore with required reason |
| POST | `/tenants/{client}/archive` | `platform.tenants.archive` | Archive with required reason |

Lifecycle actions reject invalid source states with `422`. There is intentionally no tenant delete route.
