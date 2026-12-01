# Finance Workspace Phase 06 test evidence

The Phase 06 feature suite covers:

- supplier creation with generated reference and commercial fields;
- pending-verification and approved lifecycle transitions;
- verification actor, timestamp, and notes persistence;
- archived supplier exclusion from default list responses;
- duplicate supplier rejection.

Run from backend:

    php artisan test --filter=FinanceWorkspacePhaseSixTest
