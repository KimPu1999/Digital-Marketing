# API inventory

## Public

| Method | Route | Purpose | Access |
| --- | --- | --- | --- |
| GET | `/api/health` | Health probe | Public |
| GET | `/api/content/*` | Published services, packages, portfolio, case studies, blog, FAQs, testimonials, SEO | Public; published/visible filters |
| POST | `/api/leads` | Contact intake | Public; validation and throttling |
| POST | `/api/quote-requests` | Quote intake and private attachment handling | Public; validation and throttling |

## Authentication

| Method | Route | Purpose |
| --- | --- | --- |
| GET | `/sanctum/csrf-cookie` | CSRF cookie |
| POST | `/api/auth/login` | Start administrator session |
| GET | `/api/auth/me` | Current administrator |
| POST | `/api/auth/logout` | End session |
| POST | `/api/auth/forgot-password` | Password recovery request |
| POST | `/api/auth/reset-password` | Password reset |

## Admin

Admin routes cover dashboard, leads, quote requests, content resources, publication state, settings, media, navigation, users, roles, and audit logs. They require Sanctum authentication and, where configured, `permission:*` middleware. Content resources additionally use policies for core publishing models.

## Gaps and follow-up

- No client-scoped API exists.
- No commercial quotation, contract, invoice, payment, subscription, expense, campaign, task, appointment, or reporting API exists.
- Add consistent request IDs and structured error envelopes before the API expands into those domains.
- Add explicit API contract tests for every new resource and authorization matrix tests for every role.
