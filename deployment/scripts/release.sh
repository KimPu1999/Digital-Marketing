#!/usr/bin/env bash
set -euo pipefail

[[ "${RELEASE_APPROVED:-false}" == true ]] || { echo 'Release blocked: explicit RELEASE_APPROVED=true is required in the protected environment.' >&2; exit 1; }
release="${RELEASE_VERSION:?set RELEASE_VERSION to an immutable tag or commit identifier}"
compose_file="${COMPOSE_FILE:-deployment/compose/compose.production.yml}"
./deployment/scripts/validate-environment.sh production
docker compose -f "$compose_file" config >/dev/null
docker compose -f "$compose_file" pull
docker compose -f "$compose_file" run --rm backend php artisan migrate --force
docker compose -f "$compose_file" run --rm backend php artisan auth:sync-permissions
docker compose -f "$compose_file" up -d --remove-orphans
SMOKE_BASE_URL="${SMOKE_BASE_URL:?set SMOKE_BASE_URL}" ./deployment/scripts/smoke-test.sh
printf 'Release %s applied only after explicit approval. Verify monitoring and rollback evidence.\n' "$release"
