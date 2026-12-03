# Payout Workflow

Partners submit a payout destination and wait for finance verification. Only a masked reference and destination hash are retained. A payout request can then be created for an amount not exceeding available commission less outstanding requested, review, approved, or processing payouts.

Admins transition payouts through review, approval, processing, paid, failed, rejected, or cancelled states. Actual external transfer execution is not included in this increment; `transfer_reference` is reserved for the provider or finance record.

