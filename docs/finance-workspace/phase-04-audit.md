# Finance Workspace Phase 04 Audit

Date: 2026-12-01

## Baseline findings

- finance_credit_notes and finance_credit_note_items existed, but there was no protected credit-note lifecycle API or domain service.
- FinanceInvoiceService is the authoritative invoice/payment allocation service and stores issued invoice totals, paid amount, and credit amount.
- Existing refund requests were append-only requests, but did not yet have reservation, approval-version, provider execution, or reconciliation controls.
- Client refund requests are client-scoped by payment ownership; credit-note client visibility was not implemented.
- No verified provider refund sandbox, dispute/chargeback integration, accounting journal gateway, or finance PDF service was found.

## Implemented in this milestone

- Additive credit-note control fields and invoice-item references.
- Draft -> pending review -> approved -> issued lifecycle.
- Locked invoice eligibility checks and cumulative issued-credit limit.
- Invoice credit_amount and status recalculation at issuance.
- Separate credit-note permissions and protected admin endpoints.
- Idempotent issue behavior for an already-issued note.

## Unresolved dependencies

Refund execution, reservations, provider webhooks, disputes, customer-credit movement ledger, accounting postings, PDF generation, and client portal credit-note downloads remain outside this verified milestone.
