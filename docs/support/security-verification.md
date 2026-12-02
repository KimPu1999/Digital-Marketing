# Support security verification

- Customer reads and writes resolve client IDs through `ClientContextService`; no email-only account matching was added.
- Customer ticket detail and reply routes return not found for tickets outside the active authorized client set.
- Internal notes are stored with `is_internal = true` and are filtered from customer responses.
- Administrator queries are tenant-constrained when the administrator has a `company_id` and remain behind the existing admin permission middleware.
- Ticket lifecycle changes are validated against the explicit transition map.
- Activity records are written transactionally when the activity-log table exists.
- No database reset, global activation, middleware bypass, or duplicate account creation was introduced.

