# System architecture — Phase 01

## Runtime shape

```text
Browser
  ├─ Next.js platform site :3000
  │    ├─ public routes and forms
  │    └─ admin control center
  └─ Laravel API :8000
       ├─ public published content
       ├─ lead and quote intake
       ├─ Sanctum session authentication
       └─ permission-protected admin API
            ├─ PostgreSQL
            ├─ queue worker
            ├─ configured filesystem
            └─ configured mail provider
```

## Boundaries

- Public content is read-only and must return only published, visible records.
- Admin access is session-based through Sanctum. Authorization is enforced in Laravel middleware and policies; frontend navigation is only a usability layer.
- Lead and quote data is private and is accessed only by authorized admin roles.
- Quote attachments use a private disk. Media assets use the configured media disk and are controlled through the media API.
- The future client portal should be a separate authenticated surface sharing identity and authorization primitives with the admin API, while keeping client records, project visibility, documents, approvals, and invoices behind client-scoped policies.

## Data flow

1. Next.js requests public content from `/api/content/*` and renders CMS data when available.
2. If the API is unreachable, development-only preview fixtures keep public page development usable. Production should fail visibly or use a reviewed cache.
3. Admin login obtains the Sanctum CSRF cookie, posts credentials to `/api/auth/login`, and uses the session cookie for subsequent requests.
4. Public forms post validated data to `/api/leads` or `/api/quote-requests`. The backend deduplicates, persists, and queues notifications.
5. Admin mutations write through Laravel requests/controllers and record audit metadata.

## Proposed client portal boundary

Add a client role and client membership model before exposing portal routes. A client user must be linked to one or more client organizations, and every portal query must scope through that membership. Initial portal resources should be projects, milestones/tasks, approved reports, documents, quotations, invoices, and messages. Files should be private and delivered through authorized temporary URLs. Do not reuse admin permissions for client access.

## Operational requirements

Use PostgreSQL in development and production, commit `composer.lock`, run a supervised queue worker, configure HTTPS and secure cookies, set exact CORS origins, use a secret manager, monitor `/up` and `/api/health`, and maintain backups with restore drills.
