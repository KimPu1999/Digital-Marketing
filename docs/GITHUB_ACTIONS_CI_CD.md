# GitHub Actions CI/CD

Existing backend/frontend workflows install lockfiles and run tests/builds. Phase 13 added Composer audit, isolated PostgreSQL migration, targeted style, JUnit artifact upload, frontend contract checks, and required static/build gates. Production deployment should be a manually approved workflow using protected environment secrets; no live deployment workflow was executed.
