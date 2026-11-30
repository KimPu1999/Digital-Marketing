# Testing Architecture

Laravel PHPUnit feature tests are the primary business and API regression layer. Existing phase-specific tests remain grouped by domain. `PhaseThirteenQualityTest` adds cross-cutting QA, route, schema, permission, and isolation checks.

The frontend has no redundant test framework. A Node contract smoke test checks required API/CSRF/session markers and QA route files; ESLint, TypeScript, and the Next production build provide static and integration quality gates. Browser E2E and axe/Lighthouse remain separate follow-up work because no browser runner is configured in the repository.
