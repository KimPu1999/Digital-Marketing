# Partner API Notes

All partner routes are under `/api/partner`. Registration and login are public and rate-limited by the existing route middleware. Workspace routes require a Sanctum bearer token with the `partner` ability.

Admin partner operations are under `/api/admin/partners` and retain the existing permission middleware for partner management, commission management, and payout approval/execution.

