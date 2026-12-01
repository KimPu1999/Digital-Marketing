# Invoice Workflow

Invoices are created through the existing `FinanceInvoiceService`, which recalculates line subtotal, discounts, tax, and total on the server. Draft invoices can be issued through the permissioned endpoint. Issuance stores a billing snapshot and is protected by a row lock; repeated issue calls return the already issued invoice.

Issued invoice editing, credit-note correction, PDF snapshots, private document downloads, and full approval UI are not enabled by this phase.
