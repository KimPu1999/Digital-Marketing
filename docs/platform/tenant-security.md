# Tenant security controls

- Platform routes require Sanctum authentication, administrator status, and permission middleware.
- Lifecycle state changes require a non-empty reason.
- Lifecycle events are written through `SecurityAuditService` with tenant id, previous state, resulting state, actor context, IP, user agent, and redacted metadata.
- Tenant activity only queries `platform.tenant.*` events carrying the requested `tenant_id`; global security events are not returned.
- There is no delete route. Archive is reversible through the restore action.
- Platform billing and tenant internal finance records are separated at the query boundary.
- Legal entities are not inferred from tenant identity.
