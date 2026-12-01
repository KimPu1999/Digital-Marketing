# Stock movement ledger

Receipts and issues are immutable posted movement records with idempotency keys, source references, actor, date, quantity, currency and valuation snapshot. Inventory issue checks run inside a transaction with row locks and reject aggregate quantity beyond available layers.

Transfers, reservations, returns, stock counts and compensating adjustments are not implemented.

