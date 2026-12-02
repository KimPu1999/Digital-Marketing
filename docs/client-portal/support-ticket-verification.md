# Support ticket verification

## Existing routes verified

- `GET /api/client/memberships`
- `GET /api/client/dashboard`
- `GET /api/client/support-tickets`
- `POST /api/client/support-tickets`
- `POST /api/admin/crm/clients/{id}/link-account`

## Ticket workflow

The support list now returns membership state and authorized organizations. Customers with multiple active organizations must select one explicitly. Ticket creation validates the supported subject, description, category, priority, and client scope, then persists the ticket transactionally. After a successful response, the portal reloads the ticket collection without a browser refresh and preserves form values when the request fails.

Internal support replies remain outside the client ticket endpoint and are not exposed by the current client list response.

## Verification results

- PHP syntax checks: passed.
- Frontend ESLint: passed.
- Frontend TypeScript check: passed.
- Focused Laravel suite: passed, 22 tests and 96 assertions.
- Browser/E2E verification: not run in this environment; no running application session or screenshot evidence was available.
