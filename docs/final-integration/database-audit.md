# Database audit

The project uses additive Laravel migrations and `RefreshDatabase` in feature tests. Current domain tables cover identity/RBAC, CRM, projects, marketing, finance, analytics/attribution, AI, security/governance, commerce, operations and dashboard layers.

Recent additive integration migrations include BI dashboard versions and scoped platform settings. No destructive reset, key regeneration, or production database wipe was used. The full test suite migrated the schema successfully.

Production follow-up: run migrations with the deployment release procedure, take a verified backup before rollout, and validate PostgreSQL-specific indexes/JSON behavior in the target environment.
