# Client Support API

Protected routes:

- `GET /api/client/support-tickets`
- `POST /api/client/support-tickets`
- `GET /api/client/support-tickets/{id}`
- `POST /api/client/support-tickets/{id}/replies`

The list response contains `data` (Laravel paginator), `membership`, `organizations`, `capabilities.can_create_tickets`, and `stats`. An empty paginator is valid and does not imply missing membership.

Ticket creation validates subject, description, category, priority, and optional `client_id`. The backend rejects organizations outside the authenticated customer’s active membership set.
