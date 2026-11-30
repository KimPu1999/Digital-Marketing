# Admin performance — Phase 03

## Changes

- Sidebar and theme preferences use `useSyncExternalStore` so browser preferences do not cause hydration mismatches.
- Dashboard result limits remain bounded by the existing API.
- Existing management tables use server-side pagination through Laravel paginator responses.
- API-unavailable errors are handled at the request boundary rather than duplicated in each page.
- No new chart or state-management dependency was added.

## Measurements

No browser performance or database benchmark could be completed because the local Laravel dependencies and PostgreSQL service remain unavailable. Run representative browser and PostgreSQL benchmarks before production claims.
