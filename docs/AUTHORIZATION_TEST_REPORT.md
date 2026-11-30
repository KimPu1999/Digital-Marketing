# Authorization Test Report

The authorization regression suite verifies:

- stale permission synchronization and preservation of custom assignments;
- active and verified administrator login;
- 401 for unauthenticated requests and 403 for authenticated staff without the required permission;
- Super Administrator access to protected marketing routes;
- custom role creation/editing and role audit history;
- self-role/status protection.

Run the focused suite:

```bash
PATH=/usr/local/opt/php/bin:$PATH php artisan test --filter=AdminAuthorizationFixTest --compact
```

The complete Phase 01–07 suite should also be run before release:

```bash
PATH=/usr/local/opt/php/bin:$PATH php artisan test --compact
```

Frontend verification: ESLint, `npx tsc --noEmit`, and `npm run build` all passed. Final backend verification: **53 tests, 211 assertions passed**. Focused authorization verification: **4 tests, 16 assertions passed**.
