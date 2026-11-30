# Development roadmap

## Phase 01 — foundation audit and stabilization

- Complete repository, route, security, schema, API, UI, and test inventory.
- Keep public/admin boundaries explicit.
- Fix hydration safety and password visibility UX.
- Document the current implementation and launch blockers.
- Restore reproducible backend setup with PostgreSQL and a reviewed `composer.lock`.

## Phase 02 — CMS synchronization and platform completion

- Connect homepage, navigation, footer, contact, hero, and SEO settings to platform rendering.
- Remove illustrative preview data from production builds after CMS content is verified.
- Add Careers content or deliberately remove the promise from navigation and sitemap.
- Add shared loading, retry, empty, and error states with request cancellation/deduplication.

## Phase 03 — CRM and delivery operations

- Add clients, campaigns, tasks, appointments, and reporting contracts.
- Link leads to clients and delivery projects with audited status transitions.
- Add meaningful dashboard filters and exports backed by real queries.

## Phase 04 — commercial operations

- Add quotation versions, approval state, contracts, invoices, payments, subscriptions, and expenses.
- Keep payment provider integration behind server-side services and webhooks.
- Add authorization and audit tests before exposing financial screens.

## Phase 05 — client portal

- Add client organizations, memberships, client-scoped policies, private documents, project updates, approvals, reports, invoices, and messages.
- Add portal-specific navigation and session behavior.
- Complete threat modeling, authorization tests, private-file tests, and browser accessibility checks.

## Phase 06 — production hardening

- Configure HTTPS, secure cookies, exact CORS, secret management, queue workers, mail, storage, backups, monitoring, and restore drills.
- Run CI against PostgreSQL and complete browser, mobile, accessibility, performance, and security verification.
