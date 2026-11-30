# Test Environment Setup

Backend tests use `backend/.env.testing.example` as the safe reference: SQLite `:memory:`, array session/cache, synchronous queue, array mailer, disabled performance capture, and no provider credentials. PHPUnit independently sets the same isolated defaults in `backend/phpunit.xml`.

```bash
cd backend
cp .env.testing.example .env.testing
PATH=/usr/local/opt/php/bin:$PATH php artisan test --no-coverage
```

Frontend setup:

```bash
cd frontend
npm ci
npm run test:contract
npm run lint
npx tsc --noEmit
npm run build
```

Use PostgreSQL only through the isolated CI service. Never run `migrate:fresh` or `migrate:reset` against local development or production.
