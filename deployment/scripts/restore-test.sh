#!/usr/bin/env bash
set -euo pipefail

dump="${1:?usage: restore-test.sh /private/path/backup.dump}"
target="${RESTORE_TARGET_DATABASE_URL:?set RESTORE_TARGET_DATABASE_URL to an isolated disposable database}"
[[ -f "$dump" ]] || { echo 'Backup file does not exist.' >&2; exit 1; }
[[ "${ALLOW_RESTORE_TEST:-false}" == true ]] || { echo 'Set ALLOW_RESTORE_TEST=true after approving the isolated restore target.' >&2; exit 1; }
pg_restore --dbname="$target" --no-owner --exit-on-error --single-transaction "$dump"
printf 'Isolated restore command completed. Measure row checks, application smoke tests, and elapsed time before recording evidence.\n'
