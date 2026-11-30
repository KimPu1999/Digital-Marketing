# CORS Configuration

CORS uses the comma-separated `CORS_ALLOWED_ORIGINS` environment value, allows credentials for the configured frontend, and covers API and Sanctum CSRF paths. Production should use exact HTTPS origins and should not use a wildcard with credentials.
