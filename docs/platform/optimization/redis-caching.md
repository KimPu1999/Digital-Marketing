# Redis and caching

Redis is supported by configuration (CACHE_STORE=redis) but is not enabled or verified by this repository change. The application default remains database cache, which is safer for local reproducibility.

No tenant-private API payloads were added to a shared cache. The only Phase 09 request reuse is an in-memory, same-tab, same-path in-flight promise and it is discarded when the request settles.
