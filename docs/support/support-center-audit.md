# Support center audit

## Findings

- The customer support response already returned the paginator, membership summary, and authorized organizations at the top level; the client portal now preserves that complete contract.
- Ticket creation was membership-scoped, but customers had no detail or reply workflow and the list had no server-backed filters or status summary.
- The administrator surface was missing. It now provides tenant-scoped dashboard, list, detail, assignment, lifecycle, reply, and internal-note operations.

## Implemented behavior

- `/portal/support` displays membership state, organizations, ticket KPIs, filters, pagination, ticket detail, customer-visible replies, and a guarded new-ticket modal.
- `/admin/support` displays support operations for authorized administrators.
- Missing membership metadata is reported as a contract error; it is not interpreted as an inactive membership.
- Suspended/revoked client access continues to be excluded by `ClientContextService`.

