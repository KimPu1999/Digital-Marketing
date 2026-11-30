# Marketing Test Report

`tests/Feature/PhaseSevenMarketingTest.php` covers KPI aggregation with unavailable values, activation approval, SEO keyword/audit safety, email suppression, conversion deduplication, UTM generation, connection-required integrations and automation idempotency. Result: **6 tests, 38 assertions passed**.

The complete Laravel suite also passes: **49 tests, 195 assertions**. Frontend validation passes with ESLint, TypeScript (`npx tsc --noEmit`) and the Next.js production build.

Run with:

```bash
cd backend
PATH=/usr/local/opt/php/bin:$PATH php artisan test --filter=PhaseSevenMarketingTest
```

Full backend verification:

```bash
PATH=/usr/local/opt/php/bin:$PATH php artisan test --compact
```
