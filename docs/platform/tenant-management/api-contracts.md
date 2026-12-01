# API contracts

## Existing detail contract

`GET /api/admin/platform/tenants/{client}` returns `tenant`, `owner`, `branding`, `localization`, `domains`, `counts`, `subscription`, `legal_entities`, `workspace_access`, `overview`, and `warnings`.

`overview.membership_status` contains total, active, pending, suspended, revoked, and a `by_status` map. `overview.resources` contains explicit capability states and nullable counts. `overview.capacity` is unavailable until package capacity is authoritative.

## Existing related contracts

- `PATCH /api/admin/platform/tenants/{client}` updates the business profile.
- `GET /api/admin/platform/tenants/{client}/billing` returns platform SaaS subscription/invoice data only.
- `GET /api/admin/platform/tenants/{client}/workspaces` returns configuration status and no grants.
- `GET /api/admin/platform/tenants/{client}/activity` returns tenant-scoped platform activity.

All routes remain behind administrator middleware and platform permissions.
