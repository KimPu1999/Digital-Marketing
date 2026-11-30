# Database setup

The project remains configured for PostgreSQL in `.env.example`. Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` to the real local or production values. Credentials are never committed.

For an isolated local smoke test, SQLite can be selected in the local `.env` with an absolute `DB_DATABASE` path. Run `php artisan migrate:status` and `php artisan migrate --seed`; do not use destructive reset commands against shared data.
