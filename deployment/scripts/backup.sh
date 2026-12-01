#!/usr/bin/env bash
set -euo pipefail

: "${PGHOST:?set PGHOST}"; : "${PGPORT:?set PGPORT}"; : "${PGDATABASE:?set PGDATABASE}"; : "${PGUSER:?set PGUSER}"; : "${PGPASSWORD:?set PGPASSWORD in a secret store}"
backup_dir="${BACKUP_DIR:?set BACKUP_DIR to a private mounted directory}"
mkdir -p "$backup_dir"
timestamp="$(date -u +%Y%m%dT%H%M%SZ)"
output="$backup_dir/${PGDATABASE}-${timestamp}.dump"
umask 077
pg_dump --format=custom --no-owner --file "$output" "$PGDATABASE"
sha256sum "$output" > "$output.sha256"
printf 'Created encrypted-storage-ready database dump and checksum: %s\n' "$output"
if [[ -n "${BACKUP_UPLOAD_COMMAND:-}" ]]; then
  echo 'BACKUP_UPLOAD_COMMAND is intentionally not evaluated automatically; upload through the approved backup agent.' >&2
fi
