# Deployment runbook

These scripts prepare a Laravel/Next.js release without connecting to a host. `deploy.sh` defaults to a dry run and production requires `CONFIRM_PRODUCTION_DEPLOY=YES`. Secrets must come from the host or CI environment, never from this repository.

```bash
DEPLOY_ENV=staging deploy/validate-env.sh backend/.env
DEPLOY_ENV=staging deploy/deploy.sh
BASE_URL=https://staging.example.test API_URL=https://staging-api.example.test/api deploy/smoke-test.sh
```

Rollback, backups, and live deployment require explicit environment values and confirmation flags. Database rollback is intentionally not automated.
