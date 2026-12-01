# Workspace access

The current platform has client portal and product surfaces but no authoritative tenant workspace entitlement registry. `GET /api/admin/platform/tenants/{client}/workspaces` therefore returns `configuration_required` with an empty item set and does not grant access.

The future registry must model tenant, workspace, entitlement, status, effective dates, source, and audit metadata. Access decisions must remain separate from UI navigation visibility.
