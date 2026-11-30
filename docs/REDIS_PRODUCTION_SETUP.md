# Redis Production Setup

Redis is optional locally and is proposed for production cache, queue, rate-limit, and distributed locks. If enabled, restrict it to a private network, require authentication/TLS where supported, separate cache/queue namespaces, set memory/eviction policy, and verify connectivity before switching sessions or queues.
