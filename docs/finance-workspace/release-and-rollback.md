# Release and Rollback

Phase 15 is additive and introduces no migration. Release should run backend migration compatibility checks, the finance test filter, frontend lint/type/build checks, and a staging smoke test of `/api/admin/finance/control-center` with a least-privilege account. Rollback is a code release rollback using the existing deployment procedure; do not reset databases or replay financial effects. Live providers and payment execution remain disabled.
