# Finance Metric Definitions

| Metric | Current formula/source | Availability |
|---|---|---|
| Billed revenue | Non-draft, non-void invoice totals in the selected period | Available, currency-grouped |
| Confirmed collections | Confirmed payment amounts in the selected period | Available, currency-grouped |
| Outstanding receivables | Invoice total less paid amount and credit amount for eligible billed invoices in the selected period | Available with current period semantics |
| Overdue receivables | Positive outstanding balance whose due date is before the selected as-of date | Available; aging includes historical open invoices |
| Direct project costs | Approved/paid expenses linked to a project | Available |
| Gross profit | Billed revenue less direct project costs | Management metric; not recognized revenue |
| Operating profit | Billed revenue less approved/paid expenses | Management metric; not accounting profit |
| Net cash flow | Confirmed collections less approved/paid expenses | Management cash movement, not bank balance |
| Recognized revenue | No authoritative journal/recognition schedule exists | Unavailable; intentionally returned as null |
| MRR/ARR | Active subscription amount, annual subscriptions normalized to monthly | Available where subscriptions exist |

All monetary arithmetic is performed by the backend `FinanceMoney` service and returned as decimal strings. Metrics are never combined across currencies without an explicit conversion policy.
