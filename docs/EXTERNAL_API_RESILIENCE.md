# External API Resilience

Existing integration records expose connection status and freshness without blocking dashboard loads. Provider-specific timeouts, retries, circuit breakers, and incremental sync must be configured per provider and must not retry financial or publishing mutations blindly.
