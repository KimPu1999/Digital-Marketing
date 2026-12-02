# Tenant Management Phase 05 — Audit

## Baseline

- Repository: Laravel 13.17 / PHP 8.3 target, Next.js 16.4.3, React 19.3, TypeScript 5.
- Existing tenant authority: `clients`; existing tenant memberships: `client_memberships`.
- Existing subscription authority: `finance_subscriptions` and existing finance package/pricing tables.
- Existing technical flag authority: `feature_flags`.
- Existing authorization authority: `PermissionRegistry`, roles, and `permission:` middleware.
- Existing audit/security authority: `SecurityAuditService` and `security_events`.
- Existing AI records/services: `AiUsageRecord`, `AiBudgetService`, provider adapters.

## Findings

Before this phase, `PlatformAdminController::showTenant()` returned workspace access as `configuration_required`; there was no authoritative tenant workspace preference table or feature registry. Existing frontend navigation was permission-filtered but not tenant-entitlement-aware. Existing usage APIs were not a Phase 05 resource ledger.

## Baseline evidence

- `git status --short --branch`: clean on `main` before Phase 05 changes.
- Backend tests are runnable through `/usr/local/opt/php/bin/php`; the explicit command and results are recorded in `phase-05-status.md`.
- Frontend lint, TypeScript, and production build evidence is recorded in `phase-05-status.md`.

## Boundary decisions

This milestone adds the missing control-plane foundation without replacing existing finance, tenant, authorization, or AI services. It does not invent historical usage, live add-on purchasing, automatic overage billing, or external AI activation.
