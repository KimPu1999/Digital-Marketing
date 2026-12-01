# Accounting Integration

Phase 11 provides accounting books, chart of accounts, journal lifecycle, posting validation, and trial balance/P&L/balance-sheet reads. Phase 15 verifies posted journal balance and source-event exception counts from those tables.

Current gap: operational invoice, payment, expense, asset, tax, payroll, inventory, and intercompany events are not all connected to an exactly-once posting orchestration. Until that is implemented and tested, the Control Center labels the accounting integration `partial` and does not present operational totals as a reconciled GL statement.
