# Production deployment artifacts

This directory prepares an approval-gated Docker Compose deployment for the existing Laravel API and Next.js application. It does not provision cloud resources, change DNS, create certificates, run production migrations, or deploy automatically.

## Architecture

The initial target is a single Linux host with Docker Compose: Nginx gateway, Next.js frontend, PHP-FPM Laravel backend, PostgreSQL, Redis, dedicated queue workers, and a scheduler. This is intentionally simple for the current workload, but the host is a single failure domain. A managed PostgreSQL/object-storage service is preferred when recovery requirements exceed the host's capabilities.

Public traffic reaches only the gateway on ports 80/443. PostgreSQL, Redis, PHP-FPM, and workers remain on the private Compose network. API and application health are checked before release promotion.

## Safe workflow

1. Copy a non-secret environment template into an approved secret store.
2. Run `deployment/scripts/validate-environment.sh production`.
3. Run `docker compose -f deployment/compose/compose.production.yml config`.
4. Build immutable images tagged by commit/release identifier.
5. Run the existing backend/frontend checks and the staging smoke suite.
6. Obtain explicit human release approval, current backup evidence, restore evidence, and protected-environment authorization.
7. Only then run the reviewed release procedure. `release.sh` refuses to proceed without `RELEASE_APPROVED=true`.

## Known limitations

No live domain, TLS certificate, cloud resource, provider connection, monitoring account, backup destination, or production deployment is claimed by this repository change. A single-host Compose setup does not provide zero downtime by itself.
