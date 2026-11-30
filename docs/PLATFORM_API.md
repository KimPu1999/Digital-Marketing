# Platform API — Phase 02

The existing API contract is documented in [API_INVENTORY.md](./API_INVENTORY.md) and [api.md](./api.md). Phase 02 frontend changes continue to use the existing public content and form endpoints.

## Current frontend behavior

- Public content requests use `NEXT_PUBLIC_API_URL` and `cache: no-store` for client hooks.
- Content hooks retain a clearly labeled preview fixture when the API is unavailable.
- Form requests surface validation errors and now return a clear API-unavailable message instead of raw browser `Failed to fetch` text.
- Admin requests use credentials, initialize the Sanctum CSRF cookie, and preserve server-side authorization.

## Required next API work

Add public navigation/settings endpoints, team and page resources, consultation availability, newsletter subscriptions, and a cache invalidation strategy for published content. Add request cancellation/deduplication before expanding the number of homepage collections.
