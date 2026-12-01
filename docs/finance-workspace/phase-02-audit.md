# Finance Workspace Phase 02 Audit

Date: 2026-12-01

## Existing architecture

- Admin commercial routes are under `/api/admin/finance` and are protected by Sanctum plus finance permissions.
- Quotations use `crm_quotations` and `crm_quotation_items`.
- Contracts, orders, order items, invoice sequences, invoices, and invoice items use the existing `finance_` tables.
- `FinanceMoney` calculates decimal-safe totals; `FinanceInvoiceService` owns invoice creation, issuance, payment confirmation, allocation, and receipts.
- Client Portal routes already expose scoped quotations, quotation acceptance, contracts, orders, and invoices.
- The admin frontend uses `/admin/finance/[section]`; Phase 01's shared admin shell and finance dashboard remain in place.

## Defects found and corrected

1. Commercial list endpoints had no server-side status/currency/client/date/search filtering. Filters were added without changing route names.
2. Quotation creation accepted a document discount larger than subtotal plus tax. The backend now rejects that condition and normalizes the transaction currency.
3. Repeated order creation with the same quotation could create duplicate orders. Existing quotation-linked orders are now returned instead.
4. Invoice issuance was not protected by a row lock. Issuance now locks the invoice and returns the existing issued invoice on a repeated request.
5. Client quotation acceptance could race between eligibility check and update. Acceptance now locks the record and is idempotent for the accepted version.

## Not found / not enabled

PDF generation, immutable document snapshots, quotation version creation, contract amendments, formal approval UI, and document download endpoints were not present as a complete verified subsystem. They remain explicitly unimplemented or configuration-dependent rather than being fabricated in this phase.
