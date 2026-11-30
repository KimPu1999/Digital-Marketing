# Phase 07 — Marketing Workspace Report

Phase 07 adds a local-first marketing management workspace on top of the existing CRM and project domains.

## Implemented and locally verifiable

- Campaign CRUD, search, pagination, duplication, archive/restore and controlled lifecycle.
- Campaign objectives, channels, members, budgets, revisions, activities, approvals and metric records.
- KPI dashboard with CTR, CPC, CPM, CPA, conversion rate and ROAS formulas that return `null` when source data is unavailable.
- SEO project and keyword management, manual rank records and SSRF-safe audit request intake.
- Social post drafts, platform metadata and explicit provider-required publishing behavior.
- Consent-aware email subscribers, suppression records, templates and draft email campaigns.
- Conversion event deduplication by provider event identity and UTM link generation.
- Marketing audiences, experiments, automation definitions and idempotent queued execution records.
- Integration connection states, sync logs, webhook signature verification and deduplicated webhook events.
- Marketing report records with approval-gated publication.
- Permission-aware Next admin navigation and workspace views.

## Provider blockers

No OAuth secrets, provider developer accounts, advertising accounts, Search Console properties, GA4 properties, social accounts or mail delivery credentials were available in the repository. External synchronization and publication therefore remain connection-required states. The implementation does not invent metrics, connected accounts, successful publication or advertising spend.

## Environment and startup

Copy `backend/.env.example` to `backend/.env`, configure the existing database/session variables, generate `APP_KEY`, and optionally set `MARKETING_WEBHOOK_SECRET`. Start Laravel with `PATH=/usr/local/opt/php/bin:$PATH php artisan serve --host=127.0.0.1 --port=8000`; start Next with `npm run dev` in `frontend`. Run `php artisan queue:work` for existing database queue notifications and `php artisan schedule:work` when scheduled jobs are enabled.

## Verification

- Phase 07 feature tests: 6 tests, 38 assertions passed.
- Full Laravel suite: 49 tests, 195 assertions passed.
- Frontend ESLint, TypeScript and Next.js production build passed.
- Frontend marketing routes are covered by the production build, lint and TypeScript checks.
