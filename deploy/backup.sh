#!/usr/bin/env bash
set -euo pipefail

[[ "${CONFIRM_BACKUP:-}" == "YES" ]] || { echo "Backup requires CONFIRM_BACKUP=YES" >&2; exit 1; }
BACKUP_DIR="${BACKUP_DIR:?Set BACKUP_DIR to an off-server or mounted protected location}"
DB_CONNECTION="${DB_CONNECTION:?Set DB_CONNECTION}"
mkdir -p "$BACKUP_DIR"
umask 077
timestamp="$(date -u +%Y%m%dT%H%M%SZ)"

case "$DB_CONNECTION" in
  pgsql) pg_dump --no-owner --no-privileges --file="$BACKUP_DIR/northstar-$timestamp.sql" "${DB_DATABASE:?Set DB_DATABASE}" ;;
  mysql) mysqldump --single-transaction --routines --triggers "${DB_DATABASE:?Set DB_DATABASE}" > "$BACKUP_DIR/northstar-$timestamp.sql" ;;
  *) echo "Unsupported backup driver: $DB_CONNECTION" >&2; exit 1 ;;
esac

echo "Database backup created at $BACKUP_DIR/northstar-$timestamp.sql; verify and copy it off-server before treating it as durable."
