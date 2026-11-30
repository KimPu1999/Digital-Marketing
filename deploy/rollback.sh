#!/usr/bin/env bash
set -euo pipefail

CURRENT_LINK="${CURRENT_LINK:?Set CURRENT_LINK to the release symlink}"
PREVIOUS_RELEASE="${PREVIOUS_RELEASE:?Set PREVIOUS_RELEASE to a verified compatible release}"

[[ -d "$PREVIOUS_RELEASE" ]] || { echo "Previous release does not exist" >&2; exit 1; }
[[ "${CONFIRM_ROLLBACK:-}" == "YES" ]] || { echo "Rollback requires CONFIRM_ROLLBACK=YES" >&2; exit 1; }

ln -sfn "$PREVIOUS_RELEASE" "$CURRENT_LINK"
if [[ -x "$CURRENT_LINK/backend/artisan" ]]; then
  (cd "$CURRENT_LINK/backend" && php artisan optimize:clear && php artisan queue:restart || true)
fi
echo "Application release link rolled back. Database rollback was not attempted; assess schema compatibility separately."
