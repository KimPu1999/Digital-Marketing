# Dashboard Phase 07 audit

## Repository findings

- The finance foundation already contains invoices, invoice items, payments, allocations, payment proofs/verifications, receipts, refunds, subscriptions, contracts, quotations, vendors, expenses, credit notes, exchange-rate/currency metadata, finance transactions, and payment-gateway configuration.
- `FinanceInvoiceService` and `FinanceMoney` already provide server-side invoice lifecycle and BCMath-based decimal arithmetic. The controller does not trust frontend totals.
- Existing finance APIs already support invoice/payment/expense workflows, payment review, allocation, subscription management, reports, and permission-specific access. Live gateway execution remains configuration/authorization gated.
- Dashboard Phases 01–06 already expose finance summaries in admin, agency, client portal, marketing intelligence, and BI surfaces. This phase extends the existing finance dashboard rather than creating another ledger or balance store.
- The current schema has no authoritative revenue-recognition journal/projection or approved employee cost-rate table. Recognized revenue and labor-cost monetary values therefore remain explicitly unavailable instead of being inferred.

## Implemented

- Extended `/api/admin/finance/dashboard` with billed revenue, direct project costs, gross profit, operating profit, approved billable hours, pending financial approvals, receivables-aging buckets, timezone, and metric definitions.
- Draft/void invoices are excluded from billed revenue and receivables balances; outstanding balances use total minus paid amount minus credit amount with `FinanceMoney` precision-safe arithmetic.
- Added the additional profitability, aging, and accounting-boundary sections to the existing `/admin/finance` UI.
- Kept currency totals grouped and preserved unavailable recognized revenue as unavailable. Net cash flow is labeled as confirmed collections minus approved/paid expenses, not a bank balance.
- Existing permissions, invoice/payment/expense approval workflows, client portal scope, and gateway safety controls are reused.

## Known limitations kept explicit

- No revenue-recognition journal/projection or approved labor cost-rate model exists, so recognized revenue and labor-cost profitability are not fabricated.
- No bank feed or verified bank-balance source exists; the dashboard does not display cash balances.
- Forecasting, tax/accounting policy, and live payment execution remain configuration- and authorization-dependent.

## Verification

- `DashboardPhaseSevenTest` verifies billed revenue, confirmed collection, outstanding/overdue balances, and approved hours.
- No migration or destructive database operation was required.
