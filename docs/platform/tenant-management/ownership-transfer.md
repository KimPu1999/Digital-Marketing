# Ownership transfer

Ownership transfer is not enabled. The current tenant owner is the legacy `clients.user_id` association and is shown for context only.

A safe implementation requires an explicit tenant owner membership, verification of the target user, confirmation/re-authentication, transactionally updated ownership, old-owner downgrade behavior, audit metadata, and recovery rules.
