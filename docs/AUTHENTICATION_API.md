# Authentication API

All browser requests use credentialed Laravel session cookies.

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/auth/login` | Administrator login |
| POST | `/api/auth/customer-login` | Customer login |
| POST | `/api/auth/register` | Customer registration; customer role is server assigned |
| POST | `/api/auth/logout` | Invalidate the session |
| GET | `/api/auth/me` | Current authenticated user |
| POST | `/api/auth/forgot-password` | Generic password reset request |
| POST | `/api/auth/reset-password` | Single-use framework reset token |
| GET | `/api/auth/email/verify/{user}` | Signed email verification link |
| POST | `/api/auth/email/resend` | Resend verification for the current user |
| PUT | `/api/auth/profile` | Update profile preferences |
| PUT | `/api/auth/password` | Change password after current-password confirmation |

Responses never include password hashes, reset tokens, or session internals.
