# Authentication, CSRF, and Session Fix Report

## Root cause

The browser was receiving Laravel's `XSRF-TOKEN` cookie but the Fetch clients did not copy its decoded value into the `X-XSRF-TOKEN` request header. Stateful Sanctum POST requests could therefore return HTTP 419. The same client also refreshed the CSRF cookie repeatedly when several requests started together.

An independent backend issue made unauthenticated API requests return HTTP 500: Laravel's default guest redirect tried to resolve a web `login` route that does not exist. API guests now receive JSON HTTP 401 responses.

## Changes

- Added a shared CSRF client with credentialed cookie initialization, a ten-second timeout, and concurrent refresh deduplication.
- Added the `X-XSRF-TOKEN` header to admin and platform requests.
- Added one-time CSRF recovery for idempotent requests and login/logout requests. Publishing, password, registration, media, and other mutations are never blindly retried.
- Kept status-specific error messages for 401, 403, 404, 419, 422, 429, 500, and network failures.
- Configured local frontend/API URLs consistently with `127.0.0.1` and trusted both local development origins.
- Kept local sessions on the file driver, with a stable `APP_KEY`, SQLite database, and secure production defaults unchanged.
- Configured API guest redirects to return JSON 401 instead of resolving a missing web login route.
- Added test-only SQLite and Sanctum stateful settings so tests do not require a local PostgreSQL server.
- Removed the unavailable development-only `laravel/pao` dependency and generated `composer.lock` from the reachable Composer mirror.

## Verification

- `GET /api/health`: HTTP 200.
- Unauthenticated `GET /api/auth/me`: HTTP 401 JSON.
- CSRF cookie endpoint: successful response with `XSRF-TOKEN` cookie.
- Login with an invalid account after CSRF initialization: HTTP 422, not HTTP 419.
- Backend tests: 22 passed, 67 assertions.
- Frontend lint, TypeScript check, and production build: passed.

## Startup

```bash
cd "/Users/kimpu/Desktop/Digital Marketing/backend"
composer install
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

In another terminal:

```bash
cd "/Users/kimpu/Desktop/Digital Marketing/frontend"
npm run dev
```

Use `http://127.0.0.1:3000` so the frontend and API use the configured trusted development origins.
