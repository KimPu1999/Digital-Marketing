# Finance Workspace Phase 10 status

## Delivered

- Added `FinancePlanningService` as the planning read/write boundary.
- Added planning budgets, dated budget lines, versions, revision history, fiscal year, currency, owner, department, cost-center, and control-policy fields.
- Added draft → submitted → approved → active workflow with permission-protected transitions.
- Added FP&A overview API and UI with approved budget, actual billed revenue, actual approved expense, commitments, available budget, variance, utilization, and run-rate forecast metrics grouped by currency.
- Reused invoice, expense, advertising reservation, and project budget sources instead of creating a duplicate financial ledger.
- Added explicit source definitions and missing-data/accounting boundaries.
- Added a working annual-budget builder for a first dated line item; the backend remains authoritative for validation and decimal amounts.
- Added Phase 10 feature coverage for planning aggregation, version transitions, and the rule that planning does not create invoices or payments.

## Not delivered yet

Monthly/quarterly allocation editing, import/export, budget transfers and amendments, hard/soft commitment enforcement, workforce driver models, cash collection timing, rolling forecast versions, scenario comparison, financial risk alerts, and planning reports remain follow-on work. Double-entry accounting, Chart of Accounts, General Ledger, Trial Balance, and formal Financial Statements remain Phase 11 scope.
