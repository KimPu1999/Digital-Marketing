# Finance Test Evidence

## Verified in this iteration

Command: `php artisan test --filter=DashboardPhaseSevenTest`

Result: 3 tests passed, 11 assertions.

Coverage includes precision-safe dashboard KPIs/aging and a regression test proving pricing returns services using the actual `services.title` schema column.

The third test verifies that an older open invoice remains in the selected report's receivables aging.

Existing Phase Eight coverage verifies server-side invoice totals, payment idempotency, payment confirmation, allocation, paid invoice state, and receipt creation.

Frontend verification: `npm run lint`, `npx tsc --noEmit`, `npm run build`, and `git diff --check` passed. No controlled performance measurement or browser E2E result is claimed.

## Phase 02 commercial verification

Command: `php artisan test --filter=FinanceWorkspacePhaseTwoTest`

Result: 3 tests passed, 16 assertions. Coverage includes backend quotation totals and discount rejection, quotation list filters, duplicate order prevention, and idempotent invoice issuance.

## Phase 03 payment verification

Command: php artisan test --filter='DashboardPhaseSevenTest|FinanceWorkspacePhaseThreeTest|PhaseEightFinanceTest|PhaseNineClientPortalTest'

Result: 10 tests passed, 54 assertions. Coverage includes currency-separated unallocated payments, client proof pending state, payment-method policy checks, no verified payment at submission, existing payment allocation, receipt creation, and client isolation.

No live provider, bank transfer, refund, payout, or customer notification was executed.

## Required next tests

- payment-proof approval/rejection/additional-evidence state transitions;
- refund boundary and provider settlement behavior;
- tenant/client isolation for every client-visible finance resource;
- permission matrix for each finance route;
- currency and timezone edge cases;
- reconciliation and period-lock behavior once accounting tables exist.
