# Health Checks

`/api/health` is a minimal liveness response. The protected `/api/admin/performance/health` endpoint checks readiness, database connectivity, cache access, storage writability, queue configuration, process memory, and available disk space without exposing credentials.
