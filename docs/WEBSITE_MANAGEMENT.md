# Website management — Phase 02

## Implemented management surfaces

The admin site currently manages published content resources, packages, portfolio projects, case studies, blog posts/categories, testimonials, FAQs, media, settings groups, navigation, administrator users, roles, and audit logs. Each existing surface uses real API calls, server-side permission checks, loading/error states, and publication controls where the backend supports them.

## Supported settings groups

`general`, `appearance`, `hero`, `homepage_sections`, `footer`, `seo`, and `contact` are validated by Laravel. Homepage sections use a fixed allowlist so administrators cannot store executable page definitions or arbitrary HTML.

## Not exposed as placeholder screens

Pages, announcements, banners, team members, clients/partners, blog tags, consultation bookings, newsletter subscribers, footer column CRUD, revisions, and preview publishing are not exposed as fake admin modules because the current schema and API do not support them.

## Next management increment

Add the missing models and API contracts in dependency order, then add each admin screen only after its list, validation, authorization, publication, archive, and audit behavior is covered by backend tests.
