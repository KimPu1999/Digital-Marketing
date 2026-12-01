# Queue and Scheduler

The Control Center reports counts from `jobs` and `failed_jobs` when those tables exist. It does not retry jobs or claim worker health. Accounting posting, webhook, report, payroll, depreciation, inventory, reconciliation, translation, and consolidation jobs require idempotent handlers, tenant/entity context restoration, bounded retries, and failure review before activation.
