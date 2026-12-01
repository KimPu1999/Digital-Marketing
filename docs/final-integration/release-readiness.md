# Release readiness

## Local gates

Authentication/RBAC, tenant isolation, financial calculations, AI guardrails, BI metric validation, dashboard workflows, settings validation, frontend lint/typecheck/build, contract checks, and the complete local backend suite are verified.

## Release blockers

- Production provider credentials and verified OAuth/webhook callbacks.
- Private object storage and controlled download verification.
- Queue worker, scheduler, SMTP, monitoring and alert delivery evidence.
- Backup coverage and isolated restore drill with measured RPO/RTO.
- Production database migration rehearsal and rollback evidence.
- Human release approval for the target environment.

Decision: **not production-ready yet**. This is an evidence-based environment gate, not a code test failure.
