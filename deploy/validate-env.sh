#!/usr/bin/env bash
set -euo pipefail

ENV_FILE="${1:-.env}"
TARGET_ENV="${DEPLOY_ENV:-${APP_ENV:-}}"

if [[ ! -f "$ENV_FILE" ]]; then
  echo "Environment file not found: $ENV_FILE" >&2
  exit 1
fi

set -a
# shellcheck disable=SC1090
source "$ENV_FILE"
set +a
TARGET_ENV="${DEPLOY_ENV:-${APP_ENV:-}}"

required=(APP_ENV APP_KEY APP_URL DB_CONNECTION DB_DATABASE FRONTEND_URL CORS_ALLOWED_ORIGINS SESSION_DRIVER QUEUE_CONNECTION CACHE_STORE)
for key in "${required[@]}"; do
  if [[ -z "${!key:-}" ]]; then
    echo "Missing required environment value: $key" >&2
    exit 1
  fi
done

if [[ "$TARGET_ENV" == "production" ]]; then
  [[ "${APP_DEBUG:-true}" != "true" ]] || { echo "APP_DEBUG must be false in production" >&2; exit 1; }
  [[ "${SESSION_SECURE_COOKIE:-false}" == "true" ]] || { echo "SESSION_SECURE_COOKIE must be true in production" >&2; exit 1; }
  [[ "${CORS_ALLOWED_ORIGINS:-}" != *"*"* ]] || { echo "Wildcard credentialed CORS is not allowed" >&2; exit 1; }
  [[ "${QUEUE_CONNECTION:-sync}" != "sync" ]] || { echo "Production requires a supervised queue connection" >&2; exit 1; }
  [[ "${MAIL_MAILER:-log}" != "log" && "${MAIL_MAILER:-array}" != "array" ]] || { echo "Production mail cannot use log or array" >&2; exit 1; }
  [[ "$APP_KEY" != *replace* && "$APP_KEY" != *generate* && "$APP_KEY" != *preserve* ]] || { echo "APP_KEY is still a placeholder" >&2; exit 1; }
fi

echo "Environment validation passed for ${TARGET_ENV:-unknown}; secret values were not printed."
