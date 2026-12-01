# Commercial Financial Calculations

Quotation subtotal is the decimal-safe sum of `quantity × unit_price` for each item. The current quotation endpoint applies document tax and discount as supplied values, then rejects a discount greater than subtotal plus tax. Invoice calculations use `FinanceMoney` and are independently recalculated by `FinanceInvoiceService`; frontend totals are not authoritative.

Formal tax policy, tax-inclusive pricing, multi-rate allocation, catalog price snapshots, and accounting recognition are not complete in this phase.
