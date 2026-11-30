# Production Migrations

Back up and stage-test migrations before deployment. Run one coordinated `php artisan migrate --force` per release. Never use `migrate:fresh`, `migrate:reset`, or blind rollback in production. Prefer backward-compatible schema changes and keep the prior release compatible with the current schema.
