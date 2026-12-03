# Partner Platform Architecture

The platform uses the existing `partners` record as the partner account root. `partner_agencies` attributes clients to partners. `commission_ledger_entries` is the append-oriented financial evidence layer, while `partner_payout_accounts` and `partner_payout_requests` model payout authorization and workflow separately.

Partner authentication is deliberately separate from admin authentication: the public login issues a Sanctum token with the `partner` ability, and partner routes resolve scope from the token's partner owner rather than from a browser session.

Existing tenant branding, localization, domain, referral, and basic partner tables remain the source of truth for those capabilities; the Phase 19 migration extends them rather than replacing them.

