#!/usr/bin/env bash
set -euo pipefail

DEPLOY_ENV="${DEPLOY_ENV:-staging}"
DRY_RUN="${DRY_RUN:-true}"
APP_ROOT="${APP_ROOT:-$(pwd)}"
ENV_FILE="${ENV_FILE:-$APP_ROOT/backend/.env}"

if [[ "$DEPLOY_ENV" == "production" && "${CONFIRM_PRODUCTION_DEPLOY:-}" != "YES" ]]; then
  echo "Production deployment requires CONFIRM_PRODUCTION_DEPLOY=YES" >&2
  exit 1
fi
[[ -d "$APP_ROOT/backend" && -d "$APP_ROOT/frontend" ]] || { echo "APP_ROOT must contain backend and frontend" >&2; exit 1; }

"$APP_ROOT/deploy/validate-env.sh" "$ENV_FILE"

if [[ "$DRY_RUN" == "true" ]]; then
  echo "Dry run only. Would build frontend, install locked backend dependencies, run migrations, optimize Laravel, and restart workers for $DEPLOY_ENV."
  exit 0
fi

cd "$APP_ROOT/backend"
composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan auth:sync-permissions
php artisan queue:restart || true

cd "$APP_ROOT/frontend"
npm ci
npm run lint
npx tsc --noEmit
npm run build

echo "Application build completed for $DEPLOY_ENV. Web server and process supervisor reload remain host-specific operations."
