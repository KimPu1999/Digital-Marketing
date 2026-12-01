#!/usr/bin/env bash
set -euo pipefail

base_url="${SMOKE_BASE_URL:?set SMOKE_BASE_URL, for example https://staging.example.com}"
api_url="${SMOKE_API_URL:-$base_url/api}"
curl --fail --silent --show-error --max-time 15 "$base_url/healthz" >/dev/null
curl --fail --silent --show-error --max-time 15 "$api_url/health" >/dev/null
printf 'Smoke checks passed for configured endpoint (no credentials or response bodies printed).\n'
