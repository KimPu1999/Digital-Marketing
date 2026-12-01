# My Services and Agency Service Sharing

## Root cause

`/api/client/services` is subscription-backed. It does not list every row in the public `services` catalog. Before this integration there was no explicit client visibility field or agency UI for creating and sharing a service-to-client assignment, so an otherwise published catalog service could not appear in My Services.

## Implemented flow

1. An administrator creates or publishes the service through the existing Content Manager.
2. The administrator opens `/admin/service-assignments`, selects a client and service, and creates an assignment.
3. The administrator chooses whether the assignment is shared immediately. Share/unshare is an explicit visibility operation.
4. The client sees only visible, client-scoped active/trialing/paused/completed assignments in `/portal/services`.

The portal now presents service KPIs, cards, status filtering, search, amount/billing information, and a safe empty state. The API also provides an authorized single-assignment detail response for the next detail view milestone.

## Safety and operational notes

- Assignment creation is idempotent through the request key and rejects duplicate active assignments.
- Archived services cannot be assigned.
- Client scope is derived from verified client membership/legacy client linkage; no client-supplied scope is trusted.
- Existing subscriptions default to unshared after the migration and require deliberate administrator action.
- No payment provider call, charge, refund, campaign publication, or cross-client data access is performed.

## Verification

`PhaseNineClientPortalTest` covers assignment, visibility, cross-client isolation, idempotency, and duplicate protection. The migration was applied locally with Laravel migrations, and frontend TypeScript/lint/build checks were run after the portal UI change.
