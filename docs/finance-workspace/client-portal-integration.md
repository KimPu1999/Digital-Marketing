# Payment Client Portal Integration

Client payment-proof submission uses the existing /api/client/payment-proofs route and /portal/payment-proofs page. It is scoped to the authenticated user's client membership and eligible invoice. Submitted proofs do not alter invoice payment status or verified cash until an authorized review confirms the payment.

Client payments and receipts remain read-scoped to authorized client IDs through the existing portal controller.
# Phase 15 verification note

The client portal remains authorization and lifecycle scoped. The Phase 15 Control Center does not expose agency costs, journals, payroll, supplier records, bank data, or internal financial settings to clients. Existing portal route coverage requires browser-level verification for every enabled route; no unrun E2E test is represented as passing.
