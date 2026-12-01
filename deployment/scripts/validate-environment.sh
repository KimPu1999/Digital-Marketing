#!/usr/bin/env bash
set -euo pipefail

environment="${1:-${APP_ENV:-local}}"
required=(APP_KEY APP_URL FRONTEND_URL CORS_ALLOWED_ORIGINS SANCTUM_STATEFUL_DOMAINS DB_CONNECTION DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD QUEUE_CONNECTION CACHE_STORE FILESYSTEM_DISK MAIL_MAILER)
for key in "${required[@]}"; do
  value="${!key-}"
  [[ -n "$value" ]] || { printf 'Missing required setting: %s\n' "$key" >&2; exit 1; }
done

[[ "$environment" != "production" || "${APP_DEBUG:-false}" != "true" ]] || { echo 'APP_DEBUG must be false in production.' >&2; exit 1; }
[[ "$environment" != "production" || "$APP_KEY" != *REPLACE* ]] || { echo 'Replace the production APP_KEY using the approved secret store.' >&2; exit 1; }
[[ "$environment" != "production" || "$APP_URL" == https://* ]] || { echo 'Production APP_URL must use HTTPS.' >&2; exit 1; }
[[ "$environment" != "production" || "$FRONTEND_URL" == https://* ]] || { echo 'Production FRONTEND_URL must use HTTPS.' >&2; exit 1; }
[[ "$QUEUE_CONNECTION" != sync ]] || { echo 'Synchronous queues are not allowed for production.' >&2; exit 1; }
[[ "$CACHE_STORE" != array ]] || { echo 'Array cache is not allowed for production.' >&2; exit 1; }
[[ "$FILESYSTEM_DISK" != local || "${ALLOW_LOCAL_PRIVATE_STORAGE:-false}" == true ]] || { echo 'Production local storage requires explicit ALLOW_LOCAL_PRIVATE_STORAGE=true.' >&2; exit 1; }
printf 'Environment validation passed for %s (secret values were not printed).\n' "$environment"
