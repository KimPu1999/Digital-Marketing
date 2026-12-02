# System monitoring

Available checks are liveness, readiness, database connectivity, cache probe, storage writability, process memory, disk free space, queue backlog, failed jobs, scheduler runs, API metrics, web vitals, and configurable alerts.

Unavailable values are intentionally returned as null or an explicit status: CPU, cache hit rate, worker heartbeat, and controlled benchmark results require deployment instrumentation not present in this workspace.
