# Finance Test Evidence

## Verified in this iteration

Command: `php artisan test --filter=DashboardPhaseSevenTest`

Result: 2 tests passed, 9 assertions.

Coverage includes precision-safe dashboard KPIs/aging and a regression test proving pricing returns services using the actual `services.title` schema column.

Existing Phase Eight coverage verifies server-side invoice totals, payment idempotency, payment confirmation, allocation, paid invoice state, and receipt creation.

## Required next tests

- payment-proof approval/rejection/additional-evidence state transitions;
- refund boundary and provider settlement behavior;
- tenant/client isolation for every client-visible finance resource;
- permission matrix for each finance route;
- currency and timezone edge cases;
- reconciliation and period-lock behavior once accounting tables exist.
