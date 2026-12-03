# Phase 18 Mobile Foundation Report

## Scope

This increment establishes the first production-oriented mobile foundation for the Laravel/Flutter stack. It does not claim the full enterprise mobile surface, native release signing, or provider integrations.

## Implemented

- Sanctum personal-access-token support for mobile authentication.
- `POST /api/mobile/v1/auth/login` with customer/admin area validation, active-account checks, device naming, and mobile ability scoping.
- `GET /api/mobile/v1/me`, `POST /api/mobile/v1/auth/logout`, and `GET /api/mobile/v1/workspaces`.
- `GET /api/mobile/v1/app-config` for environment/API version metadata.
- Explicit bearer-token enforcement on protected mobile endpoints; a browser session cannot substitute for a mobile token.
- Workspace isolation through active/verified `client_memberships`, with platform permission handling for authorized cross-workspace users.
- Flutter shell with Dio networking, secure token storage, restore-on-launch, login, logout, and a workspace-aware dashboard placeholder.

## Key files

- `backend/app/Http/Controllers/Api/MobileAuthController.php`
- `backend/database/migrations/2026_12_03_000100_create_mobile_auth_tokens.php`
- `backend/routes/api.php`
- `mobile/lib/main.dart`
- `mobile/lib/core/network/api_client.dart`
- `mobile/lib/core/security/session_store.dart`
- `mobile/pubspec.yaml`
- `backend/tests/Feature/PhaseEighteenMobileTest.php`

## API contract

Login request:

```json
{
  "email": "customer@example.com",
  "password": "••••••••",
  "area": "customer",
  "device_name": "Kim's iPhone"
}
```

Successful login returns a bearer token and serialized user data. Store the token only in the platform secure-storage implementation. Send it as `Authorization: Bearer <token>` for `/me` and `/workspaces`; call `/auth/logout` when the user signs out.

## Security and tenant isolation

- Passwords are verified server-side; the mobile client never stores them.
- Mobile tokens are separate from web sessions and are revocable.
- Protected mobile routes require a live Sanctum personal access token, not merely an authenticated browser session.
- Non-platform users can see only clients linked through active/verified memberships or their own client record.
- No client-selected workspace identifier is trusted by the current API; workspace selection should be added together with server-side authorization checks for every workspace-scoped endpoint.

## Verification

Verified:

- `php artisan test --filter=PhaseEighteenMobileTest` — 2 tests passed, 10 assertions.
- Mobile route registration and PHP syntax checks.

Not verified in this environment:

- `flutter analyze`, `flutter test`, Android builds, iOS builds, simulator/device testing, push notifications, biometric unlock, offline synchronization, deep links, and release signing. The Flutter and Dart SDKs are not installed here; only Xcode command-line tooling is present.

## Follow-up required for enterprise completion

- Run `flutter create .` inside `mobile/` on a machine with Flutter installed to generate Android/iOS host projects.
- Add complete customer/admin navigation and feature screens backed by existing portal/admin APIs.
- Add MFA/challenge flows, device/session management, biometrics, push-token registration, deep links, offline cache/sync, crash reporting, and accessibility/device-matrix QA.
- Add workspace switching and workspace-scoped API contracts before exposing multi-workspace mutations.
