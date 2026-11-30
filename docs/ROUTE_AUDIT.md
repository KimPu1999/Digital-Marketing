# Route Audit

The Laravel route table was inspected with `php artisan route:list`. Public content, auth, client, admin CRM/project/marketing/finance/analytics/security/performance routes are present. Phase 13 added eight protected QA read routes under `/api/admin/qa`.

Every QA route is behind `auth:sanctum`, `administrator`, and the relevant `qa.*` permission. The route contract regression test checks `/api/auth/login`, `/api/admin/qa/dashboard`, and `/api/account/security` middleware.

Known limitation: a complete browser click-through of every frontend route was not run in this environment.
