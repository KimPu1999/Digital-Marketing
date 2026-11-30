#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:?Set BASE_URL to the deployed HTTPS origin}"
API_URL="${API_URL:-$BASE_URL/api}"

curl --fail --silent --show-error --max-time 15 "$BASE_URL/" >/dev/null
health="$(curl --fail --silent --show-error --max-time 15 "$API_URL/health")"
[[ "$health" == *'"status":"ok"'* ]] || { echo "Health response did not report ok" >&2; exit 1; }
echo "Public homepage and API health checks passed for $BASE_URL."
