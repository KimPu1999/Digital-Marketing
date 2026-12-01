# Billing Workflow

1. A quotation may be created with client/company/deal context and line items.
2. A contract and order can be created from the commercial record.
3. An invoice is created with line items. The backend calculates subtotal, discount, tax, and total.
4. An invoice is issued through the permissioned issue endpoint.
5. A payment is recorded with an idempotency key, confirmed, and allocated to one or more invoices.
6. Allocation updates invoice paid state and creates a receipt through the finance service.
7. Refunds are requested against a payment and are limited by the unrefunded payment balance.

Provider settlement, chargebacks, bank reconciliation, and automated collection are outside the current enabled workflow until a provider is authorized.
