# Security verification

Telemetry records route, method, status, timing, and memory only. Exception bodies are not returned by telemetry. Performance endpoints remain permissioned. Client portal project visibility filters by authenticated client ownership and does not use client-controlled IDs as authorization.

The implementation deliberately avoids shared caching of private tenant or finance payloads.
