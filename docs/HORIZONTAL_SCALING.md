# Horizontal Scaling Strategy

The selected incremental architecture keeps Laravel as a modular monolith:

1. Put multiple stateless API/frontend instances behind a trusted reverse proxy or managed load balancer.
2. Use one authoritative managed PostgreSQL primary for transactional writes.
3. Move sessions, cache, rate limits, locks, and queues to authenticated shared Redis when production traffic justifies it.
4. Store durable private/public files in object storage rather than application-local ephemeral disks.
5. Run critical, default, and long-running worker pools separately with bounded concurrency.

Kubernetes, active-active writes, and microservices are not selected without measured workload or operational requirements. Migration gates are shared APP_KEY, explicit trusted proxies, shared cache/session namespaces, backward-compatible migrations, graceful worker draining, and load-tested health/readiness behavior.

