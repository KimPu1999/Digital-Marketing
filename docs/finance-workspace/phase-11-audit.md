# Finance Workspace Phase 11 audit

## Baseline

The repository has authoritative operational finance sources for invoices, payments and allocations, credit notes, refunds, expenses, banking, revenue reporting, project costing and planning. The earlier phases intentionally keep planning and revenue reporting separate from accounting transactions.

The audit found no existing chart of accounts, accounting book, accounting period, journal, journal-line, source-event, general-ledger or trial-balance model/service/route. No competing GL was discovered, so this phase establishes the first accounting authority rather than replacing an existing one.

## Implementation boundary

Phase 11 adds an accounting book/period/COA/journal foundation, immutable posted journal workflow, source-event idempotency record, trial balance, posted P&L and posted balance-sheet reporting. Statements are currency/book/date scoped and derive only from posted journal lines. A starter COA is opt-in and creates no opening balances.

Automatic posting for invoices, payments, expenses, procurement, tax, fixed assets, bank feeds, revenue recognition and project cost requires approved account-mapping policy and remains explicitly unposted until that policy exists. Planning budgets never create actual accounting entries.

## Verification

- Accounting migration applied with `php artisan migrate --force`.
- Permission registry and route protection use dedicated accounting permissions.
- Phase 11 feature tests cover balanced posting, statement totals, immutable posted lifecycle, and unbalanced journal rejection.
- Existing full-suite baseline still contains an unrelated Phase Three permission/fixture mismatch; it is not modified by this phase.
