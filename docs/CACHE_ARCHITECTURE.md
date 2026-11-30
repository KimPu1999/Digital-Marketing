# Cache Architecture

The local cache store is file-based. Performance APIs report the configured store and health, while hit rate remains unavailable because no cache hit/miss instrumentation exists. Authorization decisions are never served from a stale public cache.
