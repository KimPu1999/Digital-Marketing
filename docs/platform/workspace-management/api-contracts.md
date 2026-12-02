# API contracts

Implemented endpoints: `GET /api/admin/platform/workspaces/overview`, `GET /api/admin/platform/workspaces`, `GET /api/admin/platform/features`, `GET /api/admin/platform/resources`, `GET/PATCH /api/admin/platform/tenants/{client}/workspace-settings`, `GET /api/admin/platform/tenants/{client}/entitlements`, and `GET /api/admin/platform/tenants/{client}/usage`. All are behind existing Sanctum, administrator, platform dashboard, and specific permission middleware.
