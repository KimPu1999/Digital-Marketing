# Security Architecture

The application uses Laravel Sanctum stateful authentication, server-side sessions, explicit administrator middleware, named permissions, model policies, private file routes, and centralized audit records. Phase 11 adds a security event layer without replacing the existing authorization layer.

Security records are append-oriented where possible. Controllers validate input, permission middleware protects route families, and response resources omit credentials and token material.
