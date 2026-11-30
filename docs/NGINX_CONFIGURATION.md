# Nginx Configuration

Nginx must serve the frontend runtime/static assets and route `/api` to Laravel's `backend/public` through PHP-FPM. Protect `.env`, `vendor`, storage internals, logs, and private files. Configure request size/timeouts, compression, access/error logs, and security headers.

A host-specific server block is intentionally not committed because the final domains and PHP-FPM socket are unknown.
