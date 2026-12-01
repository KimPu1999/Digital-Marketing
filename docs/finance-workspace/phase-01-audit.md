# Finance Workspace Phase 01 Audit

Date: 2026-12-01

## Repository findings

- Frontend: Next.js 16.4.3, React/TypeScript, Tailwind-style utility classes, centralized `adminGet`, and shared admin shell/layout components.
- Backend: Laravel API under `/api/admin`, Sanctum authentication, permission middleware, finance domain models/services, and finance-prefixed tables.
- Existing dashboard endpoint: `GET /api/admin/finance/dashboard`.
- Existing finance page: `/admin/finance`, with dynamic resource pages under `/admin/finance/[section]`.
- Existing client portal finance routes and payment-proof workflow remain the source of client-visible billing records.

## Root causes addressed

1. The pricing endpoint selected `services.name`, but the actual schema uses `services.title`. This could produce an administrator API 500. The query now uses the `Service` model and `title`.
2. Receivables aging previously reused the selected period's invoice query. Older unpaid invoices could disappear from aging when the dashboard period started later. Aging now queries open invoices created on or before the selected `to` date.
3. The dashboard UI had no date/currency controls and rendered unavailable values as zero. It now sends filter parameters to the existing endpoint and displays unavailable values honestly.

## Deliberately out of scope

Double-entry accounting, provider settlement, bank reconciliation, payables aging, live payment execution, and production deployment are not enabled by this phase.
