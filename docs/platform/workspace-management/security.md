# Security

Tenant IDs are resolved through Laravel route model binding and protected platform middleware. Workspace writes validate a server-known key, reason, expected configuration version, and actor identity. The server computes effective access; the frontend toggle is not a security boundary. Platform security, financial integrity, and tenant isolation are not overrideable through this slice.
