# Finance Workspace Audit

Date: 2026-12-01

## Scope

The audit covers the Laravel finance API, admin finance routes, finance foundation schema, client-facing finance records, and the current admin Finance Workspace UI.

## Findings

| Area | Status | Evidence / next action |
|---|---|---|
| Dashboard KPIs | Implemented | `/api/admin/finance/dashboard` returns currency-grouped invoicing, collections, receivables, expenses, profitability, aging, subscriptions, and trends. |
| Pricing catalogue | Fixed and tested | The endpoint previously selected `services.name`, but the schema uses `services.title`; it now selects and orders by `title`. |
| Quote → contract → order → invoice | Partial | API read/create paths exist; full lifecycle UI and approval/audit surfaces still need a dedicated iteration. |
| Invoice calculation | Implemented | Totals are calculated server-side by `FinanceInvoiceService`; client totals are not trusted. |
| Payment confirmation/allocation | Implemented | Confirmation and allocation are permissioned and covered by Phase Eight tests. |
| Manual payment proof review | Implemented | Review endpoint records reviewer/status and creates or confirms the payment on approval. |
| Refunds | Request workflow only | Refund requests and over-refund validation exist; provider execution/reconciliation is intentionally not claimed. |
| Accounting / ledger | Partial | Transaction records exist, but authoritative double-entry posting and revenue recognition are not available in the current schema. |
| External providers | Configuration required | No live payment, bank, tax, accounting, or FX provider is assumed or enabled by this audit. |
| Admin UI | Partial | Dashboard and generic resource views exist; resource-specific forms, detail panels, and review actions remain to be expanded. |

## Integrity constraints

- Amounts remain decimal strings and are grouped by currency.
- Invoice totals are recomputed server-side.
- Existing data and migrations are preserved; no destructive migration was introduced.
- Provider-backed claims remain unavailable until an official provider is authorized and synchronized.
