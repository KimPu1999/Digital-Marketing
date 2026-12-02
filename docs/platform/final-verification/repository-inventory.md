# Repository inventory

| Area | Actual location | Evidence |
|---|---|---|
| Laravel API | backend/app, backend/routes/api.php | 737 registered routes |
| Next frontend | frontend/src/app, frontend/src/components | app-router route inventory |
| Database | backend/database/migrations | migration status checked |
| Auth/RBAC | Sanctum, EnsureAdministrator, EnsurePermission, PermissionRegistry | permission tests and sync command |
| Finance | backend/app/Services, backend/app/Http/Controllers/Api | finance feature tests |
| Performance | PerformanceTelemetry, AdminPerformanceController | PhaseTwelvePerformanceTest |
| CI | .github/workflows | backend/frontend/deployment workflows |
| Deployment | deployment/, deploy/ | compose, release, smoke, backup, rollback scripts |
