# Database review

## Existing schema

The database includes users, cache/jobs, roles, permissions, role and permission pivots, service categories, services, packages and features, portfolio projects, case studies, blog categories/posts, testimonials, FAQs, leads, lead notes, quote requests, media assets, site settings, navigation items, SEO metadata, and audit logs. Lead workflow migration fields add assignment, follow-up, consent, deduplication, spam, archive, and contact timestamps.

## Strengths

- Core public content has status, publication timestamps, soft deletion, and useful indexes.
- Foreign keys use null-on-delete or cascade-on-delete intentionally for the existing relationships.
- Media paths are unique by disk and path.
- Audit logs preserve actor and target metadata without storing complete form payloads.
- Migrations avoid destructive rollback behavior for content tables.

## Gaps

- Client organizations and client memberships are absent.
- Campaign, task, appointment, quotation, contract, invoice, payment, subscription, expense, report, notification, and portal document tables are absent.
- The current migration style checks table/column existence inside migrations. This protects partially provisioned environments but should be paired with a clean-database migration test.
- No committed Composer lockfile means the application schema and runtime dependencies are not reproducible yet.

## Recommended next schema sequence

1. Add `clients` and `client_user` with unique organization identifiers and membership roles.
2. Add project ownership and client visibility through explicit pivot records.
3. Add campaigns, tasks, appointments, quotations, contracts, invoices, payments, subscriptions, expenses, and notifications with foreign keys and status indexes.
4. Add private portal documents and immutable document access/audit events.
5. Add indexes only after query patterns are defined and migration tests run against PostgreSQL.

No destructive reset, rollback, or production data deletion was performed during this review.
