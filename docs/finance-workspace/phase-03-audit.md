# Finance Workspace Phase 03 Audit

Date: 2026-12-01

## Existing payment architecture

- finance_payments stores pending/confirmed payments with idempotency and external references.
- finance_payment_allocations is the authoritative invoice allocation table.
- finance_payment_proofs stores private client evidence and remains separate from verified payments.
- FinanceInvoiceService confirms payments, creates receipts, and locks payment/invoice rows during allocation.
- Client Portal payment-proof submission is scoped through the authenticated client's authorized invoice.
- Admin proof review can approve/reject evidence and currently creates or reuses a payment on approval.

## Corrections in this iteration

1. Client payment-proof submission now requires an active, visible payment method.
2. Payment method supported currencies and min/max amount policy are enforced before evidence is stored.
3. The Phase 01 dashboard now reports currency-grouped unallocated confirmed payments separately from allocated payment totals.
4. Dashboard aggregation uses payment allocation records rather than treating every confirmed payment as allocated.

## Important boundary

No live payment gateway, bank integration, webhook processor, settlement evidence service, PDF receipt generator, or customer-credit ledger was found as a verified production subsystem. No live charge, refund, payout, or transfer was executed.
