# Phase 19 — Security, Compliance, Data Governance & Disaster Recovery

## Delivered

Phase 19 extends the existing security identity foundation with a governed operational layer:

- Secret-safe API credential lifecycle: hashed tokens, prefixes, scopes, expiry, revocation, and audit events. The raw token is returned only at creation.
- Privacy request register for access, export, rectification, deletion, restriction, and objection workflows, with due dates and completion state.
- Compliance control and evidence register with framework/control keys, owners, status, evidence references, checksums, and timestamps.
- Security risk register with validated likelihood/impact values and calculated risk score.
- Data inventory with system ownership, classification, lawful-basis, processing-purpose, retention, and lifecycle status.
- Disaster recovery plans with RTO/RPO targets, runbook text, review dates, and scheduled recovery drills.
- Security Center navigation for API credentials, privacy requests, compliance controls, risks, data inventory, and recovery plans.

## API and permissions

Governance endpoints are under `/api/admin/security/governance` and use the existing administrator and security dashboard gates plus dedicated permissions:

`security.credentials.manage`, `security.privacy.manage`, `security.compliance.manage`, `security.risk.manage`, `security.data.manage`, and `security.dr.manage`.

## Verification

- Focused Phase 19 feature tests: 3 passed, 17 assertions.
- Migration dry-run completed successfully.
- PHP syntax checks passed for the new controller, migration, and routes.

## Deliberate limitations

This phase records and governs security operations; it does not claim that an external backup provider, SIEM, WebAuthn provider, KMS, DLP engine, or notification provider is configured. Existing backup records remain honest provider/status records, and recovery drills are scheduled metadata until an environment-specific runbook executor is connected. Automated retention deletion, cloud restore execution, and formal regulatory certification remain deployment work.
