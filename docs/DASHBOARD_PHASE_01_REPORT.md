# Dashboard Phase 01 — Delivery Report

## Audit findings

- The existing `/admin` route was a public-content and inquiry count view.
- The application already had a responsive, sticky admin shell with permission-filtered navigation, theme persistence, mobile navigation, and authenticated admin APIs.
- CRM, project/task, marketing, finance, unified search, audit, and AI routes were available for drill-downs.
- No single database-backed dashboard notification/preferences contract was available to safely expose as new dashboard data.

## Delivered

- Replaced the `/admin` overview with an enterprise operational dashboard while preserving the existing route and API contract.
- Added date presets and custom date filtering (`today`, `last7`, `last30`, `from`, `to`) with the configured reporting timezone shown in the UI.
- Added real KPI cards for active clients, campaigns, projects, open/overdue tasks, outstanding invoices, confirmed payments, and due follow-ups.
- Added lead funnel distribution, quick actions, task center, recent project activity, and currency-separated finance totals.
- Added authorized drill-down links to CRM, campaigns, projects, tasks, invoices, payments, audit logs, AI, and the unified control center.
- Corrected activity rendering to use the existing `description`/`event_type` fields; no fabricated activity titles or metrics are used.
- Applied the reporting date window consistently to CRM lead and quote-request counts, operational records, and finance records.

## API

`GET /api/admin/dashboard?from=YYYY-MM-DD&to=YYYY-MM-DD` returns:

- `filters`: requested dates and server reporting timezone
- `counts`: operational KPIs
- `leads_by_status`, `leads_by_service`, `follow_ups_due`, `recent_inquiries`
- `tasks`: open project tasks with project and drill-down route
- `activity`: recent project activity with actor and drill-down route
- `financial.confirmed_payment_total_by_currency`
- `financial.outstanding_invoice_total_by_currency`

The endpoint remains inside the existing authenticated administrator route group; anonymous requests are rejected.

## Metric definitions

- Confirmed payments include only `finance_payments.status = confirmed`, grouped by currency.
- Outstanding invoices include `issued`, `partially_paid`, and `overdue` invoices, calculated as total less paid amount and credits, grouped by currency.
- Open tasks exclude completed, cancelled, and archived tasks.
- Active projects and campaigns use the existing active/in-progress statuses.
- Content publication counts remain all-time inventory counts rather than period activity counts.

## Verification

- Added `DashboardPhaseOneTest` for real KPI/currency output and anonymous access control.
- Existing dashboard/CRM/BI coverage remains in place.
- No migration was required: the implementation reuses existing authoritative tables and permissions.

## Remaining product gaps

Role-specific dashboard compositions for every requested persona, a first-class notification center, persisted dashboard customization/preferences, workspace switching, full i18n, external integration/queue health cards, and measured performance budgets require additional domain contracts or UI work. They are intentionally not represented with placeholder values.
