# Partner Security Controls

- Applications remain `pending_review` until an admin approves and activates them.
- Partner bearer tokens are checked explicitly for type and ability.
- Workspace data is scoped by the partner resolved from that token.
- Commission writes require confirmed payment evidence and idempotency.
- Payout destinations are masked and hashed; plaintext destination values are not returned.
- Payout balance checks and request creation occur transactionally with row locks.

Production deployment still requires external threat modeling, secret-management review, rate-limit tuning, audit-log retention policy, and provider-specific payout compliance review.

