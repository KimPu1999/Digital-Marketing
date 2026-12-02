# Getting Started

Northstar now includes an evidence-based setup dashboard at `http://localhost:3000/admin/getting-started`.

The dashboard reads the protected Laravel endpoint `GET /api/admin/getting-started`. It reports only records and permissions visible to the signed-in administrator. It does not create demo records, infer completion from navigation, or enable live payments.

## Local startup

Backend requirements are PHP 8.3+, Composer 2+, and PostgreSQL 15+ (or the repository's configured local SQLite environment). From the repository root:

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8000
```

In a second terminal:

```bash
cd frontend
npm install
npm run dev
```

Open `http://localhost:3000/admin/login`. Administrator credentials must be provisioned through the configured `app:create-admin` flow or an approved existing account; this repository does not document or invent a default password.

## Recommended order

1. Register and submit the business at `/register/business`.
2. Review the business in the platform tenant/workspace screens.
3. Configure legal entity, accounting book, chart of accounts, financial period, and bank registry.
4. Publish a service, create a client, and create the first project.
5. Invite employees, upload a document, create a quotation, and issue an invoice through their existing authorized modules.
6. Use the setup dashboard to re-check evidence and resolve remaining requirements.

See the role guides and `first-business-workflow.md` for route-level instructions.
