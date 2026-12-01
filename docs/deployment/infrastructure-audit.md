# Infrastructure audit — Final Integration Phase 02

## Current repository findings

- Backend: Laravel 13.17, PHP requirement `^8.3`; local PHP 8.5.6. Existing `backend/Dockerfile` builds PHP-FPM with PostgreSQL and OPcache.
- Frontend: Next.js 16.4.3, React 19.3.0, Node 22 build/runtime, standalone output. Existing `frontend/Dockerfile` is a multi-stage build and runs as the `node` user.
- Database: local/test support uses the existing Laravel configuration; production template targets PostgreSQL. No database engine was changed.
- Auth: Laravel Sanctum SPA cookies with credentialed frontend requests and CSRF renewal. Production requires HTTPS, secure cookies, correct stateful domains and CORS origins.
- Queue/cache/session defaults in the local template are database-backed; production template uses Redis and dedicated queue workers.
- Storage: local private disk exists; production template requires S3/private object storage unless the operator explicitly approves local private storage.
- Existing CI: `.github/workflows/backend.yml` and `frontend.yml` run dependency checks, tests, lint/typecheck, contract checks and the frontend build.
- Before this phase there was no Compose production/staging topology, gateway config, deployment smoke/release scripts, or container artifact workflow.
- Docker is not installed in the current development environment, so image and Compose execution were not claimed as verified.

## Added artifacts

`deployment/compose/` contains production and staging Compose definitions for gateway, frontend, PHP-FPM backend, PostgreSQL, Redis, critical/marketing/AI queues and scheduler. `deployment/nginx/` contains a private-network reverse proxy with request IDs, security headers, API FastCGI routing and frontend proxying. `deployment/scripts/` contains environment validation, smoke test, backup/checksum, gated restore test, gated release, and gated rollback procedures. `.github/workflows/deployment.yml` validates scripts, Compose shape and container builds in CI.

## Architecture decision

The initial target is a single Linux host running Docker Compose. It is provider-neutral and can be hosted on an approved VPS or cloud VM. PostgreSQL and object storage should be managed services when the required recovery objective cannot be met safely on one host. The single host remains a documented single point of failure; this is not presented as zero downtime.

## External configuration requirements

Approved DNS and TLS certificates, a secret manager, PostgreSQL, Redis, private object storage, SMTP, provider OAuth/webhooks, monitoring/alerting, encrypted offsite backup, and a protected deployment environment are required. No credentials, live domains, cloud resources or certificates were added.
