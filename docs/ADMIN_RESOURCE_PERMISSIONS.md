# Admin Resource Permissions

Frontend action visibility is presentation only. Backend routes must continue to enforce the existing permission middleware and resource policies.

- Users and role changes use `users.manage` / `roles.manage`.
- CRM mutations use `crm.manage`; exports use `crm.export`.
- Finance and accounting use their domain permissions and lifecycle checks.
- Media uses `media.manage`.
- Support mutations use the support/CRM management boundary.
- Tenant activation, suspension, and closure remain platform-admin workflows.

Never add a generic Delete icon to a page unless the backend explicitly permits that record state and dependency set.
