# Financial Source of Truth

| Financial fact | Authoritative owner in this repository | Phase 15 use |
|---|---|---|
| Billed customer obligation | `finance_invoices` plus credit-note lifecycle | Invoice and receivable KPIs |
| Verified customer collection | `finance_payments` with `status=confirmed` | Collection KPI |
| Approved operational expense | `finance_expenses` with `status=approved` or `paid` | Expense/profit KPI |
| Posted accounting balance | Posted accounting journals and immutable lines | Integrity check only |
| Budget/forecast | Approved planning budget records | Not combined with actuals |
| Asset register value | Fixed-asset register | Separate operational snapshot |
| Current cash | Reconciled bank statement and GL control account | Unavailable in Control Center |
| Recognized revenue | Approved recognition schedule and posted effect | Unavailable in Control Center |
| Payables/payroll/consolidation | Approved source-specific ledgers/snapshots | Unavailable in Control Center |

Operational projections must not be presented as a reconciled financial statement. New code should extend these owners rather than introduce a parallel balance table.
