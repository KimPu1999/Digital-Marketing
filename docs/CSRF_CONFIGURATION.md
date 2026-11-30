# CSRF Configuration

The frontend requests the Sanctum CSRF cookie before state-changing requests and retries once after a 419 response. Session regeneration occurs after login and password change. CSRF is not disabled to work around token errors.
