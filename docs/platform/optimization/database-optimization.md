# Database optimization

Existing performance metrics use indexed route plus occurred_at, and telemetry retention is scheduled daily. Existing feature migrations add indexes for the tenant/project visibility paths used by the client portal.

No speculative indexes were added in Phase 09: query plans and production cardinalities are required before changing high-write tables. The next measurement step is EXPLAIN on slow-query fingerprints returned by the performance admin endpoint.
