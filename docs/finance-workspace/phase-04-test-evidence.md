# Finance Workspace Phase 04 Test Evidence

Command:

php artisan test tests/Feature/FinanceWorkspacePhaseFourTest.php --colors=never

Result: 2 tests passed, 14 assertions.

Covered:

- End-to-end credit-note draft, submit, approve, and issue flow.
- Invoice credit balance and status recalculation.
- Client-visible issued note state.
- Rejection when requested credit exceeds the remaining invoice balance.

No live provider, refund, bank transfer, webhook, or customer notification was executed.
