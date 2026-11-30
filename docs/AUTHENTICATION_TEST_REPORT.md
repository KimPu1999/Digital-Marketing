# Authentication test report

Frontend checks run in this phase: `npm run lint`, `npx tsc --noEmit`, and `npm run build`.

Backend execution is blocked until Composer dependencies are installed; the existing backend test suite cannot boot without `vendor/autoload.php` and its configured test database. Required follow-up checks include registration, duplicate email rejection, admin/customer separation, session logout, reset-token reuse, verification links, status suspension, final-super-admin protection, and rate limiting.
