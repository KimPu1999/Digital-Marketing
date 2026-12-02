# Banking upgrade audit

## Existing implementation

The repository previously had a finance bank-account registry at /api/admin/finance/banking/accounts backed by finance_bank_accounts. It encrypted account numbers, returned masked references, supported server-side pagination, and allowed create plus active/inactive/archived transitions. Finance accounting, invoices, payments, payment proofs, vendors, and journal services already exist and were preserved.

## Gaps found

- No dedicated Bank Accounts route/page; the generic finance table was used.
- No bank institution directory, account detail endpoint, transaction registry, statement import record, reconciliation record, or internal transfer record.
- No separate verification/connection state; opening balance was not a verified current balance.
- No explicit protection against silently replacing an account number.
- No truthful balance boundary in the UI.

## Scope boundary

This upgrade adds source-backed banking registry foundations and manual transaction/reconciliation data structures. It does not connect to banks, initiate payments, post journals automatically, or fabricate live balances. Statement parsing/import and accounting posting remain explicit follow-up workflows.
