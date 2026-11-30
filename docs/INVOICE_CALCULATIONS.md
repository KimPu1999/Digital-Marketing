# Invoice Calculations

`FinanceInvoiceService` calculates each line from quantity, unit price, line discount, and line tax using BCMath. Subtotal, discount, tax, total, paid amount, credit amount, and outstanding balances are calculated server-side. Client-submitted totals are ignored.
