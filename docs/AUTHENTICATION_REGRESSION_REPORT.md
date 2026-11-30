# Authentication Regression Report

Existing auth tests pass for administrator login/logout, active verified account checks, customer access, protected admin routes, session/security controls, and invalid authorization. The frontend client preserves credentialed requests, CSRF initialization, and one 419 recovery attempt.

Browser cookie persistence and real cross-origin Sanctum behavior remain not verified locally. Production requires explicit `APP_URL`, stateful domains, secure cookie, CORS, and HTTPS configuration.
