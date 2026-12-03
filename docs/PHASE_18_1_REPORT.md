# Phase 18.1 Client Membership and Support Repair

## Verified root cause

The backend already returned the support paginator, membership, and organizations at the application-response top level, and the current `client-api` already returns the decoded JSON envelope. The remaining defect was authoritative state handling: `ClientContextService` reduced every non-active state to an empty client ID collection, while the UI only received a boolean `has_membership`. Pending, suspended, revoked, unverified, and missing states therefore appeared identical. Ticket creation also repeated eligibility logic inside the controller.

## Implemented

- Added `ClientMembershipService` as the authoritative active-client and ticket-eligibility resolver.
- Preserved legacy verified client links only when no membership row exists for that client; suspended/revoked rows cannot fall back to the legacy link.
- Added membership status summary and explicit `capabilities.can_create_tickets` to support responses.
- Added lifecycle metadata and status history migration.
- Recorded activation actor/time and status transitions for CRM membership actions.
- Updated the portal membership endpoint to return all states instead of only active rows.
- Kept backend authorization authoritative for ticket creation.
- Preserved the complete support response envelope in the frontend and extended its types for capabilities/status metadata.

## Verification

- Phase 18.1 tests: 3 passed, 14 assertions.
- Existing Phase 9 client portal tests: 9 passed, 53 assertions.
- Frontend production build and TypeScript checks passed.
- PHP syntax checks passed for all changed backend files.

## Remaining scope

The repository does not yet have a separate global client-memberships admin route/page or native Flutter support-ticket screens. CRM client detail membership management is functional and remains the current admin entry point. Native mobile build verification remains dependent on a Flutter SDK.
