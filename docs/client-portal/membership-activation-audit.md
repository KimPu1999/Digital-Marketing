# Client membership activation audit

## Root cause

Support ticket creation was correctly protected by `ClientPortalController::createTicket`, but the portal form did not have the membership state or organization context needed to explain the 403 response. The portal also selected the first client implicitly when a customer had more than one active membership.

## Repaired authorization path

The active path is now:

`active user` → `customer or neutral pre-role account` → `active client organization` → `active client_memberships row` → `ClientContextService` authorized client IDs.

Explicit suspended/revoked membership rows override legacy `clients.user_id` fallback. Legacy fallback remains available only for older verified client links that have no authoritative membership row.

The existing route remains in use: `POST /api/admin/crm/clients/{id}/link-account`. It is CRM-permission protected, tenant-scoped through `CrmAccessScope`, validates the target account, rejects administrator accounts and inactive organizations, prevents conflicting primary links, and updates the client and membership atomically with an audit event.

## Files changed

- `backend/app/Services/ClientContextService.php`
- `backend/app/Http/Controllers/Api/ClientPortalController.php`
- `backend/app/Http/Controllers/Api/AdminCrmOperationsController.php`
- `frontend/src/components/client-portal.tsx`
- `backend/tests/Feature/PhaseNineClientPortalTest.php`

## Remaining boundary

The repository has no complete client-facing invitation, membership suspension/revocation management screen, or admin support conversation screen. Those require additional API contracts and UI work; no unsafe automatic activation or bulk database mutation was introduced.
