# Phase 06 Test Report

## Backend

`tests/Feature/PhaseSixProjectManagementTest.php` covers:

- won opportunity project creation and template task cloning;
- rejection of unwon and duplicate opportunities;
- membership-based access scope;
- dependency cycle rejection and blocked task completion;
- timer overlap prevention and timesheet approval;
- project completion guards.

Result: **6 tests passed, 28 assertions passed**.

The Laravel suite should be run with the repository PHP binary when PHP is not on the shell PATH:

```bash
PATH=/usr/local/opt/php/bin:$PATH php artisan test
```

## Frontend

The Phase 06 validation completed with `npm run lint`, `npx tsc --noEmit` after build-generated types were available, and `npm run build`.

## Manual checks still recommended

Run the Laravel server on port 8000, sign in through the existing admin login, open `/admin/projects`, open a project detail page, and verify the browser session can load dashboard and detail API calls. Upload and download tests should be repeated with production storage configuration.
