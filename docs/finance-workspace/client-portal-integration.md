# Payment Client Portal Integration

Client payment-proof submission uses the existing /api/client/payment-proofs route and /portal/payment-proofs page. It is scoped to the authenticated user's client membership and eligible invoice. Submitted proofs do not alter invoice payment status or verified cash until an authorized review confirms the payment.

Client payments and receipts remain read-scoped to authorized client IDs through the existing portal controller.
