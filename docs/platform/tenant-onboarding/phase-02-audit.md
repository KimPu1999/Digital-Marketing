# Tenant Management Phase 02 — Repository Audit

Date: 2026-12-01

## Existing authoritative capabilities

- User already implements Laravel email verification with signed URLs and MustVerifyEmail.
- AuthController already provides registration, customer login, verification resend, password reset, and profile/security endpoints.
- Client is the current tenant-like authoritative record used by the platform tenant management surface.
- ClientMembership is the existing customer membership model; this phase does not introduce a competing tenant or membership model.
- Published plans are stored in packages; finance-specific price versions are stored in finance_package_prices.
- Phase 01 platform tenant routes are under /api/admin/platform/tenants and are protected by administrator and platform permissions.
- Session authentication uses the existing Sanctum/web session integration used by the frontend API client.

## Gaps found before this milestone

- There was no owner-scoped business registration record or resumable registration status.
- The public account form did not collect a business registration profile or subscription choice.
- There was no server-side plan-selection snapshot to prevent client-supplied price tampering.
- There were no onboarding status/task/provisioning-status endpoints.
- Platform review, owner invitations, idempotent provisioning, legal-entity initialization, workspace entitlements, billing activation, and recovery workers remain separate milestones.

## Safety boundaries

- Registration is not tenant activation.
- Email verification proves control of the email address only.
- A selected paid plan is a pending commercial choice; no payment, paid subscription, or external infrastructure is activated.
- Prices are re-read from the published package/finance price registry on the server.
- Passwords, verification links, and tokens are not copied into registration snapshots.
