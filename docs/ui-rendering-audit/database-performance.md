# Database performance rendering

The database performance page consumes `GET /api/admin/performance/database` and presents the response as a structured operations view:

- connection status, database driver, and open fingerprint count;
- slow-query fingerprint table with query pattern, module, duration, last observed time, and status;
- explicit empty state when no fingerprints are recorded;
- refresh action and server-provided reporting window.

Nested pagination metadata is used for counts and is not dumped into the page. Query details are rendered as readable values rather than raw JSON.
