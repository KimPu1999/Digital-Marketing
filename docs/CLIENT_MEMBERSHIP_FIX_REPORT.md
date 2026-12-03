# Client Membership Fix Report

Membership eligibility is now resolved from `ClientMembershipService`. Supported states are `pending`, `active`, `suspended`, and `revoked`; a missing state is represented separately. Active access additionally requires an active client organization and a verified customer email for ticket creation.

The legacy `clients.user_id` association remains supported for backward compatibility only when there is no membership row. It cannot override an explicit suspended or revoked membership.
