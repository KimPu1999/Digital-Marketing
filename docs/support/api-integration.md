# Support API integration

## Customer endpoints

- `GET /api/client/support-tickets` returns `data` (Laravel paginator), `membership`, `organizations`, and `stats`. It accepts `search`, `status`, `priority`, `category`, `page`, and `per_page`.
- `POST /api/client/support-tickets` creates a ticket only for an active authorized membership. Multiple organizations require an explicit `client_id`.
- `GET /api/client/support-tickets/{id}` returns the authorized ticket and excludes internal replies.
- `POST /api/client/support-tickets/{id}/replies` adds a customer-visible reply and is denied for unauthorized or closed tickets.

## Administrator endpoints

- `GET /api/admin/support/dashboard`
- `GET /api/admin/support/tickets`
- `GET /api/admin/support/tickets/{id}`
- `GET /api/admin/support/agents`
- `PATCH /api/admin/support/tickets/{id}`
- `POST /api/admin/support/tickets/{id}/reply`
- `POST /api/admin/support/tickets/{id}/notes`

All routes retain Sanctum authentication, existing administrator/CRM authorization, tenant scoping, and CSRF/session behavior.

