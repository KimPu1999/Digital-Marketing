# Phase 20.2.7 — Client membership and support repair

## Implemented

- Added the protected `GET /api/client/membership` diagnostic endpoint.
- Centralized membership status and eligibility reason codes in `ClientMembershipService`.
- Reused `ClientContextService` for support organizations and membership metadata.
- Updated the support refresh flow to request fresh membership metadata and ticket data together.
- Added a regression test for pending membership diagnostics and organization scoping.

## Verification

- `PhaseEighteenOneMembershipSupportTest`: 4 passed, 19 assertions.
- PHP syntax checks passed for the changed services and controller.
- Frontend `npx tsc --noEmit` passed.

Browser verification was not possible in this run because the local frontend/API processes were not running. No production customer membership was activated or changed.
