# API contract audit

The frontend uses `frontend/src/lib/admin-api.ts` for admin requests. It sends credentialed requests, obtains the Sanctum CSRF cookie for mutations, retries one expired CSRF token, deduplicates GETs, maps common HTTP errors, and applies bounded timeouts. The contract script verified these markers.

The backend uses typed validation in controllers/form requests, permission middleware, pagination on collection endpoints, audit records for consequential mutations, and JSON envelopes in the newer dashboard/admin surfaces. Finance, AI, BI, security and client portal tests verify important response contracts.

Known contract limitation: some legacy admin controllers return resource collections while newer controllers return `{data: ...}` envelopes. Existing frontend consumers account for both patterns; future API work should standardize new endpoints without breaking legacy clients.
