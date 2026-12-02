# Client Portal API Integration

- Authentication: existing Sanctum client authentication is preserved.
- Tenant resolution: `ClientPortalController::clientIds()` resolves active `client_memberships` plus verified legacy client links.
- Project list: `GET /api/client/projects` now applies ownership, non-draft/non-archived lifecycle, and explicit visibility rules.
- Project detail: `GET /api/client/projects/{id}` uses the same visibility-scoped query.
- Agency sharing: `POST /api/admin/projects/{id}/client-visibility` requires `projects.manage`, validates a reason, and records project activity.
- Dashboard project counts and recent projects use the same visible-project scope.

Financial, payment-proof, invoice, support, and subscription endpoints continue to use their existing client ownership and approval rules.
