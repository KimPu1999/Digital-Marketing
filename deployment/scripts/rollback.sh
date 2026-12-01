#!/usr/bin/env bash
set -euo pipefail

[[ "${ROLLBACK_APPROVED:-false}" == true ]] || { echo 'Rollback blocked: explicit ROLLBACK_APPROVED=true is required.' >&2; exit 1; }
previous="${PREVIOUS_RELEASE_VERSION:?set PREVIOUS_RELEASE_VERSION to a verified compatible release}"
export RELEASE_VERSION="$previous"
docker compose -f "${COMPOSE_FILE:-deployment/compose/compose.production.yml}" up -d --no-build --remove-orphans
printf 'Application rollback requested to %s. Database rollback is intentionally not automatic; use reviewed restore or roll-forward procedures.\n' "$previous"
