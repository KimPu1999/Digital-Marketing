# Credit Note Management

The Phase 04 milestone uses FinanceCreditNoteService as the single credit-note lifecycle service.

## Lifecycle

draft -> pending_review -> approved -> issued

Issuance locks the credit note and original invoice, rechecks the remaining invoice balance, increases finance_invoices.credit_amount, recalculates invoice status, marks the note client-visible, and stores an issuance snapshot. Issuance does not execute a cash refund.

Credit amounts are decimal-safe and must match the invoice currency. The cumulative issued credit cannot exceed the invoice total less existing invoice credit amount.

## Endpoints

- GET /api/admin/finance/credit-notes
- POST /api/admin/finance/credit-notes
- POST /api/admin/finance/credit-notes/{id}/submit
- POST /api/admin/finance/credit-notes/{id}/approve
- POST /api/admin/finance/credit-notes/{id}/issue

The endpoints are protected by finance.credit_notes.* permissions. Official PDFs, item-level historical tax policy, application movements, and correction/reversal workflows are not yet enabled.
