# Client membership diagnostics

`GET /api/client/membership` requires the authenticated customer session and returns sanitized data only:

- `account.id`, `account.status`, and `account.email_verified`
- `membership.status`, `has_membership`, counts, `can_create_tickets`, and `eligibility_reason_code`
- authorized organization summaries only
- selected organization id
- support creation capability

Reason codes currently include `MEMBERSHIP_MISSING`, `MEMBERSHIP_PENDING`, `MEMBERSHIP_SUSPENDED`, `MEMBERSHIP_REVOKED`, `ACCOUNT_RESTRICTED`, and `ELIGIBLE`. Passwords, tokens, and unrelated organizations are never returned.
