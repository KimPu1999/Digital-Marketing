# Tenant Security Phase 07 — Audit

## Existing authorities

- Authentication uses Laravel Sanctum and the existing `AuthController`.
- Session evidence and revocation use `security_sessions`, `SecurityAuditService`, and `EnsureSecuritySession`.
- MFA uses encrypted `security_mfa_methods` and hashed `security_mfa_recovery_codes`.
- Security events, incidents, findings, backup records, restore verifications, and security settings already exist.
- Tenant lifecycle is owned by `clients.status` and existing platform tenant routes.

## Findings

The security center already exposed global metrics and controls, but tenant suspension/restoration/archive transitions were direct status updates without an optimistic lifecycle version, tenant-scoped lifecycle ledger, suspension impact preview, or member-session revocation. This phase strengthens that existing lifecycle seam without creating another authentication or authorization system.

## Baseline evidence

Existing security and growth tests were retained. New Phase 07 tests cover impact preview, session revocation, lifecycle evidence, preservation, and stale-version rejection.
