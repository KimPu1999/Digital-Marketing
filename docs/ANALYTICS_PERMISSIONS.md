# Analytics Permissions

Phase 10 permissions are registered in `PermissionRegistry` and synchronized with `php artisan auth:sync-permissions`. Admin endpoints require Sanctum, administrator status, and the applicable analytics permission. Finance and employee-sensitive analytics are not granted to ordinary staff automatically.
