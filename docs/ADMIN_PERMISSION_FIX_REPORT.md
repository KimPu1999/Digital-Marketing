# Admin Authorization Fix Report

## Root cause

The failing protected requests reached Laravel and returned HTTP 403 from `EnsurePermission`. The local SQLite database contained an active, verified `super-admin` account, but only 26 older permission rows. Phase 06 and Phase 07 route permissions had been added to the code seeder without synchronizing the existing database, so requests such as `GET /api/admin/marketing/dashboard` were authenticated but missing `marketing.read`.

The permission seeder also used `sync()` for built-in roles, which could remove existing custom assignments. The repair now uses one registry and non-destructive `syncWithoutDetaching()` for built-in defaults.

## Changes

- Added `PermissionRegistry` and `AuthorizationSynchronizer`.
- Added protected commands for synchronization, inspection, promotion and interactive Super Administrator creation.
- Added complete module/action permission records while preserving route and policy permission names.
- Required active, verified administrator accounts for administrator login.
- Added denied-permission security logging and customer/admin route separation.
- Added custom role CRUD, module permission selection, role history and effective-permission endpoints/UI.
- Protected administrators from changing their own roles/status and protected the final Super Administrator.
- Refreshed CSRF tokens and retried all state-changing requests after HTTP 419.

The live local database was synchronized without a reset. No passwords or credentials were changed.

## Remaining provider or environment work

OAuth provider credentials, production account policy and MFA are environment decisions. They are not fabricated by this fix. The Laravel server must be running on port 8000 and the frontend must use the same local host name for cookie state.
