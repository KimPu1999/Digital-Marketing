# Frontend Optimization

The existing Next.js App Router remains in place. Admin GET calls now deduplicate concurrent identical requests, use bounded retries for safe transient GET failures, and enforce timeouts. Authenticated user restoration is deduplicated while private state is still cleared on logout.
