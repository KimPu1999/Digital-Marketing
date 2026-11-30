# CI/CD Quality Gates

Backend workflow gates: locked Composer install, Composer audit, PHP syntax, isolated PostgreSQL migration, targeted Pint check, PHPUnit with JUnit artifact upload.

Frontend workflow gates: `npm ci`, ESLint, TypeScript, frontend contract smoke test, and Next production build.

Required gates fail on command errors. No `continue-on-error` was added. Browser E2E, accessibility, and production load gates remain absent until their runners and environments are approved.
