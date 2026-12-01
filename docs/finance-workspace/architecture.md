# Finance Architecture

Laravel is the source of truth for financial state transitions and calculations. The admin frontend consumes JSON through the centralized API client and must treat unavailable values as unavailable rather than zero.

The finance foundation uses `finance_` tables for invoices, invoice items, payments, allocations, proofs, verifications, receipts, refunds, expenses, vendors, subscriptions, currencies, taxes, discounts, contracts, orders, transactions, and billing settings. Foreign keys connect records to clients, users, projects, campaigns, packages, services, quotations, and contracts.

`FinanceMoney` performs decimal-safe arithmetic. `FinanceInvoiceService` owns invoice total calculation, issue, payment confirmation, allocation, and receipt creation. Dashboard aggregation is grouped by currency and exposes a warning when multiple currencies are present without a selected currency.

The current design does not claim a full double-entry ledger or revenue-recognition engine. Those require an authoritative journal model, posting rules, period locks, and reconciliation evidence before financial statements can be treated as accounting-grade.
