# Test evidence

Executed from the repository:

- `frontend`: `npm run test:contract` — passed; CSRF/session/retry markers verified.
- `backend`: `php artisan test` — passed: 119 tests, 621 assertions, 38.96 seconds.
- `frontend`: `npm run lint` — passed.
- `frontend`: `npx tsc --noEmit` — passed.
- `frontend`: `npm run build` — passed; Next production build generated 92 routes.
- `backend`: `php artisan route:list --json` — 595 routes registered, 513 admin API routes.
- `git diff --check` — passed.

Browser E2E, load tests, real provider tests, restore drills, and production deployment tests were not claimed because those environments were not available.
