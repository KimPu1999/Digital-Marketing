# Request Deduplication

`frontend/src/lib/admin-api.ts` coalesces concurrent GET/HEAD requests by method, API origin, and path. Mutations are never automatically retried. CSRF refresh remains shared through the existing promise guard.
