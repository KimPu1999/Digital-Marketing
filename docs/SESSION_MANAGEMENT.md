# Session Management

Successful browser logins create a security session record with a hash of the session identifier, device label, IP, user agent, and last activity. The identifier is never returned. Authorized users can list and revoke sessions; revoked tracked sessions are rejected by the security-session middleware.
