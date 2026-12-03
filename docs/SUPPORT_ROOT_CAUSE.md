# Support root cause

The recurring warning was not caused by an empty ticket list. Support authorization is derived from the authenticated customer's active `client_memberships` row, active client status, and verified email. The API already preserved membership metadata in the support response, but there was no dedicated diagnostic contract and the UI had no stable eligibility reason code for distinguishing pending, suspended, revoked, missing, or account-restricted access.

The repair adds `GET /api/client/membership` and makes it use the same `ClientContextService` and `ClientMembershipService` as the support API. The support refresh now fetches both resources and merges the fresh membership metadata into the rendered support payload.
