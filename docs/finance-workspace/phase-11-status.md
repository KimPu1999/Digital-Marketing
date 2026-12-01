# Finance Workspace Phase 11 status

## Delivered

- Accounting books with legal-entity label, functional/reporting currency, framework, timezone and fiscal-year calendar.
- Open monthly accounting periods generated for a selected fiscal year.
- Opt-in starter chart of accounts with posting and non-posting accounts.
- Draft → submitted → approved → posted journal lifecycle with balanced-line validation.
- Posted journal immutability at the service boundary and journal idempotency keys.
- Source-event uniqueness registry for future approved posting integrations.
- Trial balance, profit and loss, and balance sheet APIs from posted journal lines.
- Finance navigation, dedicated permissions, accounting overview, COA, journals and statement pages.

## Explicitly not claimed

This milestone is not a full accounting-compliance implementation. It does not fabricate opening balances, auto-post operational documents without approved mappings, close periods, run tax returns, perform bank reconciliation, calculate depreciation, revalue foreign currency, consolidate legal entities, or produce cash-flow/equity statements. Those capabilities require the accounting policy, mapping, source evidence and review controls that are not present in the audited repository.
