# Payment Allocation

Only confirmed payments can be allocated. Payment and invoice currencies must match. The service locks both rows, checks remaining payment balance and invoice outstanding balance, writes an allocation, and updates invoice payment state. Partial payments remain partially paid; the allocation cannot exceed either side.

Unallocated confirmed balance is now reported separately on the finance dashboard. A dedicated customer-credit ledger is not yet present.
