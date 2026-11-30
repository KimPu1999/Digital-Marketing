# Performance Architecture

The app now records sampled API telemetry in the primary database, aggregates slow query fingerprints, exposes protected monitoring endpoints, and keeps security authorization around operational data. High-volume telemetry has a retention command and should move to a metrics store when production volume justifies it.
